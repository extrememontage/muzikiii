<?php
// Small database helper for the container entrypoint. Usage: php dbtool.php wait|ext|installed
$pg   = getenv('DB_DRIVER') === 'Postgre';
$host = getenv('DB_HOST'); $port = getenv('DB_PORT') ?: ($pg ? '5432' : '3306');
$dsn  = $pg ? "pgsql:host=$host;port=$port;dbname=" . getenv('DB_NAME') : "mysql:host=$host;port=$port;dbname=" . getenv('DB_NAME') . ';charset=utf8mb4';
$connect = static fn() => new PDO($dsn, getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

switch ($argv[1] ?? '') {
    case 'wait':
        for ($i = 0; $i < 40; $i++) {
            try { $connect(); exit(0); } catch (Throwable $e) { fwrite(STDERR, "Waiting for the database ($i)...\n"); sleep(2); }
        }
        exit(1);
    case 'ext':
        if ($pg) {
            $db = $connect();
            foreach (['pgcrypto', 'pg_trgm', 'unaccent'] as $e) { $db->exec("CREATE EXTENSION IF NOT EXISTS $e"); }
        }
        exit(0);
    case 'installed':
        try { echo (int) $connect()->query('SELECT COUNT(*) FROM roles')->fetchColumn() > 0 ? '1' : '0'; } catch (Throwable $e) { echo '0'; }
        exit(0);
}
