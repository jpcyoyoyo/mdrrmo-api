<?php
/**
 * src/database.php
 * Shared helpers for the endpoints: CORS, JSON responses, validation lists,
 * and the public.emergency_incidents table definition.
 */
require_once __DIR__ . '/db_connection.php';
date_default_timezone_set('Asia/Manila');

/* Must match the CHECK constraint chk_emergency_type in sql/04_create_table.sql */
const EMERGENCY_TYPES = ['Flood', 'Fire', 'Landslide', 'Road Accident', 'Medical Emergency', 'Storm/Typhoon', 'Earthquake', 'Other'];
/* Status workflow used by the MDRRMO Command Center */
const INCIDENT_STATUSES = ['reported', 'under_assessment', 'dispatched', 'resolved'];
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;            // 5 MB
const MAX_DESCRIPTION_BYTES = 5000;

/* ---------- CORS ----------
   Render → Environment → ALLOWED_ORIGINS = comma-separated Hatchable URLs, e.g.
   https://mdrrmo-constituents-xxxx.hatchable.site,https://mdrrmo-command-xxxx.hatchable.site
   If ALLOWED_ORIGINS is not set, every origin is allowed (useful while testing). */
function send_cors(string $methods = 'GET, POST, OPTIONS'): void
{
    $allowed = trim((string) getenv('ALLOWED_ORIGINS'));
    $origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($allowed === '' || $allowed === '*') {
        header('Access-Control-Allow-Origin: *');
    } elseif ($origin !== '' && in_array(rtrim($origin, '/'), array_map(fn ($o) => rtrim(trim($o), '/'), explode(',', $allowed)), true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }
    header('Access-Control-Allow-Methods: ' . $methods);
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Admin-Key');
    header('Access-Control-Max-Age: 86400');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $code = 400, array $errors = []): void
{
    $body = ['success' => false, 'message' => $message];
    if ($errors) {
        $body['errors'] = $errors;
    }
    json_out($body, $code);
}

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        header('Allow: ' . $method . ', OPTIONS');
        fail("Method not allowed. Use $method.", 405);
    }
}

/** Form-data ($_POST) is the main format; a JSON body is also accepted for testing. */
function request_data(): array
{
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input') ?: '', true);
        return is_array($json) ? $json : [];
    }
    return $_POST;
}

/** Creates public.emergency_incidents (same definition as sql/04_create_table.sql) if it does not exist yet. */
function ensure_schema(): PDO
{
    $pdo = getDatabaseConnection();
    if ($pdo->query("SELECT to_regclass('public.emergency_incidents') IS NOT NULL")->fetchColumn()) {
        return $pdo;
    }
    $pdo->exec('CREATE EXTENSION IF NOT EXISTS postgis');
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    return $pdo;
}

function iso_time(string $t): string
{
    return (new DateTime($t))->setTimezone(new DateTimeZone('Asia/Manila'))->format('c');
}

/** Converts a database row to JSON-friendly numbers (same as the instructor's list.php). */
function format_incident(array $r): array
{
    $r['incident_id'] = (int) $r['incident_id'];
    if (isset($r['persons_affected']) && is_numeric($r['persons_affected'])) { $r['persons_affected'] = (int) $r['persons_affected']; }
    foreach (['latitude', 'longitude', 'gps_accuracy'] as $k) {
        if (isset($r[$k]) && is_numeric($r[$k])) { $r[$k] = (float) $r[$k]; }
    }
    foreach (['reported_at', 'updated_at'] as $k) {      // ISO 8601, e.g. 2026-12-07T12:34:35+08:00
        if (!empty($r[$k])) { $r[$k] = iso_time($r[$k]); }
    }
    return $r;
}

function run_endpoint(callable $fn, string $publicError = 'Server error. Check the Render server logs.'): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        error_log('[mdrrmo-api] ' . $e->getMessage());
        fail($publicError, 500);
    }
}
