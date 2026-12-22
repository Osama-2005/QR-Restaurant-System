<?php
/*
 * tracking.php
 * US-04 Track Order Status: the tracking data of one order. The order page and the API
 * both use this function, so they always show the same thing.
 * US-06 Estimate Waiting Time: adds the waiting time to that data.
 */

// $order is a row from Order::findForTable().
// $orderModel reads the items of this order and the orders waiting before it.
function buildTrackingInfo(Order $orderModel, array $order): array
{
    $status = $order['status'];
    $orderId = (int) $order['id'];

    // US-06: calculated again on every call, so it follows the kitchen workload
    $ownPrepTime = WaitTimeCalculator::orderPrepTime(
        array_column($orderModel->getItems($orderId), 'prep_time_minutes')
    );
    $ordersAhead = $orderModel->getPrepTimesOfOrdersAhead($orderId);
    $estimate = WaitTimeCalculator::estimate($ownPrepTime, $ordersAhead);
    $remaining = WaitTimeCalculator::remaining($estimate, (int) $order['minutes_elapsed'], $status);

    // The small line under the number: it is written here so PHP and JavaScript do not repeat it
    $finishedTexts = [
        'ready' => 'Your order is ready.',
        'served' => 'Your order was served.',
        'cancelled' => 'Your order was cancelled.',
    ];
    $waitText = $finishedTexts[$status] ?? count($ordersAhead) . ' order(s) ahead of you in the kitchen';

    return [
        'id' => $orderId,
        'status' => $status,
        'status_label' => OrderStatus::label($status),
        'badge_class' => OrderStatus::badgeClass($status),
        'step_index' => OrderStatus::stepIndex($status),
        'is_finished' => OrderStatus::isFinished($status),
        'orders_ahead' => count($ordersAhead),
        'remaining_minutes' => $remaining,
        'wait_text' => $waitText,
    ];
}
