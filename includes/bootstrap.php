<?php
/*
 * bootstrap.php
 * Shared start-up code, included first by every page (all user stories).
 * Starts the session, loads the helpers and classes, and connects to the database.
 */

// PHP dates and times are in Jordan time
date_default_timezone_set('Asia/Amman');

// The session keeps the table, the cart and the last order between pages
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Load a class automatically: class X is in src/models/X.php or src/services/X.php
spl_autoload_register(function ($class) {
    foreach (['models', 'services'] as $folder) {
        $file = __DIR__ . '/../src/' . $folder . '/' . $class . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// One PDO connection that the whole page uses
$db = (new Database())->connect();

// Jordan uses UTC+3 all year (no daylight saving since 2022). Setting it on the connection
// makes NOW() and the CURRENT_TIMESTAMP defaults use Jordan time, locally and on Azure.
$db->exec("SET time_zone = '+03:00'");
