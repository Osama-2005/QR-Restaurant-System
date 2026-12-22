<?php
/*
 * api/order-status.php?id=N
 * US-04 Track Order Status: the current status of an order as JSON.
 * order-status.php calls it every 10 seconds.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/tracking.php';

header('Content-Type: application/json');

$orderId = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$orderModel = new Order($db);

// Only the table that placed the order may read it
$order = currentTableId() ? $orderModel->findForTable($orderId, currentTableId()) : null;

// Same answer for "no table", "wrong table" and "no such order", so nothing is revealed
if (!$order) {
    http_response_code(404);
    echo json_encode(['error' => 'Order not found']);
    exit;
}

echo json_encode(buildTrackingInfo($orderModel, $order));
