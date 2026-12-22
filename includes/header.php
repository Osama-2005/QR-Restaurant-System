<?php
/*
 * header.php
 * Top part of every page: HTML head, navigation bar and flash message (all user stories).
 * A page can set $pageTitle before including this file.
 */

// Number shown on the Cart link: total quantity of all items in the cart
$cartCount = array_sum($_SESSION['cart'] ?? []);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'QR Restaurant') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<!-- Flex column as tall as the window, so the footer stays at the bottom on short pages -->
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">QR Restaurant</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Menu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php">
                        Cart <span class="badge bg-warning text-dark"><?= e($cartCount) ?></span>
                    </a>
                </li>
                <?php if (isset($_SESSION['last_order_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="order-status.php?id=<?= e($_SESSION['last_order_id']) ?>">My Order</a>
                    </li>
                <?php endif; ?>
                <!-- INTEGRATION: pages of Ubay's user stories (US-05, US-03, US-07) -->
                <li class="nav-item">
                    <a class="nav-link" href="bill.php">Split Bill</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="kitchen.php">Kitchen</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="reports.php">Reports</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
