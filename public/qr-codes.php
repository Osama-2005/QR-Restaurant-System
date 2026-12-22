<?php
/*
 * qr-codes.php
 * US-01 View Menu: shows one QR code per table, to be printed and put on the tables.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$tables = (new Table($db))->getAll();

// Build the address from the current request, so the QR codes work on any server
$scheme = empty($_SERVER['HTTPS']) ? 'http' : 'https';
$baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/index.php?table=';

$pageTitle = 'Table QR Codes';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-3">Table QR Codes</h1>

<div class="row g-3">
    <?php foreach ($tables as $table): ?>
        <?php $url = $baseUrl . urlencode($table['qr_token']); ?>
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <h2 class="card-title h5">Table <?= e($table['table_number']) ?></h2>
                    <!-- The script below draws the QR code of data-url inside this div -->
                    <div class="qr-code d-flex justify-content-center my-3" data-url="<?= e($url) ?>"></div>
                    <a class="btn btn-outline-primary" href="<?= e($url) ?>">Open menu</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    // Draw a QR code in every box, using the address stored on it
    document.querySelectorAll('.qr-code').forEach(function (box) {
        new QRCode(box, { text: box.dataset.url, width: 180, height: 180 });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
