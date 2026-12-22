# Load test (AB#28)

Script: [`load/k6-load-test.js`](../load/k6-load-test.js), written for [k6](https://k6.io).

## What the test does

It simulates customers using the site at the same time. One iteration of a virtual user (VU) is one visit:

1. Open `index.php?table=TOKEN` (one of the 5 demo tables, random), as after scanning a QR code.
2. Open the menu (`index.php`).
3. Add one random available item to the cart (`POST cart.php`).
4. Open the cart (`cart.php`).
5. Call `health.php`, which also checks the database.

There is a random pause of 1 to 3 seconds after each step, like a real customer reading the page.

**Load:** 0 to 10 VUs in 30 seconds, then up to 20 VUs over 2 minutes, then down to 0 in 30 seconds
(3 minutes in total).

**Checks:** every page must answer with status 200, and the cart page must contain the added item
(this shows that the session works).

**Pass criteria (thresholds):**

- Failed requests (`http_req_failed`) below 1%.
- 95% of requests (`http_req_duration`, p(95)) faster than 1500 ms.

## Why no orders are submitted

The test never calls `place-order.php`. It is meant to run against the production site, where:

- fake orders would fill the production database (and the kitchen screen and sales reports);
- fake pending orders would raise the waiting time estimates shown to real customers (US-06).

The cart is stored only in the PHP session, so adding items to it writes nothing to the database.
The result therefore says nothing about how fast order submission is under load.

## How to run

Only Docker is needed, k6 does not have to be installed. Run from the project folder,
and give the site address without a slash at the end.

Bash or Command Prompt:

```bash
docker run --rm -i -e BASE_URL=<url> grafana/k6 run - < load/k6-load-test.js
```

PowerShell does not support `<`, so pipe the file instead:

```powershell
Get-Content load/k6-load-test.js | docker run --rm -i -e BASE_URL=<url> grafana/k6 run -
```

To test the local containers, use `BASE_URL=http://host.docker.internal:8080`
(inside the k6 container, `localhost` is the k6 container itself).

For a quick trial run, add `--vus 2 --duration 15s` after `run`. This replaces the stages above.

## Results

Target: Azure App Service (B1 plan, one instance, UAE North), tested from a PC in Jordan.
Redirects are counted as requests, so one visit is 7 requests.

| Run date | VUs | Requests | Failed % | Avg | p95 | Max |
|---|---|---|---|---|---|---|
| 13 Dec 2026, about 23:27 | 20 (max) | 1323 | 0.00% | 332 ms | 843 ms | 4.32 s |
| 16 Dec 2026, after enabling Always On | 20 (max) | 1260 | 0.00% | 420 ms | 1.56 s | 3.46 s |

The first run (13 Dec) took 3 minutes and completed 189 iterations (visits). All 1134 checks passed, the median
response time was 214 ms and p90 was 511 ms. **Both thresholds passed** (failed requests below 1%,
p95 below 1500 ms).

In the second run (16 Dec) the median was 233 ms and p90 was 956 ms. No request failed, but
**the p95 threshold of 1.5 s was crossed** (1.56 s).

### What the dashboard showed (first run)

Requests peaked at about 560 per minute, with 0 HTTP 5xx errors and 100% availability.
There was a single response time spike of 4.4 s at about 23:21. It happened before the test and was
caused by the container restart after enabling the App Service health check (cold start), not by the load.

### Conclusion (first run)

One B1 instance served 20 concurrent customers without errors. To handle more customers, the app
can be scaled up (a larger plan) or scaled out (more instances).

## Improvement from the data (AB#29)

### The problem seen in the data

Server-side times during the k6 run with 20 users, from Log Analytics (`AppServiceHTTPLogs`,
`TimeTaken` is the time spent inside the server, so the network to Jordan is not included):

| Page | Requests | Average | p95 | Max |
|---|---|---|---|---|
| `/health.php` | 210 | 253 ms | 1264 ms | 2352 ms |
| `/index.php` | 720 | 304 ms | 1430 ms | 3273 ms |
| `/cart.php` | 360 | 346 ms | 1900 ms | 3357 ms |

The same code answers in about 36 ms on average locally (measured by k6 with 5 users, so it is
only a rough comparison). `health.php` only connects to the database and runs `SELECT 1`, yet it
is almost as slow as the real pages.

**Conclusion:** the database connection is the bottleneck. Every request opened a new
TLS-encrypted connection to Azure MySQL.

### The change

[`config/database.php`](../config/database.php) now uses a persistent PDO connection
(`PDO::ATTR_PERSISTENT`): each Apache worker keeps its connection and reuses it for the next
requests, so the TLS handshake is only done when a worker has no connection yet.

Checked locally (without TLS, so no speed gain is expected here):

- MySQL `Threads_connected` went from 1 (only the client asking) before the load test to 6, 11 and
  11 after three 30 s runs with 5 users. It stops growing at about one connection per Apache worker.
- About 390 requests in those runs added only 26 to the `Connections` counter (this also counts
  the Docker health check of the database and the queries used for counting).
- Menu, cart, place order, order status and `health.php` work, also after a database restart.

**Database connection limit:** Azure MySQL B1ms has `max_connections` = 171, and Apache allows up
to 150 workers per instance, so one instance is safe. Scaling out to 2 or more instances could
exceed the limit (known limitation).

### Result

| Run | VUs | Requests | Failed % | Avg | p95 | Max | `/health.php` avg / p95 (server) |
|---|---|---|---|---|---|---|---|
| Before (Azure, 16 Dec 2026) | 20 (max) | 1260 | 0.00% | 420 ms | 1.56 s | 3.46 s | 253 ms / 1264 ms |
| After persistent connections (Azure, 16 Dec 2026) | 20 (max) | 1491 | 0.00% | 119.72 ms | 150.47 ms | 378.07 ms | 9 ms / 23 ms (k6 requests only) |

In the after run (k6 run 3) all 1278 of 1278 checks passed, the minimum was 103.72 ms, the median
113.05 ms and p90 138.14 ms, and the p95 threshold of 1.5 s passed.

Server-side `TimeTaken`, counting only requests with the k6 user agent, before and after. The
`/health.php` "before" values differ from the tables above, which were not filtered to k6.

| Page | Average before | Average after | p95 before | p95 after |
|---|---|---|---|---|
| `/index.php` | 304 ms | 12 ms | 1430 ms | 35 ms |
| `/cart.php` | 346 ms | 13 ms | 1900 ms | 39 ms |
| `/health.php` | 272 ms | 9 ms | 1298 ms | 23 ms |

`health.php` runs one simple query, yet it improved as much as the other pages. So the bottleneck
was the TLS database connection opened on every request, not the B1 CPU: the earlier inference is
now confirmed. The k6 minimum (about 103 ms) is mostly network time from Jordan to UAE North;
the server time is about 12 ms.

Query used in Log Analytics:

```kusto
AppServiceHTTPLogs
| where TimeGenerated > ago(2d)
| where UserAgent has "k6"
| extend run = iff(TimeGenerated < now() - 1h, "1-before", "2-after")
| summarize requests = count(),
            avg_ms = round(avg(TimeTaken), 0),
            p95_ms = percentile(TimeTaken, 95)
  by run, CsUriStem
| order by CsUriStem asc, run asc
```

Run on 16 Dec 2026 about 23:15 Jordan time; '1-before' = run 2 (16 Dec, after Always On), '2-after' = run 3.
Both runs used the same script and settings, so the only change between them is the persistent connection.
