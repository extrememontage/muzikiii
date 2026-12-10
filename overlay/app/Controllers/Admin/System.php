<?php

namespace App\Controllers\Admin;

use App\Libraries\EnvFile;
use App\Libraries\Payments\MpesaProvider;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use PDO;
use Throwable;

/**
 * Super Admin only: database, email and M-Pesa credentials, stored in the application's .env file.
 * Secrets are never sent back to the browser; a blank secret field keeps the stored value.
 */
class System extends AdminBase
{
    public function index(): string
    {
        $env = new EnvFile();
        $g   = static fn(string $k, string $d = '') => (string) (env($k) ?? $d);

        return view('admin/system/index', [
            'title' => 'System Settings', 'writable' => $env->isWritable(), 'envPath' => $env->path(), 'backups' => $env->backups(), 'tab' => (string) $this->request->getGet('tab'),
            'secure' => $this->request->isSecure(),
            'db' => ['driver' => $g('database.default.DBDriver', 'Postgre'), 'host' => $g('database.default.hostname', 'localhost'), 'port' => $g('database.default.port', '5432'),
                'name' => $g('database.default.database'), 'user' => $g('database.default.username'), 'hasPass' => $g('database.default.password') !== ''],
            'mail' => ['from' => $g('email.fromEmail'), 'fromName' => $g('email.fromName'), 'protocol' => $g('email.protocol', 'smtp'), 'host' => $g('email.SMTPHost'), 'port' => $g('email.SMTPPort', '587'),
                'user' => $g('email.SMTPUser'), 'crypto' => $g('email.SMTPCrypto', 'tls'), 'hasPass' => $g('email.SMTPPass') !== ''],
            'mp' => ['env' => $g('mpesa.env', 'sandbox'), 'shortcode' => $g('mpesa.shortcode'), 'ttype' => $g('mpesa.transactionType', 'CustomerPayBillOnline'), 'partyB' => $g('mpesa.partyB'),
                'callbackUrl' => $g('mpesa.callbackUrl'), 'ips' => $g('mpesa.allowedIps'), 'hasKey' => $g('mpesa.consumerKey') !== '', 'hasSecret' => $g('mpesa.consumerSecret') !== '',
                'hasPasskey' => $g('mpesa.passkey') !== '', 'hasCb' => strlen($g('mpesa.callbackSecret')) >= 24, 'ok' => (new MpesaProvider())->configured()],
        ]);
    }

    // ---- database --------------------------------------------------------------

    public function testDatabase(): ResponseInterface
    {
        if ($r = $this->limit('systest_', 30, 600)) { return $r; }
        if (! $this->validate($this->dbRules())) { return $this->fail422(); }
        $err = $this->checkDatabase($this->dbInput());

        return $this->response->setJSON(['ok' => $err === null, 'message' => $err ?? 'Connected, and the Mziki tables were found.']);
    }

    public function saveDatabase(): ResponseInterface
    {
        if ($r = $this->guardWrite()) { return $r; }
        if (! $this->validate($this->dbRules())) { return $this->fail422(); }
        $c = $this->dbInput();
        if (preg_match('/\$\{/', $c['pass'])) { return $this->done(false, 'Please fix the highlighted fields.', null, ['db_pass' => 'The password cannot contain ${.'], 422); }
        if ($err = $this->checkDatabase($c)) {
            return $this->done(false, 'Not saved: ' . $err, null, [], 422);
        }
        $my = $c['driver'] === 'MySQLi';
        $pairs = ['database.default.DBDriver' => $c['driver'], 'database.default.hostname' => $c['host'], 'database.default.port' => (string) $c['port'], 'database.default.database' => $c['name'],
            'database.default.username' => $c['user'], 'database.default.password' => $c['pass'], 'database.default.charset' => $my ? 'utf8mb4' : 'utf8',
            'database.default.DBCollat' => $my ? 'utf8mb4_unicode_ci' : 'utf8_general_ci'];

        return $this->persist($pairs, 'database', 'Database settings saved. The next request already uses them.');
    }

    // ---- email -----------------------------------------------------------------

    public function testEmail(): ResponseInterface
    {
        if ($r = $this->limit('systest_', 30, 600)) { return $r; }
        if (! $this->validate($this->mailRules())) { return $this->fail422(); }
        $c  = $this->mailInput();
        $to = (string) ((new UserModel())->find(session()->get('user_id'))['email'] ?? '');
        try {
            $mail = \Config\Services::email(null, false);
            $mail->initialize(['protocol' => $c['protocol'], 'SMTPHost' => $c['host'], 'SMTPUser' => $c['user'], 'SMTPPass' => $c['pass'], 'SMTPPort' => (int) $c['port'],
                'SMTPCrypto' => $c['crypto'] === 'none' ? '' : $c['crypto'], 'SMTPTimeout' => 10, 'mailType' => 'html']);
            $mail->setFrom($c['from'], $c['fromName']);
            $mail->setTo($to);
            $mail->setSubject('Test email from ' . (string) setting('site_name', 'your site'));
            $mail->setMessage('<p>This test email confirms your email settings work.</p>');
            $ok = $mail->send(false);
            $detail = $ok ? '' : trim(preg_replace('/\s+/', ' ', strip_tags($mail->printDebugger([]))));
        } catch (Throwable $e) {
            $ok = false; $detail = $e->getMessage();
        }

        return $this->response->setJSON(['ok' => $ok, 'message' => $ok ? "Test email sent to $to." : 'Sending failed: ' . mb_substr($detail, 0, 300)]);
    }

    public function saveEmail(): ResponseInterface
    {
        if ($r = $this->guardWrite()) { return $r; }
        if (! $this->validate($this->mailRules())) { return $this->fail422(); }
        $c = $this->mailInput();
        if (preg_match('/\$\{/', $c['pass'])) { return $this->done(false, 'Please fix the highlighted fields.', null, ['smtp_pass' => 'The password cannot contain ${.'], 422); }
        $pairs = ['email.fromEmail' => $c['from'], 'email.fromName' => $c['fromName'], 'email.protocol' => $c['protocol'], 'email.SMTPHost' => $c['host'], 'email.SMTPPort' => (string) $c['port'],
            'email.SMTPUser' => $c['user'], 'email.SMTPPass' => $c['pass'], 'email.SMTPCrypto' => $c['crypto'] === 'none' ? '' : $c['crypto'], 'email.mailType' => 'html'];

        return $this->persist($pairs, 'email', 'Email settings saved.');
    }

    // ---- M-Pesa ----------------------------------------------------------------

    public function testMpesa(): ResponseInterface
    {
        if ($r = $this->limit('systest_', 30, 600)) { return $r; }
        if (! $this->validate($this->mpesaRules())) { return $this->fail422(); }
        $c = $this->mpesaInput();
        if ($c['key'] === '' || $c['secret'] === '') {
            return $this->response->setJSON(['ok' => false, 'message' => 'Enter the consumer key and secret first (or save them).']);
        }
        try {
            $client = \Config\Services::curlrequest(['baseURI' => $c['env'] === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke', 'timeout' => 15, 'http_errors' => false]);
            $res  = $client->request('GET', '/oauth/v1/generate?grant_type=client_credentials', ['auth' => [$c['key'], $c['secret']]]);
            $data = json_decode((string) $res->getBody(), true) ?: [];
            $ok   = ! empty($data['access_token']);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'message' => 'Could not reach Safaricom: ' . mb_substr($e->getMessage(), 0, 200)]);
        }

        return $this->response->setJSON(['ok' => $ok, 'message' => $ok ? 'Safaricom accepted the consumer key and secret (' . $c['env'] . ').' : 'Safaricom rejected the key/secret (HTTP ' . $res->getStatusCode() . ').',
            'details' => ($ok ? [] : [MpesaProvider::explain(['code' => 'token'])]) + MpesaProvider::advice($this->mpesaCfg($c), base_url())]);
    }

    /** Typed-in values as the provider's settings, plus the callback address that would be used. */
    private function mpesaCfg(array $c): array
    {
        return ['env' => $c['env'], 'shortcode' => $c['shortcode'], 'transactionType' => $c['ttype'], 'partyB' => $c['partyB'], 'consumerKey' => $c['key'], 'consumerSecret' => $c['secret'],
            'passkey' => $c['passkey'], 'callbackSecret' => $c['cb'], 'callbackUrl' => trim((string) $this->request->getPost('callback_url'))];
    }

    /**
     * Sends a real KES 1 STK Push to the phone typed in the box, using the values on the form (nothing is saved, no donation is recorded).
     * The answer shows exactly what Safaricom said, so a failing setup can be fixed without guessing.
     */
    public function testStk(): ResponseInterface
    {
        if ($r = $this->limit('systk_', 6, 600)) { return $r; }
        if (! $this->validate($this->mpesaRules())) { return $this->fail422(); }
        $c     = $this->mpesaInput();
        $cfg   = $this->mpesaCfg($c);
        $notes = MpesaProvider::advice($cfg, base_url());
        $phone = \App\Libraries\Payments\DonationService::normalizePhone((string) $this->request->getPost('test_phone'));
        if (! $phone) {
            return $this->response->setJSON(['ok' => false, 'message' => 'Type your own Safaricom number in the test box first, for example 0712 345 678.', 'details' => $notes]);
        }
        foreach (['consumerKey' => 'consumer key', 'consumerSecret' => 'consumer secret', 'shortcode' => 'shortcode', 'passkey' => 'passkey'] as $k => $label) {
            if (trim((string) $cfg[$k]) === '') {
                return $this->response->setJSON(['ok' => false, 'message' => 'The ' . $label . ' is empty. Fill it in (or save it first) and try again.', 'details' => $notes]);
            }
        }
        $cfg['callbackSecret'] = strlen($cfg['callbackSecret']) >= 24 ? $cfg['callbackSecret'] : bin2hex(random_bytes(16));
        try {
            $r = (new MpesaProvider($cfg))->initiate('TEST' . strtoupper(bin2hex(random_bytes(3))), 1, $phone, 'Test');
        } catch (\App\Libraries\Payments\MpesaException $e) {
            $d = $e->detail;

            return $this->response->setJSON(['ok' => false, 'message' => 'Safaricom did not send the prompt.',
                'details' => array_merge(['Safaricom said (HTTP ' . ($d['http'] ?? '?') . ', code ' . (($d['code'] ?? '') ?: 'none') . '): ' . ($d['message'] ?? ''), 'What it usually means: ' . MpesaProvider::explain($d)], $notes)]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'message' => 'The test could not be completed: ' . mb_substr($e->getMessage(), 0, 160), 'details' => $notes]);
        }
        $this->log('admin.system.mpesa_test_push', 'system');

        return $this->response->setJSON(['ok' => true, 'message' => 'Safaricom accepted the request. A KES 1 prompt should appear on ' . \App\Libraries\Payments\DonationService::maskPhone($phone) . ' within seconds. Entering the PIN pays KES 1; cancelling costs nothing.',
            'details' => $notes]);
    }

    public function saveMpesa(): ResponseInterface
    {
        if ($r = $this->guardWrite()) { return $r; }
        if (! $this->validate($this->mpesaRules())) { return $this->fail422(); }
        $c = $this->mpesaInput();
        $ips = array_filter(array_map('trim', explode(',', (string) $this->request->getPost('allowed_ips'))));
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP)) { return $this->done(false, 'Please fix the highlighted fields.', null, ['allowed_ips' => "\"$ip\" is not a valid IP address."], 422); }
        }
        $cbUrl = trim((string) $this->request->getPost('callback_url'));
        if ($cbUrl !== '' && ! preg_match('#^https://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#', $cbUrl)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['callback_url' => 'Use an https:// address without a query string.'], 422);
        }
        if ($c['env'] === 'production' && ($c['key'] === '' || $c['secret'] === '' || $c['passkey'] === '' || strlen($c['cb']) < 24)) {
            return $this->done(false, 'Production needs the consumer key, secret, passkey and a callback secret of 24+ characters.', null, [], 422);
        }
        $pairs = ['mpesa.env' => $c['env'], 'mpesa.consumerKey' => $c['key'], 'mpesa.consumerSecret' => $c['secret'], 'mpesa.shortcode' => $c['shortcode'], 'mpesa.passkey' => $c['passkey'],
            'mpesa.transactionType' => $c['ttype'], 'mpesa.partyB' => $c['partyB'], 'mpesa.callbackSecret' => $c['cb'], 'mpesa.callbackUrl' => $cbUrl, 'mpesa.allowedIps' => implode(',', $ips)];

        return $this->persist($pairs, 'mpesa', 'M-Pesa settings saved.');
    }

    public function revert(): ResponseInterface
    {
        if ($r = $this->guardWrite()) { return $r; }
        $this->log('admin.system.reverted', 'system');
        $ok = (new EnvFile())->revert();

        return $ok ? $this->done(true, 'The previous settings were restored.', '/admin/system') : $this->done(false, 'There is no backup to restore.', null, [], 404);
    }

    // ---- helpers ---------------------------------------------------------------

    /** Rate limit + .env writable + password re-check for every change. */
    private function guardWrite(): ?ResponseInterface
    {
        if ($r = $this->limit('syssave_', 12, 3600)) { return $r; }
        if (! (new EnvFile())->isWritable()) {
            return $this->done(false, 'The .env file is not writable by the web server. See docs/system-settings.md.', null, [], 409);
        }
        $pw   = (string) $this->request->getPost('current_password');
        $hash = (string) ((new UserModel())->find(session()->get('user_id'))['password_hash'] ?? '');
        if ($pw === '' || ! password_verify($pw, $hash)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['current_password' => 'Enter your current password to confirm.'], 422);
        }

        return null;
    }

    private function limit(string $prefix, int $max, int $seconds): ?ResponseInterface
    {
        return service('throttler')->check($prefix . md5((string) session()->get('user_id')), $max, $seconds) ? null
            : $this->done(false, 'Too many attempts. Please wait a while.', null, [], 429);
    }

    private function persist(array $pairs, string $tab, string $message): ResponseInterface
    {
        $env = new EnvFile();
        try {
            $this->log('admin.system.' . $tab, 'system', null, ['keys' => array_keys($pairs)]);   // key names only, never values
            $changed = $env->update($pairs);
        } catch (Throwable $e) {
            log_message('error', 'System settings write failed: ' . $e->getMessage());

            return $this->done(false, 'Could not write the settings: ' . $e->getMessage(), null, [], 500);
        }

        return $this->done(true, $changed ? $message : 'Nothing changed.', '/admin/system?tab=' . $tab);
    }

    private function fail422(): ResponseInterface
    {
        return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
    }

    private function cur(string $key): string { return (string) (env($key) ?? ''); }

    private function dbRules(): array
    {
        return ['db_driver' => 'required|in_list[Postgre,MySQLi]', 'db_host' => 'required|max_length[190]|regex_match[/^[A-Za-z0-9._:\[\]-]+$/]', 'db_port' => 'required|integer|greater_than[0]|less_than[65536]',
            'db_name' => 'required|regex_match[/^[A-Za-z0-9_.$@-]{1,100}$/]', 'db_user' => 'required|regex_match[/^[A-Za-z0-9_.$@-]{1,100}$/]',
            'db_pass' => 'permit_empty|max_length[200]|regex_match[/^[^\\\\"\'\r\n\x00]*$/]'];
    }

    private function dbInput(): array
    {
        $p = (string) $this->request->getPost('db_pass');

        return ['driver' => (string) $this->request->getPost('db_driver'), 'host' => trim((string) $this->request->getPost('db_host')), 'port' => (int) $this->request->getPost('db_port'),
            'name' => trim((string) $this->request->getPost('db_name')), 'user' => trim((string) $this->request->getPost('db_user')), 'pass' => $p !== '' ? $p : $this->cur('database.default.password')];
    }

    /** Returns an error message, or null when the connection works and the Mziki tables exist. */
    private function checkDatabase(array $c): ?string
    {
        $pg = $c['driver'] === 'Postgre';
        if (! extension_loaded($pg ? 'pdo_pgsql' : 'pdo_mysql')) {
            return 'The PHP extension ' . ($pg ? 'pdo_pgsql' : 'pdo_mysql') . ' is not installed on this server.';
        }
        $dsn = $pg ? "pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}" : "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 6]);
        } catch (Throwable $e) {
            return 'Could not connect: ' . mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 200);
        }
        try {
            $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        } catch (Throwable $e) {
            return 'Connected, but this database has no Mziki tables. Restore a backup or run the migrations there first.';
        }

        return null;
    }

    private function mailRules(): array
    {
        return ['from_email' => 'required|valid_email|max_length[190]', 'from_name' => 'permit_empty|max_length[100]|regex_match[/^[^\r\n"\\\\]*$/]', 'protocol' => 'required|in_list[smtp,sendmail,mail]',
            'smtp_host' => 'permit_empty|max_length[190]|regex_match[/^[A-Za-z0-9._:\[\]-]+$/]', 'smtp_port' => 'permit_empty|integer|greater_than[0]|less_than[65536]',
            'smtp_user' => 'permit_empty|max_length[190]|regex_match[/^[^\r\n\x00]*$/]', 'smtp_pass' => 'permit_empty|max_length[200]|regex_match[/^[^\r\n\x00]*$/]', 'smtp_crypto' => 'permit_empty|in_list[none,tls,ssl]'];
    }

    private function mailInput(): array
    {
        $p = (string) $this->request->getPost('smtp_pass');

        return ['from' => trim((string) $this->request->getPost('from_email')), 'fromName' => trim((string) $this->request->getPost('from_name')), 'protocol' => (string) $this->request->getPost('protocol'),
            'host' => trim((string) $this->request->getPost('smtp_host')), 'port' => (int) ($this->request->getPost('smtp_port') ?: 587), 'user' => trim((string) $this->request->getPost('smtp_user')),
            'pass' => $this->request->getPost('clear_smtp_pass') === '1' ? '' : ($p !== '' ? $p : $this->cur('email.SMTPPass')), 'crypto' => (string) ($this->request->getPost('smtp_crypto') ?: 'none')];
    }

    private function mpesaRules(): array
    {
        $secret = 'permit_empty|max_length[200]|regex_match[/^[\x21-\x7E]+$/]';

        return ['mpesa_env' => 'required|in_list[sandbox,production]', 'shortcode' => 'required|regex_match[/^\d{5,7}$/]', 'transaction_type' => 'required|in_list[CustomerPayBillOnline,CustomerBuyGoodsOnline]',
            'party_b' => 'permit_empty|regex_match[/^\d{5,7}$/]', 'consumer_key' => $secret, 'consumer_secret' => $secret, 'passkey' => $secret,
            'callback_secret' => 'permit_empty|regex_match[/^[A-Za-z0-9_-]{24,100}$/]'];
    }

    private function mpesaInput(): array
    {
        $keep = fn(string $field, string $envKey) => ($v = (string) $this->request->getPost($field)) !== '' ? $v : $this->cur($envKey);

        return ['env' => (string) $this->request->getPost('mpesa_env'), 'shortcode' => trim((string) $this->request->getPost('shortcode')), 'ttype' => (string) $this->request->getPost('transaction_type'),
            'partyB' => trim((string) $this->request->getPost('party_b')), 'key' => $keep('consumer_key', 'mpesa.consumerKey'), 'secret' => $keep('consumer_secret', 'mpesa.consumerSecret'),
            'passkey' => $keep('passkey', 'mpesa.passkey'), 'cb' => $keep('callback_secret', 'mpesa.callbackSecret')];
    }
}
