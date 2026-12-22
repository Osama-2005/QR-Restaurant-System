# DORA Metrics (Phase 2)

## 1. Definitions

- **Deployment frequency**: how often `main` is deployed to the production environment.
- **Lead time for changes**: time from the first commit of a change to it running in production.

## 2. Data sources

- Git log of merge commits on `main` (the two commands below).
- Azure DevOps: Environments > production > Deployments.

```
git log main --first-parent --merges --date=iso-strict --pretty=format:"%h|%cd|%s"
git log --reverse --date=iso-strict --pretty=format:"%h|%ad" M^1..M^2 | head -1
```

- Deploy finish time = merge time + total pipeline run duration (this includes the manual approval wait).
- All times are Jordan time (+03:00).
- Excluded: the two November merges and c87af15 (Phase 1 history, not Phase 2 pull requests).

## 3. Deployment frequency

| Pipeline run | PR | Date |
|---|---|---|
| #20261213.8 | #6 | 13 Dec |
| #20261213.10 | #7 | 13 Dec |
| #20261216.2 | #8 | 16 Dec |
| #20261216.5 | #10 | 16 Dec |
| #20261217.1 | #9 (manual run) | 17 Dec |

**Result: 5 production deployments between 13 and 17 Dec 2026.**
Before the Deploy stage existed, PRs #1-#5 (12-13 Dec) each pushed a new image to Docker Hub.

## 4. Lead time for changes

| PR | First commit | In production | Lead time |
|---|---|---|---|
| #6 | 13 Dec 22:34:38 | 22:49:16 | 15 min |
| #7 | 13 Dec 23:35:15 | 23:53:19 | 18 min |
| #8 | 16 Dec 22:41:13 | 23:01:02 | 20 min |
| #10 | 16 Dec 23:43:41 | 23:54:27 | 11 min |
| #9 | 16 Dec 23:31:14 | 17 Dec 13:28:09 | 13 h 57 min |

**Result: median 18 min.**
Outlier #9: merging PR #9 did not trigger the main pipeline (no run appeared), so it was run manually the next day.

## 5. Extra

- Change failure rate: 0 of 5 (every smoke test passed, no rollback).
- CI incident AB#30: Docker Hub refused anonymous pulls. It was fixed in about 13 minutes by logging in first.

## 6. Limitations

- First-commit time shows when the code was committed, not when the work started.
- Board cycle time and lead time widgets show 0-1 days because work item states were updated in batches after the work. They are not used for DORA.
