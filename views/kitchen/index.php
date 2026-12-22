<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DineFlow - Kitchen Screen</title>
    <link rel="stylesheet" href="/assets/kitchen.css">
</head>
<body>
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
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
