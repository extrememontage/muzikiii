<?php

namespace App\Controllers\Admin;

use Config\Database;

class Logs extends AdminBase
{
    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $b = Database::connect()->table('activity_logs a')->select('a.id, a.action, a.entity_type, a.ip_address, a.metadata, a.created_at, u.name AS user_name')->join('users u', 'u.id = a.user_id', 'left');
        if ($q !== '') { $b->groupStart()->like('a.action', $q, 'both', null, true)->orLike('u.name', $q, 'both', null, true)->orLike('a.ip_address', $q)->groupEnd(); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('a.id', 'DESC')->limit(25, ($this->page() - 1) * 25)->get()->getResultArray();
        $pager = $total > 25 ? service('pager')->makeLinks($this->page(), 25, $total, 'bootstrap') : '';

        return view('admin/logs/index', ['title' => 'Activity Logs', 'rows' => $rows, 'q' => $q, 'pager' => $pager]);
    }
}
