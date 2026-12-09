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
        $a  = $from . ' 00:00:00';                                   // inclusive start
        $z  = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'; // exclusive end
        $p  = [$a, $z];
        $win = 'dl.created_at >= ? AND dl.created_at < ?';

        $totals = $db->query("SELECT
            (SELECT count(*) FROM downloads dl WHERE $win) AS downloads,
            (SELECT count(DISTINCT dl.music_id) FROM downloads dl WHERE $win) AS songs_downloaded,
            (SELECT count(*) FROM users WHERE created_at >= ? AND created_at < ? AND deleted_at IS NULL) AS new_users,
            (SELECT count(*) FROM upload_submissions WHERE created_at >= ? AND created_at < ?) AS submissions,
            (SELECT count(*) FROM music WHERE published_at >= ? AND published_at < ? AND deleted_at IS NULL) AS published,
            (SELECT COALESCE(sum(amount), 0) FROM donations WHERE status = 'paid' AND paid_at >= ? AND paid_at < ?) AS donations", [...$p, ...$p, ...$p, ...$p, ...$p, ...$p])->getRowArray();

        return view('admin/reports/index', [
            'title' => 'Reports', 'from' => $from, 'to' => $to, 'totals' => $totals,
            'daily' => $this->daily($db, $from, $to),
            'top' => $db->query("SELECT m.title, count(*) AS n FROM downloads dl JOIN music m ON m.id = dl.music_id WHERE $win GROUP BY m.id, m.title ORDER BY n DESC LIMIT 10", $p)->getResultArray(),
            'byCat' => $db->query("SELECT c.name, count(DISTINCT dl.id) AS n FROM downloads dl JOIN music_categories mc ON mc.music_id = dl.music_id JOIN categories c ON c.id = mc.category_id WHERE $win GROUP BY c.id, c.name ORDER BY n DESC", $p)->getResultArray(),
            'byType' => $db->query("SELECT COALESCE(d.document_type, 'lyrics_pdf_or_zip') AS doc_type, count(*) AS n FROM downloads dl LEFT JOIN music_documents d ON d.id = dl.document_id WHERE $win GROUP BY COALESCE(d.document_type, 'lyrics_pdf_or_zip') ORDER BY n DESC", $p)->getResultArray(),
            'status' => $db->query('SELECT status, count(*) AS n FROM music WHERE deleted_at IS NULL GROUP BY status ORDER BY n DESC')->getResultArray(),
        ]);
    }
}
