<?php
/*
 * reports.php
 * US-07 Sales Reports (owner: Ubay Barakat).
 * The controller builds the sales report from the served orders and prints views/reports/sales.php
 * inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\SalesReportController;
use DineFlow\Repositories\PdoSalesRepository;

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';

// INTEGRATION: this page has no access control yet (staff login, U14)
(new SalesReportController(new PdoSalesRepository($db)))->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
