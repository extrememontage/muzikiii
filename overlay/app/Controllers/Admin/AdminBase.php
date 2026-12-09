<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

abstract class AdminBase extends BaseController
{
    protected const PER_PAGE = 15;
    protected const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    protected function page(): int { return max(1, (int) $this->request->getGet('page')); }

    protected function pager(int $total): string
    {
        return $total > self::PER_PAGE ? service('pager')->makeLinks($this->page(), self::PER_PAGE, $total, 'bootstrap') : '';
    }

    protected function isSuper(): bool { return in_array('super_admin', (array) session()->get('roles'), true); }

    protected function done(bool $ok, string $msg, ?string $redirect = null, array $errors = [], int $code = 400): ResponseInterface
    {
        helper('notify');
        if ($redirect) {
            notify($ok ? 'success' : 'warning', $msg);
        }
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($ok ? 200 : $code)->setJSON(['ok' => $ok, 'message' => $msg, 'redirect' => $redirect, 'errors' => $errors]);
        }
        if (! $redirect) {
            notify($ok ? 'success' : 'failure', $msg);
        }

        return $ok || $redirect ? redirect()->to($redirect ?? '/admin') : redirect()->back()->withInput();
    }

    protected function log(string $action, ?string $type = null, ?string $entityId = null, array $meta = []): void
    {
        Database::connect()->table('activity_logs')->insert(['user_id' => session()->get('user_id'), 'action' => $action, 'entity_type' => $type,
            'entity_id' => $entityId, 'ip_address' => $this->request->getIPAddress(), 'metadata' => json_encode($meta)]);
    }

    /** Downloads per day between two dates (inclusive), with zero-filled gaps. Works on every database. */
    protected function daily($db, string $from, string $to): array
    {
        $rows = $db->query('SELECT CAST(created_at AS DATE) AS day, COUNT(*) AS n FROM downloads WHERE created_at >= ? AND created_at < ? GROUP BY CAST(created_at AS DATE)',
            [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'])->getResultArray();
        $map  = array_column($rows, 'n', 'day');
        $out  = [];
        for ($i = 0, $d = $from; $d <= $to && $i < 400; $i++, $d = date('Y-m-d', strtotime($from . ' +' . $i . ' days'))) {
            $out[] = ['day' => $d, 'n' => (int) ($map[$d] ?? 0)];
        }

        return $out;
    }
}
