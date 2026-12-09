<?php
// GitHub "push" webhook receiver. Copied to public/deploy-hook.php in release builds.
// Disabled (404) unless deploy.webhookSecret (24+ characters) is set in ../.env. Optional: deploy.branch (default release).
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
$root = dirname(__DIR__);
$cfg  = [];
foreach (@file($root . '/.env', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    if (preg_match('/^\s*deploy\.(webhookSecret|branch)\s*=\s*(.*)$/', $line, $m)) {
        $cfg[$m[1]] = trim(trim($m[2]), "'\"");
    }
}
$secret = $cfg['webhookSecret'] ?? '';
if (strlen($secret) < 24) { http_response_code(404); exit('Not found'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('POST only'); }

$body = (string) file_get_contents('php://input', false, null, 0, 2000000);
$sig  = (string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
if (! hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $sig)) { http_response_code(403); exit('Bad signature'); }

$event = (string) ($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '');
if ($event === 'ping') { exit('pong'); }
$branch = $cfg['branch'] ?? 'release';
if (! preg_match('#^[A-Za-z0-9._/-]{1,100}$#', $branch)) { http_response_code(500); exit('Bad deploy.branch'); }
$data = json_decode($body, true);
if ($event !== 'push' || ! is_array($data) || ($data['ref'] ?? '') !== 'refs/heads/' . $branch) { http_response_code(202); exit('Ignored'); }

$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
if (! function_exists('exec') || in_array('exec', $disabled, true)) { http_response_code(500); exit('exec() is disabled on this server; use cron or the panel webhook instead'); }

@mkdir($root . '/writable/logs', 0775, true);
exec('nohup env HOME=' . escapeshellarg($root . '/writable') . ' bash ' . escapeshellarg($root . '/deploy/server-pull.sh') . ' ' . escapeshellarg($root) . ' ' . escapeshellarg($branch)
    . ' >> ' . escapeshellarg($root . '/writable/logs/deploy.log') . ' 2>&1 &');
http_response_code(202);
echo 'Deploy started';
