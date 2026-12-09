<?php
// CI helper: creates a pending M-Pesa donation directly in the database and prints its reference.
// Usage: php scripts/ci-donation-test.php path/to/.env
$env = [];
foreach (file($argv[1], FILE_IGNORE_NEW_LINES) as $l) {
    if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/', $l, $m)) { $env[$m[1]] = trim($m[2], " '\""); }
}
$pg   = ($env['database.default.DBDriver'] ?? 'Postgre') === 'Postgre';
$host = $env['database.default.hostname']; $port = $env['database.default.port']; $name = $env['database.default.database'];
$dsn  = $pg ? "pgsql:host=$host;port=$port;dbname=$name" : "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
$db   = new PDO($dsn, $env['database.default.username'], $env['database.default.password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$uuid = static function (): string { $d = random_bytes(16); $d[6] = chr(ord($d[6]) & 0x0f | 0x40); $d[8] = chr(ord($d[8]) & 0x3f | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4)); };
$ref  = 'DON' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 9));
$id   = $uuid();
$checkout = $argv[2] ?? 'ws_CO_CI_TEST_1';
$db->prepare("INSERT INTO donations (id, reference, amount, currency, payment_method, status) VALUES (?, ?, 500, 'KES', 'mpesa', 'pending')")->execute([$id, $ref]);
$db->prepare("INSERT INTO donation_transactions (id, donation_id, provider, checkout_request_id, status) VALUES (?, ?, 'mpesa', ?, 'initiated')")->execute([$uuid(), $id, $checkout]);
echo $ref;
