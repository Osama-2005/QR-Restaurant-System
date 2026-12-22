<?php
/*
 * bill.php
 * US-05 Split Bill (owner: Ubay Barakat).
 * Shows the bill of the customer's table (today's orders) and splits it between 2 to 6 people.
 * The controller prints views/billing/split.php inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\BillSplitController;
use DineFlow\Repositories\PdoBillRepository;
use DineFlow\Services\BillSplitService;

// INTEGRATION: the table comes from $_SESSION['table_id'], set by US-01 (index.php?table=TOKEN);
// the bill is built from the orders of US-02
$controller = new BillSplitController(new PdoBillRepository($db), new BillSplitService());

// The form (POST) is handled first, because it ends with a redirect and no HTML may be sent before
$controller->handlePost();

$pageTitle = 'Split Bill';
require_once __DIR__ . '/../includes/header.php';

$controller->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
