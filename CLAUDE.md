# CLAUDE.md — QR Restaurant Ordering System (Phase 2, Osama Saleh)

University project (Software Development and Documentation 603406, Group 2).
This is Osama's **personal Phase 2 repository**, copied from the group Phase 1 skeleton.
Osama owns 4 user stories: **US-01 View Menu, US-02 Place Order, US-04 Track Order Status,
US-06 Estimate Waiting Time**. His teammate Ubay owns US-03 (kitchen), US-05 (split bill)
and US-07 (sales reports) in another repository. Both parts are merged later (Phase 3),
so follow the contract below exactly.

We build **one user story at a time**. Only do the story you are asked for.

## Coding style (important)

- University 4th-year level: **simple, readable, functional**. No frameworks, no namespaces,
  no design-pattern tricks, no abstraction "for the future".
- Plain PHP 8.2 + PDO, HTML + Bootstrap 5 (CDN), a little vanilla JavaScript.
- Every file starts with a short comment block saying what it does and which story it serves.
  Comment the "why" of each important step in simple English.
- Always use **prepared statements** for SQL and the `e()` helper for any value printed in HTML.
- Never trust prices or totals from the browser: always read prices from the database.
- After a POST, redirect (Post/Redirect/Get).
- Do not run `git commit`, `git push` or create branches: Osama does Git himself.

## Stack and how to run

- Docker Compose: `web` (php:8.2-apache, non-root, port **8080**), `db` (mysql:8.0, port 3307),
  `phpmyadmin` (port **8081**).
- Apache document root is `public/`. Only files in `public/` are reachable from the browser.
- DB settings come from environment variables (`.env`, see `.env.example`) through
  `config/database.php` (class `Database`, method `connect()` returns PDO). Do not change that class
  unless a task asks for it (AB#27 added TLS through `DB_SSL_CA` and status 500 on failure).
- Run: `docker compose up -d --build` → http://localhost:8080
- Reset DB (re-runs `database/schema.sql`): `docker compose down -v` then up again.
- **Never read or source `.env`** (it holds passwords). To run SQL, use the credentials that are
  already inside the `db` container:
  `docker compose exec -T -e Q="SELECT 1" db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE" -e "$Q"'`

## Folder structure

```
public/              pages (entry points) + public/api/ (JSON) + public/assets/css/style.css
src/models/          classes that run SQL; constructor receives PDO
src/services/        pure logic, NO database and NO session (static methods) -> unit tested
includes/            bootstrap.php, functions.php, header.php, footer.php
config/database.php  (modify only when a task asks for it)
database/schema.sql  all tables of all 7 stories + demo data
tests/               PHPUnit tests, one file per service (e.g. tests/CartTest.php)
docs/INTEGRATION.md  integration contract with Ubay
```

Every page:
```php
require_once __DIR__ . '/../includes/bootstrap.php';   // session_start + autoloader + $db
$pageTitle = 'Menu';
require_once __DIR__ . '/../includes/header.php';
// content
require_once __DIR__ . '/../includes/footer.php';
```
`bootstrap.php` registers an autoloader: class `X` is loaded from `src/models/X.php` or `src/services/X.php`.

Helpers in `includes/functions.php`: `e($v)`, `money($amount)` (→ "2.50 JOD"), `redirect($url)`,
`flash($msg, $type)` / `getFlash()`, `currentTableId()`.

## Page names (fixed, used by the integration contract)

- US-01: public/index.php, public/qr-codes.php
- US-02: public/cart.php, public/place-order.php
- US-04 / US-06: public/order-status.php, public/api/order-status.php
- Ubay: public/kitchen.php, public/bill.php, public/reports.php

## Database contract (do not rename anything)

- `restaurant_tables(id, table_number UNIQUE, qr_token UNIQUE)`
- `categories(id, name, sort_order)`
- `menu_items(id, category_id FK, name, description, price DECIMAL(8,2), is_available TINYINT(1) DEFAULT 1, prep_time_minutes INT DEFAULT 10)`
- `orders(id, table_id FK, status ENUM('pending','preparing','ready','served','cancelled') DEFAULT 'pending', total_amount DECIMAL(10,2), notes VARCHAR(255) DEFAULT '', created_at, updated_at ON UPDATE)`
- `order_items(id, order_id FK ON DELETE CASCADE, menu_item_id FK, quantity, unit_price DECIMAL(8,2))`
- `users(id, username UNIQUE, password_hash, role ENUM('chef','manager'), created_at)` — Ubay's (staff login)

Order status flow: `pending → preparing → ready → served` (or `cancelled`).
Customer pages only READ the status; Ubay's kitchen screen (US-03) UPDATES it.

## Session keys

| Key | Set by | Meaning |
|---|---|---|
| `$_SESSION['table_id']`, `$_SESSION['table_number']` | US-01 (`index.php?table=TOKEN`) | customer's table |
| `$_SESSION['cart']` | US-02 | `[menu_item_id => quantity]` |
| `$_SESSION['last_order_id']` | US-02 | for the "My Order" navbar link |
| `$_SESSION['user_id']`, `$_SESSION['role']` | Ubay | staff login |

## Integration markers

Mark every place prepared for Ubay's work with a comment starting with `INTEGRATION`
(`// INTEGRATION:` in PHP, `<!-- INTEGRATION: -->` in HTML). Ubay's pages exist as placeholders:
`public/kitchen.php`, `public/bill.php`, `public/reports.php`.

## Tests

- PHPUnit 11 via Composer (`composer.json` require-dev, `phpunit.xml` with bootstrap `vendor/autoload.php`,
  autoload classmap `src/`, coverage source `src/services` and `includes/functions.php`).
- Test `src/services` (pure logic) and `includes/functions.php` (helpers, `tests/FunctionsTest.php`).
  Models are checked manually in the browser / phpMyAdmin.
- Run: `docker run --rm -v "${PWD}:/app" -w /app composer:2 install`
  then `docker run --rm -v "${PWD}:/app" -w /app php:8.2-cli vendor/bin/phpunit`
