<?php
/*
 * kitchen.php
 * US-03 Kitchen Orders (owner: Ubay Barakat).
 * Shows the active orders from the database and lets the kitchen move an order to its next status.
 * The controller prints views/kitchen/index.php inside the shared layout (header and footer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use DineFlow\Http\KitchenController;
use DineFlow\Repositories\PdoOrderRepository;
use DineFlow\Services\KitchenOrderService;

// INTEGRATION: orders are written by US-02 (place-order.php) and read by US-04 (order-status.php);
// this page only reads active orders and updates orders.status
$controller = new KitchenController(new KitchenOrderService(new PdoOrderRepository($db)));

// A button press (POST) is handled first, because it ends with a redirect and no HTML may be sent before
$controller->handlePost();

$pageTitle = 'Kitchen';
require_once __DIR__ . '/../includes/header.php';

$controller->index();

require_once __DIR__ . '/../includes/footer.php'; ?>
