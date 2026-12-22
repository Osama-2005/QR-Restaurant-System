<?php
/*
 * functions.php
 * Small helper functions used by all pages (all user stories).
 */

// Escape a value before printing it in HTML (protects against XSS)
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Show an amount as money, for example "2.50 JOD"
function money($amount)
{
    return number_format((float) $amount, 2) . ' JOD';
}

// Go to another page and stop the current script
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Save a message to show on the next page (useful after a redirect)
function flash($msg, $type = 'success')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

// Return the saved message and remove it, so it is shown only once
function getFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

// Id of the customer's table, or null if no QR code was scanned yet
function currentTableId()
{
    return $_SESSION['table_id'] ?? null;
}
