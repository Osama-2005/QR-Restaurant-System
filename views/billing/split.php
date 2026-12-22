<?php
$formatMoney = static fn(int $cents): string => number_format($cents / 100, 2);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DineFlow - Split Bill</title>
    <link rel="stylesheet" href="/assets/bill-split.css">
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>Split Table Bill</h1>
            <p>Bill <?= htmlspecialchars($bill->getId(), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="/?page=kitchen">Kitchen Screen</a>
    </header>

    <section class="bill-summary">
        <h2>Bill Summary</h2>
        <?php foreach ($items as $item): ?>
            <div class="bill-row">
                <span>
                    <?= htmlspecialchars($item->getName(), ENT_QUOTES, 'UTF-8') ?>
                    × <?= $item->getQuantity() ?>
                </span>
                <strong><?= $formatMoney($item->getLineTotalCents()) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="total">
            <span>Total Bill</span>
            <strong><?= $formatMoney($totalCents) ?></strong>
        </div>
        <small>Sample amounts are shown in generic currency units.</small>
    </section>

    <section class="split-grid">
        <article class="split-card">
            <h2>1. Split Equally</h2>
            <p>The total is divided equally between two customers.</p>
            <?php foreach ($equalResult->getAllocations() as $name => $amount): ?>
                <div class="share">
                    <span><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= $formatMoney($amount) ?></strong>
                </div>
            <?php endforeach; ?>
        </article>

        <article class="split-card">
            <h2>2. Split by Selected Items</h2>
            <p>Each customer is assigned selected bill items.</p>
            <?php foreach ($itemResult->getAllocations() as $name => $amount): ?>
                <div class="share">
                    <span><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= $formatMoney($amount) ?></strong>
                </div>
            <?php endforeach; ?>
        </article>

        <article class="split-card">
            <h2>3. Split by Percentages</h2>
            <p>Each customer pays a percentage of the total.</p>
            <?php foreach ($percentageResult->getAllocations() as $name => $amount): ?>
                <div class="share">
                    <span><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= $formatMoney($amount) ?></strong>
                </div>
            <?php endforeach; ?>
        </article>
    </section>

    <p class="note">
        All three examples are calculated by the bill splitting service.
        Allocated shares must always equal the original bill total.
    </p>
</main>
</body>
</html>
