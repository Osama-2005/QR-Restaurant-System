<?php
/*
 * Kitchen screen fragment (US-03). It sits inside the shared layout (header.php / footer.php),
 * so it has no <html>, <head> or <body> of its own.
 */
?>
<link rel="stylesheet" href="assets/kitchen.css">
    <main class="container">
        <header class="page-header">
            <div>
                <h1>DineFlow Kitchen Screen</h1>
                <p>Incoming customer orders for kitchen staff.</p>
            </div>
            <span class="order-count">
                <?= count($orders) ?> Active Orders
            </span>
        </header>

        <?php if (empty($orders)): ?>
            <section class="empty-state">
                <h2>No active orders</h2>
                <p>There are currently no orders waiting for preparation.</p>
            </section>
        <?php else: ?>
            <section class="order-grid">
                <?php foreach ($orders as $order): ?>
                    <?php $status = $order->getStatus()->value; ?>

                    <article class="order-card">
                        <header class="order-header">
                            <h2>Order #<?= $order->getNumber() ?></h2>

                            <span class="status <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </header>

                        <p class="order-meta">
                            <?php if ($order->getTableNumber() !== null): ?>
                                <strong>Table <?= htmlspecialchars((string) $order->getTableNumber(), ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php endif; ?>
                            <?php if ($order->getCreatedAt() !== null): ?>
                                <span>
                                    Ordered at
                                    <?= htmlspecialchars(date('H:i', strtotime($order->getCreatedAt())), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </p>

                        <h3>Order Items</h3>

                        <ul class="item-list">
                            <?php foreach ($order->getItems() as $item): ?>
                                <li>
                                    <span><?= htmlspecialchars($item->getName(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong>× <?= $item->getQuantity() ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <footer class="order-footer">
                            <?= count($order->getItems()) ?> different items
                        </footer>

                        <?php $nextStatus = $order->getStatus()->next(); ?>
                        <?php if ($nextStatus !== null): ?>
                            <!-- POST with a CSRF token; the current status lets the server refuse a stale screen -->
                            <form method="post" action="kitchen.php" class="status-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="order_id" value="<?= $order->getNumber() ?>">
                                <input type="hidden" name="current_status" value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="status-button">
                                    <?= htmlspecialchars((string) $order->getStatus()->actionLabel(), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <script>
        // Reload every 15 seconds so new orders appear without pressing F5
        setTimeout(function () { window.location.reload(); }, 15000);
    </script>
