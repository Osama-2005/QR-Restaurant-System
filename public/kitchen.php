<?php
/*
 * kitchen.php
 * US-03 Kitchen Orders (owner: Ubay Barakat).
 * Shows the active orders. The controller prepares the data and prints views/kitchen/index.php
 * inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\KitchenController;
use DineFlow\Repositories\SampleOrderRepository;
use DineFlow\Services\KitchenOrderService;

$pageTitle = 'Kitchen';
require_once __DIR__ . '/../includes/header.php';

// INTEGRATION: SampleOrderRepository gives fixed demo orders; it is replaced by a database repository later
$controller = new KitchenController(new KitchenOrderService(new SampleOrderRepository()));
$controller->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
