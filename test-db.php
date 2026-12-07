<?php
/**
 * test-db.php – checks the database connection from the command line (not deployed).
 *   PowerShell:  $env:DATABASE_URL="postgresql://mdrrmo_user:PASSWORD@HOST/mdrrmo_db"; php test-db.php
 *   (use the EXTERNAL Database URL from Render when testing on your laptop)
 */
require_once __DIR__ . '/src/database.php';

try {
    $pdo = getDatabaseConnection();
    echo "OK  Connected: " . $pdo->query('SELECT current_database()')->fetchColumn() . PHP_EOL;
    $pg = $pdo->query("SELECT extversion FROM pg_extension WHERE extname = 'postgis'")->fetchColumn();
    echo $pg ? "OK  PostGIS $pg" . PHP_EOL : "!!  PostGIS not installed – run sql/03_enable_postgis.sql" . PHP_EOL;
    $t = $pdo->query("SELECT to_regclass('public.emergency_incidents') IS NOT NULL")->fetchColumn();
    echo $t ? "OK  public.emergency_incidents exists – " . $pdo->query('SELECT COUNT(*) FROM public.emergency_incidents')->fetchColumn() . " report(s)" . PHP_EOL
            : "!!  Table missing – run sql/04_create_table.sql" . PHP_EOL;
} catch (Throwable $e) {
    echo "!!  " . $e->getMessage() . PHP_EOL;
    exit(1);
}
