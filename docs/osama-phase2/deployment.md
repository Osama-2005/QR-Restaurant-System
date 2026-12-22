# Deployment to Azure

## Architecture

```
GitHub  ->  Azure Pipelines  ->  Docker Hub  ->  Azure App Service  ->  Azure Database for MySQL
(code)      (build, test,        (image)         (runs the container)    (data, TLS only)
             scan, deploy)
```

A push to `main` starts the pipeline ([azure-pipelines.yml](../azure-pipelines.yml)):
Build -> Test -> Scan -> Package -> **approval** -> Deploy.
Pull requests are built, tested and scanned, but never pushed or deployed.

## Resources

Region: **UAE North** (our subscription only allows 5 regions).

| Resource | Name |
|---|---|
| Web App (Linux container) | `qr-restaurant-osama` |
| Address | https://qr-restaurant-osama-fjgjdqdrh4cpc6gt.uaenorth-01.azurewebsites.net |
| Azure Database for MySQL flexible server | `mysql-qr-osama.mysql.database.azure.com` |
| Database | `qr_restaurant` (loaded from `database/schema.sql`) |
| Docker Hub repository | `osamasaleh2005/qr-restaurant` |
| Service connections (Azure DevOps) | `azure-connection`, `dockerhub-connection` |
| Environment (Azure DevOps) | `production` |

## Web App settings

Set in the Azure portal. Only the names are written here: **values and passwords never go into Git.**

| Setting | Purpose |
|---|---|
| `WEBSITES_PORT` | the port the container listens on (8080) |
| `DB_HOST`, `DB_PORT`, `DB_NAME` | where the database is |
| `DB_USER`, `DB_PASSWORD` | database login |
| `DB_SSL_CA` | path of the trusted certificates. Azure MySQL requires TLS |

## Approval gate

The Deploy stage uses the `production` environment, which has a manual approval check
(configured in Azure DevOps, not in the YAML file). After Package, the pipeline waits
until a person approves the deployment.

## Health check

[`/health.php`](../public/health.php) connects to the database and runs `SELECT 1`.

- Healthy: HTTP 200 and `{"status":"ok","database":"ok"}`
- Database problem: HTTP 500

After deploying, the pipeline calls it up to 20 times, 15 seconds apart, then checks that
`/index.php` returns 200. If either check fails, the stage fails.

A failed smoke test does **not** undo the deployment: roll back by hand.
The check does not say which version answered. While the new container is starting, Azure can
still answer from the old one, so after an important release check the app again a few minutes later.

## Rollback plan

Every image is tagged with the build ID of the run that made it, so older versions stay on
Docker Hub. Use one of these:

1. **From Azure DevOps:** open the last good run and re-run its **Deploy** stage (it asks for
   approval again).
2. **From the Azure portal:** Web App -> Deployment Center, set the image tag to the older
   build ID and save.

Then open `/health.php` and check that it answers `"status":"ok"`.

A rollback changes the application only, not the database. If a release changed the database
schema, check that the older version still works with it.
