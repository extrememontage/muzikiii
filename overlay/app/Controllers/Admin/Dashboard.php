<?php

namespace App\Controllers\Admin;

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

        return view('admin/dashboard', [
            'title' => 'Dashboard', 'stats' => $stats,
            'daily' => $db->query("SELECT g::date AS day, count(dl.id) AS n FROM generate_series(current_date - 13, current_date, interval '1 day') g
                                   LEFT JOIN downloads dl ON dl.created_at::date = g::date GROUP BY g ORDER BY g")->getResultArray(),
            'top' => $db->query("SELECT title, slug, download_count FROM music WHERE status = 'published' AND deleted_at IS NULL ORDER BY download_count DESC LIMIT 5")->getResultArray(),
            'pending' => $db->query("SELECT s.id, m.title, u.name, s.created_at FROM upload_submissions s JOIN music m ON m.id = s.music_id JOIN users u ON u.id = s.submitted_by
                                     WHERE s.status = 'pending' ORDER BY s.created_at LIMIT 5")->getResultArray(),
            'activity' => $db->query('SELECT a.action, a.created_at, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8')->getResultArray(),
        ]);
    }
}
