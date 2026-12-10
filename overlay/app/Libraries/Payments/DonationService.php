<?php

namespace App\Libraries\Payments;

use App\Libraries\AuthMailer;
use App\Libraries\Dialect;
use Config\Database;
use RuntimeException;
use Throwable;

/** Creates donations, talks to the provider and applies results. Money is only marked paid here, never from the browser. */
class DonationService
{
    public function __construct(private ?PaymentProvider $provider = null)
    {
        $this->provider ??= new MpesaProvider();
    }

    /** Donation methods currently shown to visitors (admin switches AND working credentials). */
    public static function enabledMethods(): array
    {
        helper('ui');
        if (! setting('donations_enabled', true)) {
            return [];
        }
        $m = [];
        if (setting('donate_mpesa_enabled', true) && (new MpesaProvider())->configured()) {
            $m[] = 'mpesa';
        }
        if (setting('donate_manual_enabled', false) && (self::manualDetails()['paybill'] !== '' || self::manualDetails()['till'] !== '' || trim((string) setting('donate_manual_text', '')) !== '')) {
            $m[] = 'manual';
        }

        return $m;
    }

    /** Numbers shown in the "pay directly" guide on the donate page. */
    public static function manualDetails(): array
    {
        helper('ui');
        $n = static fn (string $k): string => preg_match('/^\d{5,7}$/', $v = trim((string) setting($k, ''))) ? $v : '';

        return ['paybill' => $n('donate_paybill'), 'account' => mb_substr(trim((string) setting('donate_paybill_account', '')), 0, 30), 'till' => $n('donate_till'),
            'name' => mb_substr(trim((string) setting('donate_business_name', '')), 0, 60)];
    }

    /** Kenyan numbers to 2547XXXXXXXX / 2541XXXXXXXX, or null when invalid. */
    public static function normalizePhone(string $raw): ?string
    {
        $d = preg_replace('/[^0-9]/', '', $raw);
        if (preg_match('/^0([17]\d{8})$/', $d, $m) || preg_match('/^([17]\d{8})$/', $d, $m)) {
            $d = '254' . $m[1];
        }

        return preg_match('/^254[17]\d{8}$/', $d) ? $d : null;
    }

    public static function maskPhone(string $phone): string
    {
        return substr($phone, 0, 5) . '****' . substr($phone, -3);
    }

    /**
     * Records a pending donation and sends the STK push.
     *
     * @return array{ok: bool, message: string, reference?: string}
     */
    public function start(array $d): array
    {
        helper('uuid');
        $db  = Database::connect();
        $id  = uuid_v4();
        $ref = $this->newReference('DON');
        $db->query('INSERT INTO donations (id, reference, user_id, donor_name, donor_email, is_anonymous, amount, currency, payment_method, status, metadata) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $ref, $d['user_id'] ?? null, $d['anonymous'] ? null : ($d['name'] ?: null), $d['email'] ?: null, (bool) $d['anonymous'], $d['amount'], 'KES', 'mpesa', 'pending', json_encode(['ip_hash' => hash('sha256', (string) $d['ip'])])]);

        try {
            $r = $this->provider->initiate($ref, (int) $d['amount'], $d['phone'], 'Donation');
        } catch (RuntimeException $e) {
            $db->query("UPDATE donations SET status = 'failed' WHERE id = ?", [$id]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
        $db->query('INSERT INTO donation_transactions (id, donation_id, provider, merchant_request_id, checkout_request_id, phone_masked, status, raw_payload) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid_v4(), $id, $this->provider->name(), $r['merchant_request_id'], $r['checkout_request_id'], self::maskPhone($d['phone']), 'initiated', json_encode($r['raw'])]);

        return ['ok' => true, 'message' => 'Check your phone and enter your M-Pesa PIN to complete the donation.', 'reference' => $ref];
    }

    /** Handles Safaricom's callback body. Always safe to call more than once. */
    public function handleCallback(array $payload): void
    {
        $cb = $payload['Body']['stkCallback'] ?? null;
        if (! is_array($cb) || empty($cb['CheckoutRequestID'])) {
            return;
        }
        $meta = [];
        foreach (($cb['CallbackMetadata']['Item'] ?? []) as $item) {
            if (isset($item['Name'])) { $meta[$item['Name']] = $item['Value'] ?? null; }
        }
        $code  = (int) ($cb['ResultCode'] ?? 1);
        $state = $code === 0 ? 'success' : ($code === 1032 ? 'cancelled' : 'failed');
        $this->applyResult((string) $cb['CheckoutRequestID'], $state, $code, (string) ($cb['ResultDesc'] ?? ''), $meta, $payload);
    }

    /** Asks the provider for the final state of a pending donation (server to server). Returns the donation status. */
    public function reconcile(string $donationId): string
    {
        $db = Database::connect();
        $row = $db->query("SELECT d.status, t.checkout_request_id FROM donations d JOIN donation_transactions t ON t.donation_id = d.id WHERE d.id = ? AND t.status = 'initiated' ORDER BY t.created_at DESC LIMIT 1", [$donationId])->getRowArray();
        if (! $row) {
            return (string) ($db->table('donations')->select('status')->where('id', $donationId)->get()->getRow('status') ?? 'pending');
        }
        if ($row['status'] !== 'pending' || ! $this->provider->configured()) {
            return $row['status'];
        }
        try {
            $q = $this->provider->query($row['checkout_request_id']);
        } catch (Throwable $e) {
            return 'pending';
        }
        if ($q['state'] !== 'pending') {
            $this->applyResult($row['checkout_request_id'], $q['state'], $q['code'], (string) $q['desc'], [], ['source' => 'query']);
        }

        return (string) $db->table('donations')->select('status')->where('id', $donationId)->get()->getRow('status');
    }

    public function applyResult(string $checkoutId, string $state, ?int $code, string $desc, array $meta, array $raw): bool
    {
        $db = Database::connect();
        $tx = $db->query('SELECT t.id AS tx_id, t.donation_id, d.status, d.amount, d.donor_email, d.donor_name, d.reference FROM donation_transactions t JOIN donations d ON d.id = t.donation_id WHERE t.checkout_request_id = ?', [$checkoutId])->getRowArray();
        if (! $tx || $tx['status'] !== 'pending') {
            return false;   // unknown request, or already settled (callbacks can arrive twice)
        }
        $payload = mb_substr(json_encode($raw), 0, 20000);
        $now     = Dialect::now();

        if ($state === 'success' && isset($meta['Amount']) && (int) round((float) $meta['Amount']) !== (int) round((float) $tx['amount'])) {
            log_message('warning', "M-Pesa amount mismatch for {$tx['reference']}: expected {$tx['amount']}, got {$meta['Amount']}");
            $db->query("UPDATE donation_transactions SET status = 'failed', result_code = ?, result_desc = ?, raw_payload = ? WHERE id = ?", [$code, 'Amount mismatch: paid ' . $meta['Amount'], $payload, $tx['tx_id']]);

            return false;
        }

        $db->transStart();
        if ($state === 'success') {
            $db->query("UPDATE donations SET status = 'paid', paid_at = ? WHERE id = ? AND status = 'pending'", [$now, $tx['donation_id']]);
            if ($db->affectedRows() < 1) {
                $db->transComplete();

                return false;
            }
        } else {
            $db->query('UPDATE donations SET status = ? WHERE id = ? AND status = ?', [$state === 'cancelled' ? 'cancelled' : 'failed', $tx['donation_id'], 'pending']);
        }
        $db->query('UPDATE donation_transactions SET status = ?, result_code = ?, result_desc = ?, provider_receipt = ?, raw_payload = ? WHERE id = ?',
            [$state === 'success' ? 'success' : ($state === 'cancelled' ? 'cancelled' : 'failed'), $code, mb_substr($desc, 0, 500), isset($meta['MpesaReceiptNumber']) ? (string) $meta['MpesaReceiptNumber'] : null, $payload, $tx['tx_id']]);
        $db->transComplete();
        if (! $db->transStatus()) {
            log_message('error', "Could not store the result for donation {$tx['reference']}");

            return false;
        }
        if ($state === 'success') { $this->sendReceipt($tx); }

        return true;
    }

    private function sendReceipt(array $tx): void
    {
        if (empty($tx['donor_email'])) {
            return;
        }
        try {
            $mail = new AuthMailer();
            $mail->send($tx['donor_email'], 'Thank you for your donation', $mail->template('Thank you!', 'We received your donation of KES ' . number_format((float) $tx['amount']) . ' (reference ' . $tx['reference'] . '). It helps keep the library free.', 'Visit the library', site_url('/')));
        } catch (Throwable $e) {
            log_message('error', 'Donation receipt failed: ' . $e->getMessage());
        }
    }

    public function newReference(string $prefix): string
    {
        $db = Database::connect();
        do {
            $ref = $prefix . strtoupper(substr(bin2hex(random_bytes(6)), 0, 9));
        } while ($db->table('donations')->where('reference', $ref)->countAllResults());

        return $ref;
    }
}
