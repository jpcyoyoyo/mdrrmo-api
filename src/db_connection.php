<?php
/**
 * src/db_connection.php
 * Returns ONE shared PDO connection to the Render PostgreSQL/PostGIS database.
 *
 * The connection string is read from the DATABASE_URL environment variable
 * (Render → mdrrmo-api → Environment → DATABASE_URL = Internal Database URL of mdrrmo-postgres).
 * The password is never written in this file or committed to GitHub.
 */

function getDatabaseConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $url = getenv('DATABASE_URL');
    if (!$url) {
        throw new RuntimeException('DATABASE_URL is not set.');
    }
    $p = parse_url($url);
    if ($p === false || empty($p['host']) || empty($p['path'])) {
        throw new RuntimeException('DATABASE_URL is not a valid postgresql:// URL.');
    }
    parse_str($p['query'] ?? '', $query);

    $host     = $p['host'];
    $port     = $p['port'] ?? 5432;
    $dbname   = ltrim($p['path'], '/');
    $user     = urldecode($p['user'] ?? '');
    $password = urldecode($p['pass'] ?? '');
    // Render requires SSL. Order: ?sslmode= in the URL, then PGSSLMODE, then "require".
    $sslmode  = $query['sslmode'] ?? (getenv('PGSSLMODE') ?: 'require');

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 10,
        ]);
        $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        throw new RuntimeException('Unable to connect to the database.');   // no credentials in the message
    }
    return $pdo;
}
