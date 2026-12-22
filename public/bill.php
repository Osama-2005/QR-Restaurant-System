<?php
/*
 * bill.php
 * US-05 Split Bill (owner: Ubay Barakat).
 * The controller calculates the three ways to split the bill and prints views/billing/split.php
 * inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\BillSplitController;

$pageTitle = 'Split Bill';
require_once __DIR__ . '/../includes/header.php';

// INTEGRATION: the controller still uses a sample bill; it will read the real order later
(new BillSplitController())->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
