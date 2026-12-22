<?php
/*
 * order-status.php
 * US-02 Place Order: confirmation of a saved order.
 * US-04 Track Order Status: shows the status and updates it without reloading the page.
 * US-06 Estimate Waiting Time: shows how many minutes are left.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/tracking.php';

if (!currentTableId()) {
    flash('Please scan the QR code on your table', 'warning');
    redirect('/index.php');
}

// The id comes from the address bar, so the order must also belong to this table
$orderId = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$orderModel = new Order($db);
$order = $orderModel->findForTable($orderId, currentTableId());

if (!$order) {
    flash('Order not found', 'danger');
    redirect('/index.php');
}

$items = $orderModel->getItems($orderId);
$tracking = buildTrackingInfo($orderModel, $order);

$pageTitle = 'Order #' . $order['id'];
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-1">Order #<?= e($order['id']) ?></h1>
<p class="text-muted">
    Table <?= e($order['table_number']) ?> &middot; placed at <?= e(date('H:i', strtotime($order['created_at']))) ?>
</p>

<!-- US-04: the script at the bottom keeps the badge and the steps up to date -->
<div class="mb-4" aria-live="polite">
    <p class="mb-2">
        Status:
        <span id="status-badge" class="badge fs-6 <?= e($tracking['badge_class']) ?>"><?= e($tracking['status_label']) ?></span>
    </p>
    <ol class="progress-steps">
        <?php foreach (array_values(OrderStatus::STEPS) as $index => $label): ?>
            <li class="progress-step<?= $index <= $tracking['step_index'] ? ' done' : '' ?>"><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
</div>

<!-- US-06: estimated waiting time, also updated by the script at the bottom -->
<div class="card text-center mb-4" aria-live="polite">
    <div class="card-body">
        <h2 class="h6 text-muted">Estimated waiting time</h2>
        <p id="wait-time" class="wait-time"><?= e($tracking['is_finished'] ? '-' : $tracking['remaining_minutes'] . ' min') ?></p>
        <p id="wait-text" class="small text-muted mb-0"><?= e($tracking['wait_text']) ?></p>
    </div>
</div>

<div class="card">
    <ul class="list-group list-group-flush">
        <?php foreach ($items as $item): ?>
            <li class="list-group-item d-flex justify-content-between">
                <span><?= e($item['quantity']) ?> &times; <?= e($item['name']) ?></span>
                <span class="text-nowrap"><?= e(money($item['quantity'] * $item['unit_price'])) ?></span>
            </li>
        <?php endforeach; ?>
        <li class="list-group-item d-flex justify-content-between fw-bold">
            <span>Total</span>
            <span class="text-nowrap"><?= e(money($order['total_amount'])) ?></span>
        </li>
    </ul>
</div>

<?php if ($order['notes'] !== ''): ?>
    <p class="mt-3"><strong>Notes for the kitchen:</strong> <?= e($order['notes']) ?></p>
<?php endif; ?>

<a href="/index.php" class="btn btn-outline-secondary mt-3">Back to the menu</a>

<script>
    // US-04 / US-06: ask the API for the status and waiting time every 10 seconds, so the page is never reloaded
    const statusUrl = '/api/order-status.php?id=<?= (int) $order['id'] ?>';

    function updateStatus() {
        fetch(statusUrl)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Status not available');
                }
                return response.json();
            })
            .then(function (data) {
                const badge = document.getElementById('status-badge');
                badge.textContent = data.status_label;
                badge.className = 'badge fs-6 ' + data.badge_class;

                // Colour the steps up to the current one (cancelled is -1, so none)
                document.querySelectorAll('.progress-step').forEach(function (step, index) {
                    step.classList.toggle('done', index <= data.step_index);
                });

                // US-06: textContent, so the text is never read as HTML
                document.getElementById('wait-time').textContent =
                    data.is_finished ? '-' : data.remaining_minutes + ' min';
                document.getElementById('wait-text').textContent = data.wait_text;
            })
            .catch(function () {
                // For example no network: keep what is shown and try again next time
            });
    }

    setInterval(updateStatus, 10000);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
