<?php

namespace App\Controllers\Admin;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/** Overview of every stored document. Replace and delete reuse the Music controller endpoints. */
class Documents extends AdminBase
{
    private const TYPES = ['lyrics_pdf', 'sheet_music', 'chord_sheet', 'notes', 'arrangement', 'choir_practice', 'other'];

    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $type = in_array($this->request->getGet('type'), self::TYPES, true) ? $this->request->getGet('type') : '';
        $vis  = in_array($this->request->getGet('visibility'), ['public', 'members', 'private'], true) ? $this->request->getGet('visibility') : '';
        $b = Database::connect()->table('music_documents d')->select('d.id, d.document_title, d.original_filename, d.file_extension, d.file_size, d.document_type, d.visibility, d.download_count, d.created_at, m.title AS song, u.name AS uploader,
              (SELECT count(*) FROM music_documents x WHERE x.checksum = d.checksum AND x.deleted_at IS NULL) AS copies', false)
            ->join('music m', 'm.id = d.music_id')->join('users u', 'u.id = d.uploaded_by', 'left')->where('d.deleted_at', null)->where('m.deleted_at', null);
        if ($q !== '') { $b->groupStart()->like('d.document_title', $q, 'both', null, true)->orLike('m.title', $q, 'both', null, true)->orLike('d.original_filename', $q, 'both', null, true)->groupEnd(); }
        if ($type) { $b->where('d.document_type', $type); }
        if ($vis) { $b->where('d.visibility', $vis); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('d.created_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        $bytes = (int) Database::connect()->query('SELECT COALESCE(sum(file_size), 0) AS n FROM music_documents WHERE deleted_at IS NULL')->getRow('n');

        return view('admin/documents/index', ['title' => 'Manage Documents', 'rows' => $rows, 'q' => $q, 'type' => $type, 'vis' => $vis, 'types' => self::TYPES, 'pager' => $this->pager($total), 'total' => $total, 'bytes' => $bytes]);
    }

    public function visibility(string $id): ResponseInterface
    {
        $v = $this->request->getPost('visibility');
        if (! in_array($v, ['public', 'members', 'private'], true)) {
            return $this->done(false, 'Invalid visibility.', null, [], 422);
        }
        $db = Database::connect();
        if (! $db->table('music_documents')->where(['id' => $id, 'deleted_at' => null])->countAllResults()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db->query('UPDATE music_documents SET visibility = ? WHERE id = ?', [$v, $id]);
        $this->log('admin.document.visibility', 'document', $id, ['visibility' => $v]);

        return $this->done(true, 'Visibility updated.');
    }
}
