<?php

namespace App\Controllers;

use App\Libraries\Dialect;
use App\Libraries\DocumentStorage;
use App\Models\MusicModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;
use Throwable;

/** Authenticated music and document uploads: drafts, submission for approval, my uploads. */
class Upload extends BaseController
{
    public const LANGUAGES = ['English', 'Swahili', 'Kikuyu', 'Luo', 'Kalenjin', 'Luhya', 'Kamba', 'Other'];
    private const EDITABLE = ['draft', 'rejected'];
    private const MAX_DOCS = 10;
    private const MAX_EXTRA = 5;
    private const UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}';

    public function create()
    {
        return $this->gate() ?? view('upload/form', $this->formData(null));
    }

    public function edit(string $id)
    {
        return $this->gate() ?? view('upload/form', $this->formData($this->owned($id, true)));
    }

    public function store(): ResponseInterface  { return $this->gate() ?? $this->save(null); }
    public function update(string $id): ResponseInterface { return $this->gate() ?? $this->save($this->owned($id, true)); }

    public function mine()
    {
        $uid  = session()->get('user_id');
        $rows = Database::connect()->query(
            "SELECT m.id, m.slug, m.title, m.status, m.updated_at,
                    (SELECT review_notes FROM upload_submissions s WHERE s.music_id = m.id ORDER BY s.created_at DESC LIMIT 1) AS review_notes,
                    (SELECT count(*) FROM music_documents d WHERE d.music_id = m.id AND d.deleted_at IS NULL) AS docs
               FROM music m WHERE m.uploaded_by = ? AND m.deleted_at IS NULL ORDER BY m.updated_at DESC", [$uid])->getResultArray();

        return view('upload/mine', ['title' => 'My Uploads', 'rows' => $rows]);
    }

    /** POST /upload/{id}/submit: send a draft (or rejected song) for approval. */
    public function submit(string $id): ResponseInterface
    {
        if ($r = $this->gate()) {
            return $r;
        }
        $m = $this->owned($id, true);
        if ($this->request->getPost('authorized') !== '1') {
            return $this->done(false, 'Please confirm you are authorised to share this material.', null, [], 422);
        }
        if ($problem = $this->incomplete($m['id'])) {
            return $this->done(false, $problem, null, [], 422);
        }
        $this->finalize($m['id']);

        return $this->done(true, 'Submitted for approval. We will review it soon.', '/my-uploads');
    }

    public function delete(string $id): ResponseInterface
    {
        $m = $this->owned($id, true);
        (new MusicModel())->delete($m['id']);
        $this->log('upload.deleted', $m['id']);

        return $this->done(true, 'Upload deleted.', null);
    }

    public function deleteDocument(string $docId): ResponseInterface
    {
        if (! preg_match('/^' . self::UUID . '$/i', $docId)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db  = Database::connect();
        $doc = $db->query('SELECT d.id, d.music_id FROM music_documents d WHERE d.id = ? AND d.deleted_at IS NULL', [$docId])->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $this->owned($doc['music_id'], true);
        $db->query('UPDATE music_documents SET deleted_at = now() WHERE id = ?', [$docId]);
        $this->log('document.deleted', $doc['music_id'], ['document' => $docId]);

        return $this->done(true, 'Document removed.');
    }

    // ---- core save ---------------------------------------------------------------

    private function save(?array $existing): ResponseInterface
    {
        $uid = session()->get('user_id');
        if (! service('throttler')->check('upl_' . $uid, 12, HOUR)) {
            return $this->done(false, 'You have reached the upload limit for this hour. Please try again later.', null, [], 429);
        }
        $submit = $this->request->getPost('action') === 'submit';
        $db     = Database::connect();

        $rules = [
            'title' => 'required|min_length[2]|max_length[200]', 'composer' => 'permit_empty|max_length[150]', 'artist' => 'permit_empty|max_length[150]',
            'category_id' => 'permit_empty|regex_match[/^' . self::UUID . '$/i]', 'genre_id' => 'permit_empty|regex_match[/^' . self::UUID . '$/i]',
            'language' => 'required|in_list[' . implode(',', self::LANGUAGES) . ']', 'visibility' => 'permit_empty|in_list[public,members]',
            'description' => 'permit_empty|max_length[2000]', 'lyrics' => 'permit_empty|max_length[20000]',
        ];
        if ($submit) {
            $rules['composer'] = 'required|max_length[150]';
            $rules['category_id'] = 'required|regex_match[/^' . self::UUID . '$/i]';
            $rules['authorized'] = 'required';
        }
        $errors = $this->validate($rules, ['authorized' => ['required' => 'Please confirm you are authorised to share this material.']]) ? [] : $this->validator->getErrors();

        $lyrics = trim((string) $this->request->getPost('lyrics'));
        $catId  = $this->request->getPost('category_id') ?: null;
        if ($catId && ! $db->table('categories')->where(['id' => $catId, 'is_active' => true, 'deleted_at' => null])->countAllResults()) {
            $errors['category_id'] = 'Choose a valid category.';
        }
        $genreId = $this->request->getPost('genre_id') ?: null;
        if ($genreId && ! $db->table('genres')->where(['id' => $genreId, 'is_active' => true, 'deleted_at' => null])->countAllResults()) {
            $genreId = null;
        }

        // Validate every file before anything is written.
        $store = new DocumentStorage();
        $files = [];
        $plan  = [['cover', 'cover', 'cover'], ['lyrics_file', 'lyrics_pdf', 'doc'], ['sheet_file', 'sheet_music', 'doc'], ['chord_file', 'chord_sheet', 'doc']];
        foreach ($plan as [$field, $type, $kind]) {
            if ($f = $this->uploaded($this->request->getFile($field))) {
                $files[] = [$field, $type, $kind, $f];
            }
        }
        $extras = array_values(array_filter(array_map(fn($f) => $this->uploaded($f), (array) $this->request->getFileMultiple('extra_files'))));
        if (count($extras) > self::MAX_EXTRA) {
            $errors['extra_files'] = 'You can add up to ' . self::MAX_EXTRA . ' additional documents at a time.';
        }
        foreach ($extras as $f) { $files[] = ['extra_files', 'other', 'doc', $f]; }

        $existingDocs = $existing ? (int) $db->table('music_documents')->where(['music_id' => $existing['id'], 'deleted_at' => null])->countAllResults() : 0;
        if ($existingDocs + count(array_filter($files, static fn($x) => $x[2] === 'doc')) > self::MAX_DOCS) {
            $errors['extra_files'] = 'A song can have at most ' . self::MAX_DOCS . ' documents.';
        }
        foreach ($files as [$field, , $kind, $f]) {
            if ($f->getError() !== UPLOAD_ERR_OK) { $errors[$field] = $f->getErrorString(); continue; }
            try {
                [, , $size] = $store->inspect($f->getTempName(), $f->getClientName(), $kind === 'cover' ? ['jpg', 'jpeg', 'png'] : null);
                if ($kind === 'cover' && $size > 5242880) { throw new RuntimeException('Cover image must be 5 MB or smaller.'); }
            } catch (RuntimeException $e) {
                $errors[$field] = $f->getClientName() . ': ' . $e->getMessage();
            }
        }
        $hasLyricsFile = (bool) array_filter($files, static fn($x) => $x[0] === 'lyrics_file') || ($existing && $db->table('music_documents')->where(['music_id' => $existing['id'], 'document_type' => 'lyrics_pdf', 'deleted_at' => null])->countAllResults());
        if ($submit && mb_strlen($lyrics) < 20 && ! $hasLyricsFile) {
            $errors['lyrics'] = 'Add the lyrics text (at least 20 characters) or upload a lyrics document.';
        }
        if ($errors) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $errors, 422);
        }

        $music = new MusicModel();
        $db->transBegin();
        try {
            $data = ['title' => trim($this->request->getPost('title')), 'description' => trim((string) $this->request->getPost('description')) ?: null,
                'language' => $this->request->getPost('language'), 'genre_id' => $genreId,
                'composer_id' => $this->named('composers', (string) $this->request->getPost('composer')), 'artist_id' => $this->named('artists', (string) $this->request->getPost('artist'))];
            if ($existing) {
                $id = $existing['id'];
                $music->update($id, $data + ['status' => 'draft']);
            } else {
                helper('uuid');
                $id = uuid_v4();
                $music->insert($data + ['id' => $id, 'slug' => $this->uniqueSlug($data['title']), 'status' => 'draft', 'uploaded_by' => session()->get('user_id')]);
            }
            $db->query('DELETE FROM music_categories WHERE music_id = ?', [$id]);
            if ($catId) { $db->query('INSERT INTO music_categories (music_id, category_id) VALUES (?, ?)', [$id, $catId]); }

            $db->query('DELETE FROM lyrics WHERE music_id = ? AND language <> ?', [$id, $data['language']]);
            if ($lyrics !== '') {
                helper('uuid');
                $db->query(Dialect::upsert('lyrics', ['id', 'music_id', 'language', 'content'], ['music_id', 'language'], ['content', 'deleted_at' => 'NULL']), [uuid_v4(), $id, $data['language'], $lyrics]);
            } else {
                $db->query('DELETE FROM lyrics WHERE music_id = ?', [$id]);
            }
            $vis = $this->request->getPost('visibility') === 'members' ? 'members' : 'public';
            foreach ($files as [$field, $type, $kind, $f]) {
                if ($kind === 'cover') {
                    $store->saveImage($id, $f->getTempName(), $f->getClientName(), session()->get('user_id'));
                } else {
                    $store->saveDocument(['music_id' => $id, 'document_title' => $this->titleFrom($f->getClientName(), $type), 'document_type' => $type, 'visibility' => $vis,
                        'uploaded_by' => session()->get('user_id')], $f->getTempName(), $f->getClientName());
                }
            }
            if ($submit) { $this->finalize($id); }
            $this->log($existing ? 'upload.updated' : 'upload.created', $id, ['submitted' => $submit]);
            $db->transCommit();
        } catch (Throwable $e) {
            while ($db->transRollback()) { /* unwind nested transactions */ }
            log_message('error', 'Upload failed: ' . $e->getMessage());

            return $this->done(false, $e instanceof RuntimeException ? $e->getMessage() : 'Something went wrong while saving. Please try again.', null, [], 500);
        }

        return $this->done(true, $submit ? 'Submitted for approval. We will review it soon.' : 'Draft saved.', '/my-uploads');
    }

    // ---- helpers -----------------------------------------------------------------

    /** Blocks guests with unverified email addresses. */
    private function gate(): ?ResponseInterface
    {
        // Super Admin is never blocked by the email-verification rule.
        if (! session()->get('verified') && ! in_array('super_admin', (array) session()->get('roles'), true)) {
            return $this->done(false, 'Please verify your email address before uploading. Use "Resend email" in the banner if needed.', '/', [], 403);
        }

        return null;
    }

    private function owned(string $id, bool $mustBeEditable): array
    {
        $row = Database::connect()->table('music')->where(['id' => $id, 'uploaded_by' => session()->get('user_id'), 'deleted_at' => null])->get()->getRowArray();
        if (! $row || ($mustBeEditable && ! in_array($row['status'], self::EDITABLE, true))) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $row;
    }

    private function uploaded(?UploadedFile $f): ?UploadedFile
    {
        return $f && $f->getError() !== UPLOAD_ERR_NO_FILE ? $f : null;
    }

    private function titleFrom(string $name, string $type): string
    {
        $labels = ['lyrics_pdf' => 'Lyrics', 'sheet_music' => 'Sheet music', 'chord_sheet' => 'Chord sheet'];

        return $labels[$type] ?? mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 190);
    }

    private function named(string $table, string $name): ?string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '' || ! in_array($table, ['composers', 'artists'], true)) {
            return null;
        }
        helper('uuid');
        $slug = url_title($name, '-', true) ?: 'item-' . substr(md5($name), 0, 6);

        $db = Database::connect();
        $db->query(Dialect::upsert($table, ['id', 'name', 'slug'], ['slug'], ['slug']), [uuid_v4(), $name, $slug]);

        return $db->query("SELECT id FROM $table WHERE slug = ?", [$slug])->getRow('id');
    }

    private function uniqueSlug(string $title): string
    {
        $base = url_title($title, '-', true) ?: 'song';
        $slug = $base;
        $db   = Database::connect();
        while ($db->table('music')->where('slug', $slug)->countAllResults()) {
            $slug = $base . '-' . bin2hex(random_bytes(2));
        }

        return $slug;
    }

    /** Returns a message if the song is not ready to submit. */
    private function incomplete(string $id): ?string
    {
        $db = Database::connect();
        $m  = $db->table('music')->select('composer_id')->where('id', $id)->get()->getRowArray();
        if (! $m['composer_id']) { return 'Add a composer before submitting.'; }
        if (! $db->table('music_categories')->where('music_id', $id)->countAllResults()) { return 'Choose a category before submitting.'; }
        $hasLyrics = $db->table('lyrics')->where(['music_id' => $id, 'deleted_at' => null])->countAllResults()
            || $db->table('music_documents')->where(['music_id' => $id, 'document_type' => 'lyrics_pdf', 'deleted_at' => null])->countAllResults();

        return $hasLyrics ? null : 'Add lyrics text or a lyrics document before submitting.';
    }

    /** Marks the song pending and records a submission for reviewers. */
    private function finalize(string $musicId): void
    {
        helper('uuid');
        $db = Database::connect();
        $db->query("UPDATE music SET status = 'pending' WHERE id = ?", [$musicId]);
        $db->query("INSERT INTO upload_submissions (id, music_id, submitted_by, status, authorization_confirmed) VALUES (?, ?, ?, 'pending', true)", [uuid_v4(), $musicId, session()->get('user_id')]);
        $this->log('upload.submitted', $musicId);
    }

    private function formData(?array $m): array
    {
        $db   = Database::connect();
        $data = ['title' => $m ? 'Edit upload' : 'Upload Music', 'music' => null, 'docs' => [], 'languages' => self::LANGUAGES,
            'categories' => $db->query('SELECT id, name FROM categories WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY sort_order, name')->getResultArray(),
            'genres'     => $db->query('SELECT id, name FROM genres WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY name')->getResultArray(),
            'composers'  => array_column($db->query('SELECT name FROM composers WHERE deleted_at IS NULL ORDER BY name LIMIT 300')->getResultArray(), 'name'),
            'artists'    => array_column($db->query('SELECT name FROM artists WHERE deleted_at IS NULL ORDER BY name LIMIT 300')->getResultArray(), 'name')];
        if ($m) {
            $m['composer']    = $db->table('composers')->select('name')->where('id', $m['composer_id'])->get()->getRow('name');
            $m['artist']      = $db->table('artists')->select('name')->where('id', $m['artist_id'])->get()->getRow('name');
            $m['category_id'] = $db->table('music_categories')->select('category_id')->where('music_id', $m['id'])->get()->getRow('category_id');
            $m['lyrics']      = $db->table('lyrics')->select('content')->where(['music_id' => $m['id'], 'deleted_at' => null])->get()->getRow('content');
            $data['music'] = $m;
            $data['docs']  = $db->query('SELECT id, document_title, document_type, file_extension, file_size, visibility FROM music_documents WHERE music_id = ? AND deleted_at IS NULL ORDER BY created_at', [$m['id']])->getResultArray();
        }

        return $data;
    }

    private function done(bool $ok, string $msg, ?string $redirect = null, array $errors = [], int $code = 400): ResponseInterface
    {
        helper('notify');
        if ($redirect) {
            notify($ok ? 'success' : 'warning', $msg);   // shown after the redirect
        }
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($ok ? 200 : $code)->setJSON(['ok' => $ok, 'message' => $msg, 'redirect' => $redirect, 'errors' => $errors]);
        }
        if (! $redirect) {
            notify($ok ? 'success' : 'failure', $msg);
        }

        return $ok || $redirect ? redirect()->to($redirect ?? '/my-uploads') : redirect()->back()->withInput();
    }

    private function log(string $action, ?string $entityId, array $meta = []): void
    {
        Database::connect()->table('activity_logs')->insert(['user_id' => session()->get('user_id'), 'action' => $action, 'entity_type' => 'music',
            'entity_id' => $entityId, 'ip_address' => $this->request->getIPAddress(), 'metadata' => json_encode($meta)]);
    }
}
