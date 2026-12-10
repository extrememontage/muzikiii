<?php

namespace App\Controllers\Admin;

use Config\Database;

/**
 * Every song that someone uploaded, with who sent it, its files and its review state.
 * Review, edit, publish and delete reuse the existing Submissions and Music endpoints.
 */
class Uploads extends AdminBase
{
    private const STATUSES = ['draft', 'pending', 'published', 'rejected', 'unpublished'];

    public function index(): string
    {
        $q  = trim((string) $this->request->getGet('q'));
        $st = in_array($this->request->getGet('status'), self::STATUSES, true) ? $this->request->getGet('status') : '';
        $by = $this->request->getGet('by') === 'staff' ? 'staff' : ($this->request->getGet('by') === 'contributors' ? 'contributors' : '');
        $db = Database::connect();

        $b = $db->table('music m')->select("m.id, m.title, m.status, m.updated_at, m.created_at, u.id AS uid, u.name AS uploader, u.email AS uploader_email, c.name AS composer,
              (SELECT count(*) FROM music_documents d WHERE d.music_id = m.id AND d.deleted_at IS NULL) AS files,
              (SELECT COALESCE(sum(d.file_size), 0) FROM music_documents d WHERE d.music_id = m.id AND d.deleted_at IS NULL) AS bytes,
              (SELECT s.id FROM upload_submissions s WHERE s.music_id = m.id AND s.status = 'pending' ORDER BY s.created_at DESC LIMIT 1) AS pending_sub", false)
            ->join('users u', 'u.id = m.uploaded_by', 'left')->join('composers c', 'c.id = m.composer_id', 'left')->where('m.deleted_at', null);
        if ($q !== '') {
            $b->groupStart()->like('m.title', $q, 'both', null, true)->orLike('u.name', $q, 'both', null, true)->orLike('u.email', $q, 'both', null, true)->orLike('c.name', $q, 'both', null, true)->groupEnd();
        }
        if ($st !== '') { $b->where('m.status', $st); }
        // "Contributors" = songs sent in through the upload form (they have a submission); "staff" = created in the admin panel.
        if ($by === 'contributors') { $b->where('EXISTS (SELECT 1 FROM upload_submissions x WHERE x.music_id = m.id)', null, false); }
        if ($by === 'staff') { $b->where('NOT EXISTS (SELECT 1 FROM upload_submissions x WHERE x.music_id = m.id)', null, false); }

        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('m.updated_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();

        $counts = array_column($db->query('SELECT status, count(*) AS n FROM music WHERE deleted_at IS NULL GROUP BY status')->getResultArray(), 'n', 'status');
        $files  = $db->query('SELECT count(*) AS n, COALESCE(sum(file_size), 0) AS b FROM music_documents WHERE deleted_at IS NULL')->getRowArray();

        return view('admin/uploads/index', ['title' => 'Uploads', 'rows' => $rows, 'q' => $q, 'st' => $st, 'by' => $by, 'statuses' => self::STATUSES, 'counts' => $counts,
            'fileCount' => (int) $files['n'], 'bytes' => (int) $files['b'], 'pager' => $this->pager($total), 'total' => $total]);
    }
}
