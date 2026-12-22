<?php
// Health check used by the pipeline (smoke test after a deployment) and by monitoring.
// Answers 200 only if PHP runs AND the database answers a query. Deployment task AB#27.
// bootstrap.php is not used, because a health check does not need a session.

// A printed PHP warning (for example a TLS problem) would be sent before the status code
// and force it to 200. Warnings still go to the server log.
ini_set('display_errors', '0');

// The answer must be fresh every time, never a saved copy
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/database.php';

// If the connection fails, this stops the page with status 500
$db = (new Database())->connect();

// The smallest possible query: proves that the database really answers
try {
    $db->query('SELECT 1');
} catch (PDOException $e) {
    error_log('Health check query failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database query failed.');
}

header('Content-Type: application/json');
echo json_encode(['status' => 'ok', 'database' => 'ok']);
