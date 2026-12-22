<?php
// Sales report fragment (US-07). It sits inside the shared layout (header.php / footer.php),
// so it has no <html>, <head> or <body> of its own.
$money = static fn(int|float $cents): string =>
    number_format($cents / 100, 2);
?>
<link rel="stylesheet" href="assets/sales-report.css">
<main class="container">
    <header class="header">
        <div>
            <h1>Sales Reports</h1>
            <p>DineFlow restaurant sales overview</p>
        </div>
    </header>

    <section class="summary-grid">
        <article class="summary-card">
            <span>Total Sales</span>
            <strong><?= $money($report->getTotalSalesCents()) ?></strong>
        </article>

        <article class="summary-card">
            <span>Total Orders</span>
            <strong><?= $report->getOrderCount() ?></strong>
        </article>

        <article class="summary-card">
            <span>Average Order Value</span>
            <strong><?= $money($report->getAverageOrderValueCents()) ?></strong>
        </article>
    </section>

    <section class="report-card">
        <h2>Most Ordered Items</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Menu Item</th>
                        <th>Quantity Sold</th>
                        <th>Sales Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report->getTopItems() as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= $money($item['salesCents']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($report->getTopItems())): ?>
            <p>No sales item data is available.</p>
        <?php endif; ?>
    </section>

    <section class="report-card">
        <h2>Daily Sales Summary</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Orders</th>
                        <th>Total Sales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report->getDailySales() as $day): ?>
                        <tr>
                            <td><?= htmlspecialchars($day['date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $day['orderCount'] ?></td>
                            <td><?= $money($day['totalCents']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($report->getDailySales())): ?>
            <p>No daily sales data is available.</p>
        <?php endif; ?>
    </section>

    <p class="note">
        This report uses sample restaurant orders and generic currency units.
        It is an academic demonstration, not a live financial report.
    </p>
</main>
