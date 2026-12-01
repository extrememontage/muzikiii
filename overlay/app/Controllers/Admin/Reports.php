<?php

namespace App\Controllers\Admin;

use Config\Database;

class Reports extends AdminBase
{
    public function index(): string
    {
        $ok = static fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        $to   = $ok($this->request->getGet('to')) ? $this->request->getGet('to') : date('Y-m-d');
        $from = $ok($this->request->getGet('from')) ? $this->request->getGet('from') : date('Y-m-d', strtotime($to . ' -29 days'));
        if ($from > $to) { [$from, $to] = [$to, $from]; }
        if (strtotime($to) - strtotime($from) > 92 * 86400) { $from = date('Y-m-d', strtotime($to . ' -92 days')); }
        $db = Database::connect();
        $p  = [$from, $to];
        $win = 'dl.created_at >= ?::date AND dl.created_at < (?::date + 1)';

        $totals = $db->query("SELECT
            (SELECT count(*) FROM downloads dl WHERE $win) AS downloads,
            (SELECT count(DISTINCT dl.music_id) FROM downloads dl WHERE $win) AS songs_downloaded,
            (SELECT count(*) FROM users WHERE created_at >= ?::date AND created_at < (?::date + 1) AND deleted_at IS NULL) AS new_users,
            (SELECT count(*) FROM upload_submissions WHERE created_at >= ?::date AND created_at < (?::date + 1)) AS submissions,
            (SELECT count(*) FROM music WHERE published_at >= ?::date AND published_at < (?::date + 1) AND deleted_at IS NULL) AS published,
            (SELECT COALESCE(sum(amount), 0) FROM donations WHERE status = 'paid' AND paid_at >= ?::date AND paid_at < (?::date + 1)) AS donations", [...$p, ...$p, ...$p, ...$p, ...$p, ...$p])->getRowArray();

        return view('admin/reports/index', [
            'title' => 'Reports', 'from' => $from, 'to' => $to, 'totals' => $totals,
            'daily' => $db->query("SELECT g::date AS day, count(dl.id) AS n FROM generate_series(?::date, ?::date, interval '1 day') g LEFT JOIN downloads dl ON dl.created_at::date = g::date GROUP BY g ORDER BY g", $p)->getResultArray(),
            'top' => $db->query("SELECT m.title, count(*) AS n FROM downloads dl JOIN music m ON m.id = dl.music_id WHERE $win GROUP BY m.id ORDER BY n DESC LIMIT 10", $p)->getResultArray(),
            'byCat' => $db->query("SELECT c.name, count(DISTINCT dl.id) AS n FROM downloads dl JOIN music_categories mc ON mc.music_id = dl.music_id JOIN categories c ON c.id = mc.category_id WHERE $win GROUP BY c.id ORDER BY n DESC", $p)->getResultArray(),
            'byType' => $db->query("SELECT COALESCE(d.document_type, 'lyrics_pdf_or_zip') AS type, count(*) AS n FROM downloads dl LEFT JOIN music_documents d ON d.id = dl.document_id WHERE $win GROUP BY 1 ORDER BY n DESC", $p)->getResultArray(),
            'status' => $db->query("SELECT status, count(*) AS n FROM music WHERE deleted_at IS NULL GROUP BY status ORDER BY n DESC")->getResultArray(),
        ]);
    }
}
