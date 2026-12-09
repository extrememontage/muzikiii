<?php

namespace App\Controllers\Admin;

use App\Libraries\Dialect;
use App\Libraries\Payments\DonationService;
use App\Libraries\Payments\MpesaProvider;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Donations extends AdminBase
{
    private const STATUSES = ['pending', 'paid', 'failed', 'cancelled'];
    private const MANUAL   = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'mpesa_manual' => 'M-Pesa (paybill/till)', 'other' => 'Other'];

    public function index(): string
    {
        $db = Database::connect();
        [$from, $to, $st, $q] = $this->filters();
        $b = $this->base($from, $to, $st, $q)->select("d.id, d.reference, d.donor_name, d.donor_email, d.is_anonymous, d.amount, d.payment_method, d.status, d.created_at, d.paid_at,
            (SELECT t.provider_receipt FROM donation_transactions t WHERE t.donation_id = d.id AND t.provider_receipt IS NOT NULL LIMIT 1) AS receipt", false);
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('d.created_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        $sum   = $db->query('SELECT status, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total FROM donations WHERE created_at >= ? AND created_at < ? GROUP BY status', [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'])->getResultArray();
        $by    = $db->query("SELECT payment_method, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total FROM donations WHERE status = 'paid' AND created_at >= ? AND created_at < ? GROUP BY payment_method ORDER BY total DESC", [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'])->getResultArray();

        return view('admin/donations/index', ['title' => 'Donations', 'rows' => $rows, 'from' => $from, 'to' => $to, 'st' => $st, 'q' => $q, 'statuses' => self::STATUSES,
            'sum' => array_column($sum, null, 'status'), 'by' => $by, 'pager' => $this->pager($total), 'total' => $total, 'mpesaOk' => (new MpesaProvider())->configured()]);
    }

    public function create(): string { return view('admin/donations/form', ['title' => 'Record a donation', 'methods' => self::MANUAL]); }

    public function store(): ResponseInterface
    {
        if (! $this->validate(['amount' => 'required|numeric|greater_than_equal_to[1]|less_than_equal_to[100000000]', 'method' => 'required|in_list[' . implode(',', array_keys(self::MANUAL)) . ']',
            'donor_name' => 'permit_empty|max_length[120]', 'donor_email' => 'permit_empty|valid_email|max_length[190]', 'paid_on' => 'required|valid_date[Y-m-d]', 'note' => 'permit_empty|max_length[500]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        helper('uuid');
        $db  = Database::connect();
        $id  = uuid_v4();
        $ref = (new DonationService())->newReference('MAN');
        $anon = $this->request->getPost('anonymous') === '1';
        $db->query('INSERT INTO donations (id, reference, user_id, donor_name, donor_email, is_anonymous, amount, currency, payment_method, status, paid_at, metadata) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $ref, null, $anon ? null : (trim((string) $this->request->getPost('donor_name')) ?: null), trim((string) $this->request->getPost('donor_email')) ?: null, $anon,
                round((float) $this->request->getPost('amount'), 2), 'KES', $this->request->getPost('method'), 'paid', $this->request->getPost('paid_on') . ' 12:00:00',
                json_encode(['recorded_by' => session()->get('user_id'), 'note' => trim((string) $this->request->getPost('note')), 'kind' => 'manual'])]);
        $this->log('admin.donation.recorded', 'donation', $id, ['reference' => $ref]);

        return $this->done(true, 'Donation recorded (' . $ref . ').', '/admin/donations');
    }

    public function show(string $id): string
    {
        $db = Database::connect();
        $d  = $db->table('donations')->where('id', $id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        return view('admin/donations/show', ['title' => 'Donation ' . $d['reference'], 'd' => $d,
            'tx' => $db->table('donation_transactions')->where('donation_id', $id)->orderBy('created_at')->get()->getResultArray()]);
    }

    /** Ask M-Pesa for the final state of a pending donation. */
    public function verify(string $id): ResponseInterface
    {
        $d = Database::connect()->table('donations')->select('id, status')->where('id', $id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        if ($d['status'] !== 'pending') {
            return $this->done(true, 'Already ' . $d['status'] . '.');
        }
        $status = (new DonationService())->reconcile($id);
        $this->log('admin.donation.verified', 'donation', $id, ['result' => $status]);

        return $this->done(true, $status === 'pending' ? 'Still pending at M-Pesa. Try again in a minute.' : 'Updated: ' . $status . '.');
    }

    public function cancel(string $id): ResponseInterface
    {
        $db = Database::connect();
        $db->query("UPDATE donations SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$id]);
        if ($db->affectedRows() > 0) {
            $db->query("UPDATE donation_transactions SET status = 'cancelled' WHERE donation_id = ? AND status = 'initiated'", [$id]);
            $this->log('admin.donation.cancelled', 'donation', $id);
        }

        return $this->done(true, 'Donation cancelled.');
    }

    public function export()
    {
        [$from, $to, $st, $q] = $this->filters();
        $rows = $this->base($from, $to, $st, $q)->select('d.reference, d.created_at, d.paid_at, d.status, d.payment_method, d.amount, d.currency, d.donor_name, d.donor_email, d.is_anonymous')
            ->orderBy('d.created_at', 'DESC')->limit(50000)->get()->getResultArray();
        $safe = static fn($v) => ($v = (string) $v) !== '' && strpbrk($v[0], "=+-@\t\r") ? "'" . $v : $v;
        $fh = fopen('php://temp', 'w+');
        fputcsv($fh, ['Reference', 'Created', 'Paid', 'Status', 'Method', 'Amount', 'Currency', 'Donor', 'Email', 'Anonymous']);
        foreach ($rows as $r) {
            fputcsv($fh, array_map($safe, [$r['reference'], $r['created_at'], $r['paid_at'], $r['status'], $r['payment_method'], $r['amount'], $r['currency'], $r['is_anonymous'] ? 'Anonymous' : $r['donor_name'], $r['donor_email'], pg_bool($r['is_anonymous']) ? 'yes' : 'no']));
        }
        rewind($fh);
        $this->log('admin.donations.export', 'donation', null, ['rows' => count($rows)]);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')->setHeader('Content-Disposition', "attachment; filename=\"donations-$from-to-$to.csv\"")->setBody(stream_get_contents($fh));
    }

    private function filters(): array
    {
        $ok = static fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        $to   = $ok($this->request->getGet('to')) ? $this->request->getGet('to') : date('Y-m-d');
        $from = $ok($this->request->getGet('from')) ? $this->request->getGet('from') : date('Y-m-d', strtotime($to . ' -89 days'));
        if ($from > $to) { [$from, $to] = [$to, $from]; }
        $st = in_array($this->request->getGet('status'), self::STATUSES, true) ? $this->request->getGet('status') : '';

        return [$from, $to, $st, trim((string) $this->request->getGet('q'))];
    }

    private function base(string $from, string $to, string $st, string $q)
    {
        $b = Database::connect()->table('donations d')->where('d.created_at >=', $from . ' 00:00:00')->where('d.created_at <', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00');
        if ($st !== '') { $b->where('d.status', $st); }
        if ($q !== '') { $b->groupStart()->like('d.reference', $q, 'both', null, true)->orLike('d.donor_name', $q, 'both', null, true)->orLike('d.donor_email', $q, 'both', null, true)->groupEnd(); }

        return $b;
    }
}
