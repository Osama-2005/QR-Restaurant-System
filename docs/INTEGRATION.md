# Integration guide — Group 2

How Osama's stories (US-01, US-02, US-04, US-06) and Ubay's stories
(US-03, US-05, US-07) are merged into the group repository in Phase 3.
**Both members follow these names so the merge has no conflicts.**

## 1. Story ownership

| Story | Owner | Pages (public/) |
|---|---|---|
| US-01 View Menu | Osama | `index.php`, `qr-codes.php` |
| US-02 Place Order | Osama | `cart.php`, `place-order.php` |
| US-04 Track Order Status | Osama | `order-status.php`, `api/order-status.php` |
| US-06 Estimate Waiting Time | Osama | (inside `order-status.php`) |
| US-03 View Kitchen Orders | Ubay | `kitchen.php` *(placeholder in Osama's repo)* |
| US-05 Split Bill | Ubay | `bill.php` *(placeholder in Osama's repo)* |
| US-07 View Sales Reports | Ubay | `reports.php` *(placeholder in Osama's repo)* |

## 2. Shared folder structure

```
public/            pages + public/api/ for JSON
src/models/        classes with SQL         (autoloaded)
src/services/      pure logic, unit tested  (autoloaded)
includes/          bootstrap.php, header.php, footer.php, functions.php
config/database.php
database/schema.sql
tests/
```

Every page starts with:

```php
require_once __DIR__ . '/../includes/bootstrap.php';   // session + $db + autoloader
$pageTitle = 'Kitchen';
require_once __DIR__ . '/../includes/header.php';
// ... page content ...
require_once __DIR__ . '/../includes/footer.php';
```

A class named `Kitchen` saved as `src/models/Kitchen.php` or
`src/services/Kitchen.php` is loaded automatically. Use different class names
from the existing ones (`Table`, `MenuItem`, `Order`, `Cart`, `OrderStatus`,
`WaitTimeCalculator`).

## 3. Database contract (`database/schema.sql`)

The schema already contains the tables of **all 7 stories**. Do not rename
tables or columns. If a new column is needed, add it at the end of the table
and tell your teammate.

| Table | Written by | Read by |
|---|---|---|
| `restaurant_tables` | demo data | US-01, US-05 |
| `categories`, `menu_items` | demo data | US-01, US-02, US-06, US-07 |
| `orders` | US-02 (insert), **US-03 (update status)** | US-04, US-05, US-06, US-07 |
| `order_items` | US-02 | US-03, US-05, US-06, US-07 |
| `users` | Ubay (staff accounts) | US-03, US-07 login |

### Order status values (agreed)

```
pending  ->  preparing  ->  ready  ->  served        (or cancelled)
```

- `pending`: saved by `place-order.php` (US-02).
- The kitchen screen (US-03) changes `pending` → `preparing` → `ready`, and staff set `served`.
- The customer tracking page (US-04) shows these values within 10 seconds (polling).
- The waiting time (US-06) counts orders in `pending` or `preparing` as kitchen workload.

## 4. Session keys

| Key | Set by | Meaning |
|---|---|---|
| `$_SESSION['table_id']` | US-01 (`index.php?table=TOKEN`) | id in `restaurant_tables` of the customer's table |
| `$_SESSION['table_number']` | US-01 | table number shown on pages |
| `$_SESSION['cart']` | US-02 | `[menu_item_id => quantity]` |
| `$_SESSION['last_order_id']` | US-02 | last order of this customer ("My Order" link) |
| `$_SESSION['user_id']`, `$_SESSION['role']` | **Ubay** (staff login) | staff user and role `chef` / `manager` |

US-05 (Split Bill) can use `$_SESSION['table_id']` to load the bill of the customer's table.

### Time zone

All times are **read and shown in Jordan time (UTC+3)**. This is set once in
`includes/bootstrap.php` (`date_default_timezone_set('Asia/Amman')` and
`SET time_zone = '+03:00'` on the database connection), so it works the same
locally and on Azure. Do not set the time zone anywhere else.

`created_at` / `updated_at` are `TIMESTAMP` columns: MySQL stores them in UTC
and converts them to the connection's time zone when they are read. Every page
that includes `bootstrap.php` therefore sees Jordan time. In phpMyAdmin or the
MySQL command line you will see UTC (3 hours earlier) unless you first run
`SET time_zone = '+03:00';`. This is expected.

### Database connection on Azure

`DB_SSL_CA` (set only on Azure) is the path of the CA certificates that `config/database.php` uses to open an encrypted (TLS) connection; leave it unset locally.

## 5. Integration points in the code

Search the project for `INTEGRATION` to find every place prepared for the merge:

| File | What to do when merging |
|---|---|
| `public/kitchen.php`, `public/bill.php`, `public/reports.php` | Replace the placeholder with Ubay's page |
| `includes/header.php` | Staff links are already in the navbar; hide them for customers if Ubay adds a login |
| `src/models/Order.php` | Ubay may add `updateStatus()` here or in his own model |
| `database/schema.sql` | `users` table is ready; Ubay adds staff accounts (passwords with `password_hash()`) |
| `public/assets/css/style.css` | Shared stylesheet: add new rules at the end |

## 6. Merge order in Phase 3

1. Ubay copies his `src/`, `public/` pages and tests into the group repository on a feature branch.
2. Osama does the same on his own feature branch.
3. Each opens a pull request reviewed by the other; conflicts (most likely in
   `header.php`, `style.css`, `schema.sql`) are solved in the pull request.
4. One pipeline is chosen and the integrated application is deployed.
