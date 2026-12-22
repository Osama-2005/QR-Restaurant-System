<?php
/*
 * place-order.php
 * US-02 Place Order: saves the cart as an order, then redirects to the confirmation.
 * It has no HTML of its own.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// Orders are only created by the "Submit order" button, never by opening a link
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/cart.php');
}

if (!currentTableId()) {
    flash('Please scan the QR code on your table', 'warning');
    redirect('/index.php');
}

// Build the lines again from the database: prices are never taken from the browser
$cart = $_SESSION['cart'] ?? [];
$menuItems = (new MenuItem($db))->findAvailableByIds(array_keys($cart));
$lines = Cart::buildLines($cart, $menuItems);

if (!$lines) {
    flash('Your cart is empty or its items are no longer available', 'warning');
    redirect('/cart.php');
}

// An item was sold out after the review: cart.php removes it and the customer reviews again,
// so we never save an order that is different from what the customer saw
if (count($lines) < count($cart)) {
    redirect('/cart.php');
}

// The column holds 255 characters; the browser limit can be bypassed, so cut here too
$notes = is_string($_POST['notes'] ?? null) ? mb_substr(trim($_POST['notes']), 0, 255) : '';

try {
    $orderId = (new Order($db))->create(currentTableId(), $lines, Cart::total($lines), $notes);
} catch (Exception $e) {
    // The details go to the server log; the customer keeps the cart and can try again
    error_log('Order could not be saved: ' . $e->getMessage());
    flash('Your order could not be sent, please try again', 'danger');
    redirect('/cart.php');
}

$_SESSION['cart'] = [];
$_SESSION['last_order_id'] = $orderId;
flash("Your order #$orderId was sent to the kitchen");

// Redirect after the POST, so refreshing the page does not order twice
redirect('/order-status.php?id=' . $orderId);
