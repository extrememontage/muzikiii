<?php

namespace App\Controllers\Admin;

use App\Libraries\Presence;
use Config\Database;

class Dashboard extends AdminBase
{
    public function index(): string
    {
        $db    = Database::connect();
        $stats = $db->query("SELECT
            (SELECT count(*) FROM music WHERE deleted_at IS NULL) AS music_total,
            (SELECT count(*) FROM music WHERE status = 'published' AND deleted_at IS NULL) AS music_published,
            (SELECT count(*) FROM lyrics WHERE deleted_at IS NULL) AS lyrics_total,
            (SELECT count(*) FROM music_documents WHERE deleted_at IS NULL) AS docs_total,
            (SELECT count(*) FROM downloads) AS downloads_total,
            (SELECT count(*) FROM users WHERE deleted_at IS NULL) AS users_total,
            (SELECT count(*) FROM upload_submissions WHERE status = 'pending') AS pending_total,
            (SELECT COALESCE(sum(amount), 0) FROM donations WHERE status = 'paid') AS donations_total")->getRowArray();

        $stats['online_now'] = Presence::count();

        return view('admin/dashboard', [
            'title' => 'Dashboard', 'stats' => $stats,
            'daily' => $this->daily($db, date('Y-m-d', strtotime('-13 days')), date('Y-m-d')),
            'top' => $db->query("SELECT title, slug, download_count FROM music WHERE status = 'published' AND deleted_at IS NULL ORDER BY download_count DESC LIMIT 5")->getResultArray(),
            'pending' => $db->query("SELECT s.id, m.title, u.name, s.created_at FROM upload_submissions s JOIN music m ON m.id = s.music_id JOIN users u ON u.id = s.submitted_by
                                     WHERE s.status = 'pending' ORDER BY s.created_at LIMIT 5")->getResultArray(),
            'activity' => $db->query('SELECT a.action, a.created_at, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8')->getResultArray(),
        ]);
    }
}
