<?php
/*
 * reports.php
 * US-07 Sales Reports (owner: Ubay Barakat).
 * The controller builds the sales report and prints views/reports/sales.php
 * inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\SalesReportController;

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';

// INTEGRATION: the controller still uses sample sales data; it will read the orders table later
(new SalesReportController())->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
