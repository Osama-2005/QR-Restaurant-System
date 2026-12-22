<?php
// Split bill fragment (US-05). It sits inside the shared layout (header.php / footer.php),
// so it has no <html>, <head> or <body> of its own.
// Variables from BillSplitController::index(): $bill (or null), $tableId, $tableNumber, $csrfToken,
// $maxPeople, $form (what the customer typed) and $result ([name => cents] or null).

// Money is shown like money() in includes/functions.php, for example "12.50 JOD"
$formatMoney = static fn(int $cents): string => money($cents / 100);
?>
<link rel="stylesheet" href="assets/bill-split.css">
<main class="container">
    <header class="header">
        <div>
            <h1>Split Table Bill</h1>
            <?php if ($tableNumber !== null): ?>
                <p>Table <?= htmlspecialchars((string) $tableNumber, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </header>

<?php if ($tableId === null): ?>
    <section class="bill-summary">
        <h2>Scan your table first</h2>
        <p>We do not know your table yet. Please scan the QR code on your table, then come back here.</p>
        <a href="index.php">Go to the menu</a>
    </section>

<?php elseif ($bill === null): ?>
    <section class="bill-summary">
        <h2>Nothing to pay</h2>
        <p>Your table has no orders today, so there is no bill to split.</p>
        <a href="index.php">Go to the menu</a>
    </section>

<?php else: ?>
    <?php $items = $bill->getItems(); ?>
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
            <strong><?= $formatMoney($bill->getTotalCents()) ?></strong>
        </div>
    </section>

    <?php if ($result !== null): ?>
        <section class="split-card result-card">
            <h2>Who pays what</h2>
            <?php foreach ($result as $name => $amount): ?>
                <div class="share">
                    <span><?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= $formatMoney($amount) ?></strong>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <form method="post" action="bill.php" class="split-card split-form" id="split-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <h2>Split the bill</h2>

        <fieldset>
            <legend>1. How do you want to split it?</legend>
            <?php
            $methods = [
                'equal' => 'Equally',
                'items' => 'By items (each bill line is paid by one person)',
                'percent' => 'By percentages',
            ];
            ?>
            <?php foreach ($methods as $value => $label): ?>
                <label class="choice">
                    <input type="radio" name="method" value="<?= $value ?>"
                        <?= $form['method'] === $value ? 'checked' : '' ?>>
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset>
            <legend>2. Who is paying? (2 to <?= $maxPeople ?> names)</legend>
            <?php for ($slot = 0; $slot < $maxPeople; $slot++): ?>
                <div class="person-row">
                    <input type="text" name="names[<?= $slot ?>]" maxlength="30"
                        placeholder="Person <?= $slot + 1 ?>"
                        value="<?= htmlspecialchars((string) ($form['names'][$slot] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="method-percent">
                        <input type="number" name="percent[<?= $slot ?>]" min="0" max="100" step="0.01"
                            placeholder="%"
                            value="<?= htmlspecialchars((string) ($form['percent'][$slot] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </span>
                </div>
            <?php endfor; ?>
        </fieldset>

        <fieldset class="method-items">
            <legend>3. Who pays each bill line?</legend>
            <?php foreach ($items as $item): ?>
                <?php $chosen = (string) ($form['assign'][$item->getId()] ?? ''); ?>
                <div class="bill-row">
                    <span>
                        <?= htmlspecialchars($item->getName(), ENT_QUOTES, 'UTF-8') ?>
                        × <?= $item->getQuantity() ?>
                        (<?= $formatMoney($item->getLineTotalCents()) ?>)
                    </span>
                    <select name="assign[<?= htmlspecialchars($item->getId(), ENT_QUOTES, 'UTF-8') ?>]">
                        <option value="">Choose...</option>
                        <?php for ($slot = 0; $slot < $maxPeople; $slot++): ?>
                            <option value="<?= $slot ?>" <?= $chosen === (string) $slot ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) (($form['names'][$slot] ?? '') !== '' ? $form['names'][$slot] : 'Person ' . ($slot + 1)), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit" class="split-button">Calculate</button>
    </form>

    <script>
        // Show only the fields of the chosen method, and use the typed names in the "who pays" lists
        (function () {
            var form = document.getElementById('split-form');

            function update() {
                var method = form.querySelector('input[name="method"]:checked').value;
                form.querySelector('.method-items').style.display = method === 'items' ? '' : 'none';
                form.querySelectorAll('.method-percent').forEach(function (box) {
                    box.style.display = method === 'percent' ? '' : 'none';
                });
                form.querySelectorAll('.method-items select').forEach(function (select) {
                    Array.prototype.forEach.call(select.options, function (option, index) {
                        if (index === 0) { return; }
                        var name = form.querySelector('input[name="names[' + (index - 1) + ']"]').value.trim();
                        option.textContent = name !== '' ? name : 'Person ' + index;
                    });
                });
            }

            form.addEventListener('input', update);
            form.addEventListener('change', update);
            update();
        })();
    </script>

    <p class="note">
        Allocated shares always add up to the bill total. A bill line goes to one person only
        (a line with quantity 2 is not split between two people).
    </p>
<?php endif; ?>
</main>
