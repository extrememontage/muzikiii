<?php

namespace App\Controllers;

use App\Libraries\Payments\DonationService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Donations extends BaseController
{
    public function index(): string
    {
        return view('donations/index', [
            'title'   => 'Donate',
            'methods' => DonationService::enabledMethods(),
            'amounts' => array_map('intval', (array) setting('donation_amounts', [200, 500, 1000, 2500])),
            'manual'  => (string) setting('donate_manual_text', ''),
            'pay'     => DonationService::manualDetails(),
            'open'    => (bool) setting('donations_enabled', true),
        ]);
    }

    /** POST /donate: starts an M-Pesa STK Push. */
    public function submit(): ResponseInterface
    {
        if (! in_array('mpesa', DonationService::enabledMethods(), true)) {
            return $this->json(false, 'M-Pesa donations are not available right now.', 403);
        }
        if (! service('throttler')->check('don_' . md5($this->request->getIPAddress()), 6, 600)) {
            return $this->json(false, 'Too many attempts. Please wait a few minutes and try again.', 429);
        }
        if (! $this->validate(['amount' => 'required|integer|greater_than_equal_to[10]|less_than_equal_to[150000]', 'phone' => 'required|max_length[20]',
            'donor_name' => 'permit_empty|max_length[120]', 'donor_email' => 'permit_empty|valid_email|max_length[190]'],
            ['amount' => ['greater_than_equal_to' => 'The minimum donation is KES 10.', 'less_than_equal_to' => 'M-Pesa allows up to KES 150,000 per payment.', 'integer' => 'Enter a whole number of shillings.']])) {
            return $this->json(false, 'Please fix the highlighted fields.', 422, $this->validator->getErrors());
        }
        $phone = DonationService::normalizePhone((string) $this->request->getPost('phone'));
        if (! $phone) {
            return $this->json(false, 'Please fix the highlighted fields.', 422, ['phone' => 'Enter a valid Safaricom number, for example 0712 345 678.']);
        }
        $r = (new DonationService())->start([
            'amount' => (int) $this->request->getPost('amount'), 'phone' => $phone, 'name' => trim((string) $this->request->getPost('donor_name')),
            'email' => trim((string) $this->request->getPost('donor_email')), 'anonymous' => $this->request->getPost('anonymous') === '1',
            'user_id' => session()->get('user_id'), 'ip' => $this->request->getIPAddress(),
        ]);

        return $this->response->setStatusCode($r['ok'] ? 200 : 502)->setJSON($r + ['ok' => $r['ok']]);
    }

    /** GET /donate/status/{reference}: polled by the donate page. Status changes only through the callback or a server-to-server query. */
    public function status(string $reference): ResponseInterface
    {
        if (! preg_match('/^DON[0-9A-F]{9}$/', $reference)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! service('throttler')->check('dst_' . md5($this->request->getIPAddress()), 80, MINUTE)) {
            return $this->json(false, 'Slow down a little.', 429);
        }
        $db = Database::connect();
        $d  = $db->query('SELECT id, status, amount, CASE WHEN ' . \App\Libraries\Dialect::olderThan('created_at', 15) . ' THEN 1 ELSE 0 END AS waited FROM donations WHERE reference = ?', [$reference])->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        // After a short wait, ask Safaricom directly (at most every 8 seconds) in case the callback is delayed.
        if ($d['status'] === 'pending' && (int) $d['waited'] === 1 && cache()->get('rec_' . $d['id']) === null) {
            cache()->save('rec_' . $d['id'], 1, 8);
            $d['status'] = (new DonationService())->reconcile($d['id']);
        }
        $receipt = $d['status'] === 'paid' ? $db->query("SELECT provider_receipt FROM donation_transactions WHERE donation_id = ? AND provider_receipt IS NOT NULL LIMIT 1", [$d['id']])->getRow('provider_receipt') : null;

        return $this->response->setJSON(['ok' => true, 'status' => $d['status'], 'amount' => (int) $d['amount'], 'receipt' => $receipt]);
    }

    /** POST /donations/callback/{secret}: Safaricom result. Always answers 200 so it does not retry. */
    public function callback(string $secret): ResponseInterface
    {
        $expected = (string) env('mpesa.callbackSecret', '');
        if (strlen($expected) < 24 || ! hash_equals($expected, $secret)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $allowed = array_filter(array_map('trim', explode(',', (string) env('mpesa.allowedIps', ''))));
        if ($allowed && ! in_array($this->request->getIPAddress(), $allowed, true)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }
        $payload = $this->request->getJSON(true);
        if (is_array($payload)) {
            try {
                (new DonationService())->handleCallback($payload);
            } catch (\Throwable $e) {
                log_message('error', 'Donation callback error: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    private function json(bool $ok, string $msg, int $code = 200, array $errors = []): ResponseInterface
    {
        return $this->response->setStatusCode($ok ? 200 : $code)->setJSON(['ok' => $ok, 'message' => $msg, 'errors' => $errors]);
    }
}
