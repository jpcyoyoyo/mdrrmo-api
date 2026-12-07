<?php
/**
 * GET /  — API welcome message (Part 6 Step 10) + database check.
 */
require_once __DIR__ . '/../src/database.php';

send_cors('GET, OPTIONS');
$database = 'not connected'; $postgis = null;
try {
    $pdo = getDatabaseConnection();
    $database = 'connected';
    $postgis = $pdo->query("SELECT extversion FROM pg_extension WHERE extname = 'postgis'")->fetchColumn() ?: 'not installed';
} catch (Throwable $e) {
    error_log('[mdrrmo-api] ' . $e->getMessage());
}
json_out([
    'success'  => true,
    'message'  => 'Malitbog MDRRMO API is running.',
    'database' => $database,
    'postgis'  => $postgis,
]);
