<?php
/*
 * cart.php
 * US-02 Place Order: adds, changes and removes cart items (POST),
 * and lets the customer review the order before submitting it (GET).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// An order always belongs to a table
if (!currentTableId()) {
    flash('Please scan the QR code on your table', 'warning');
    redirect('/index.php');
}

$menuItemModel = new MenuItem($db);
$cart = $_SESSION['cart'] ?? [];

// Step 1: handle the buttons
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Anything that is not a whole number (missing, text, array) is rejected by the filter
    $itemId = (int) filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $validQuantity = is_int($quantity);

    if ($action === 'add') {
        // Check again in the database: the item may have been sold out since the menu was shown
        $items = $menuItemModel->findAvailableByIds([$itemId]);

        if (!isset($items[$itemId])) {
            flash('This item is not available', 'danger');
        } elseif (!$validQuantity || $quantity <= 0) {
            flash('Please enter a quantity of 1 or more', 'warning');
        } else {
            $_SESSION['cart'] = Cart::add($cart, $itemId, $quantity);
            flash($items[$itemId]['name'] . ' was added to your cart');
        }

        redirect('/index.php');
    }

    // An empty or wrong quantity must not remove the item by accident
    if ($action === 'update' && $validQuantity) {
        $_SESSION['cart'] = Cart::update($cart, $itemId, $quantity);
    } elseif ($action === 'remove') {
        $_SESSION['cart'] = Cart::remove($cart, $itemId);
    }

    redirect('/cart.php');
}

// Step 2: build the review page with the current names and prices from the database
$menuItems = $menuItemModel->findAvailableByIds(array_keys($cart));
$lines = Cart::buildLines($cart, $menuItems);

// Take out items that are not available any more, and tell the customer
if (count($lines) < count($cart)) {
    $_SESSION['cart'] = array_intersect_key($cart, $menuItems);
    flash('Some items are no longer available and were removed from your cart', 'warning');
}

$pageTitle = 'Your Cart';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-3">Your Order</h1>

<?php if (!$lines): ?>
    <p class="text-muted">Your cart is empty.</p>
    <a href="/index.php" class="btn btn-warning">Go to the menu</a>
<?php else: ?>
    <!-- table-responsive lets the table scroll sideways on a small phone -->
    <div class="table-responsive">
        <table class="table bg-white align-middle">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th class="text-end">Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['name']) ?></td>
                        <td class="text-nowrap"><?= e(money($line['unit_price'])) ?></td>
                        <td>
                            <form method="post" action="/cart.php" class="d-flex gap-2">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="item_id" value="<?= e($line['menu_item_id']) ?>">
                                <input type="number" name="quantity" class="form-control quantity-input"
                                       value="<?= e($line['quantity']) ?>"
                                       min="1" max="<?= e(Cart::MAX_QUANTITY) ?>" required
                                       aria-label="Quantity of <?= e($line['name']) ?>">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Update</button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap"><?= e(money($line['subtotal'])) ?></td>
                        <td class="text-end">
                            <form method="post" action="/cart.php">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="item_id" value="<?= e($line['menu_item_id']) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="text-end text-nowrap"><?= e(money(Cart::total($lines))) ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Only the notes are sent: place-order.php takes the items from the session -->
    <form method="post" action="/place-order.php">
        <label for="notes" class="form-label">Notes for the kitchen (optional)</label>
        <input type="text" name="notes" id="notes" class="form-control mb-3" maxlength="255">

        <a href="/index.php" class="btn btn-outline-secondary">Add more items</a>
        <button type="submit" class="btn btn-success">Submit order</button>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
