<?php

namespace App\Controllers\Admin;

use App\Libraries\DocumentStorage;
use App\Models\DocumentModel;
use App\Models\MusicModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;
use Throwable;

class Music extends AdminBase
{
    private const STATUSES = ['draft', 'pending', 'published', 'rejected', 'unpublished'];

    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $st = in_array($this->request->getGet('status'), self::STATUSES, true) ? $this->request->getGet('status') : '';
        $b = Database::connect()->table('music m')->select('m.id, m.title, m.slug, m.status, m.is_featured, m.download_count, m.updated_at, c.name AS composer, u.name AS uploader')
            ->join('composers c', 'c.id = m.composer_id', 'left')->join('users u', 'u.id = m.uploaded_by', 'left')->where('m.deleted_at', null);
        if ($q !== '') { $b->groupStart()->like('m.title', $q, 'both', null, true)->orLike('c.name', $q, 'both', null, true)->groupEnd(); }
        if ($st !== '') { $b->where('m.status', $st); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('m.updated_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();

        return view('admin/music/index', ['title' => 'Manage Music', 'rows' => $rows, 'q' => $q, 'st' => $st, 'statuses' => self::STATUSES, 'pager' => $this->pager($total), 'total' => $total]);
    }

    public function create(): string { return view('admin/music/form', $this->formData(null)); }

    public function edit(string $id): string
    {
        $m = Database::connect()->table('music')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        return view('admin/music/form', $this->formData($m));
    }

    public function store(): ResponseInterface { return $this->save(null); }

    public function update(string $id): ResponseInterface
    {
        $m = Database::connect()->table('music')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        return $this->save($m);
    }

    private function save(?array $existing): ResponseInterface
    {
        $db = Database::connect();
        $uuid = '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
        $rules = ['title' => 'required|min_length[2]|max_length[200]', 'composer' => 'permit_empty|max_length[150]', 'artist' => 'permit_empty|max_length[150]',
            'language' => 'required|max_length[40]', 'status' => 'required|in_list[' . implode(',', self::STATUSES) . ']',
            'description' => 'permit_empty|max_length[2000]', 'lyrics' => 'permit_empty|max_length[20000]'];
        $errors = $this->validate($rules) ? [] : $this->validator->getErrors();

        $cats = array_values(array_filter((array) $this->request->getPost('categories'), static fn($c) => is_string($c) && preg_match('/^[0-9a-f-]{36}$/i', $c)));
        if ($cats && $db->table('categories')->whereIn('id', $cats)->where('deleted_at', null)->countAllResults() !== count($cats)) { $errors['categories'] = 'Choose valid categories.'; }
        $genreId = $this->request->getPost('genre_id') ?: null;
        if ($genreId && ! preg_match($uuid, $genreId)) { $genreId = null; }

        $store = new DocumentStorage();
        $files = [];
        foreach ([['cover', 'cover'], ['lyrics_file', 'lyrics_pdf'], ['sheet_file', 'sheet_music'], ['chord_file', 'chord_sheet']] as [$f, $type]) {
            $u = $this->request->getFile($f);
            if ($u && $u->getError() !== UPLOAD_ERR_NO_FILE) { $files[] = [$f, $type, $u]; }
        }
        foreach ((array) $this->request->getFileMultiple('extra_files') as $u) {
            if ($u && $u->getError() !== UPLOAD_ERR_NO_FILE) { $files[] = ['extra_files', 'other', $u]; }
        }
        foreach ($files as [$f, $type, $u]) {
            if ($u->getError() !== UPLOAD_ERR_OK) { $errors[$f] = $u->getErrorString(); continue; }
            try {
                [, , $size] = $store->inspect($u->getTempName(), $u->getClientName(), $type === 'cover' ? ['jpg', 'jpeg', 'png'] : null);
                if ($type === 'cover' && $size > 5242880) { throw new RuntimeException('Cover image must be 5 MB or smaller.'); }
            } catch (RuntimeException $e) { $errors[$f] = $u->getClientName() . ': ' . $e->getMessage(); }
        }
        if ($errors) { return $this->done(false, 'Please fix the highlighted fields.', null, $errors, 422); }

        $status = $this->request->getPost('status');
        $lyrics = trim((string) $this->request->getPost('lyrics'));
        $db->transBegin();
        try {
            $data = ['title' => trim($this->request->getPost('title')), 'description' => trim((string) $this->request->getPost('description')) ?: null,
                'language' => trim($this->request->getPost('language')), 'genre_id' => $genreId, 'status' => $status,
                'is_featured' => $this->request->getPost('is_featured') === '1' ? 'true' : 'false',
                'composer_id' => $this->named('composers', (string) $this->request->getPost('composer')), 'artist_id' => $this->named('artists', (string) $this->request->getPost('artist'))];
            if ($status === 'published' && empty($existing['published_at'])) { $data['published_at'] = date('c'); }
            $model = new MusicModel();
            helper('uuid');
            if ($existing) {
                $id = $existing['id'];
                $model->update($id, $data);
            } else {
                $id = uuid_v4();
                $model->insert($data + ['id' => $id, 'slug' => $this->uniqueSlug($data['title']), 'uploaded_by' => session()->get('user_id')]);
            }
            $db->query('DELETE FROM music_categories WHERE music_id = ?', [$id]);
            foreach ($cats as $c) { $db->query('INSERT INTO music_categories (music_id, category_id) VALUES (?, ?)', [$id, $c]); }
            $db->query('DELETE FROM lyrics WHERE music_id = ? AND language <> ?', [$id, $data['language']]);
            if ($lyrics !== '') {
                $db->query('INSERT INTO lyrics (id, music_id, language, content) VALUES (?, ?, ?, ?) ON CONFLICT (music_id, language) DO UPDATE SET content = EXCLUDED.content, deleted_at = NULL',
                    [uuid_v4(), $id, $data['language'], $lyrics]);
            } else {
                $db->query('DELETE FROM lyrics WHERE music_id = ?', [$id]);
            }
            $vis = in_array($this->request->getPost('visibility'), ['public', 'members', 'private'], true) ? $this->request->getPost('visibility') : 'public';
            foreach ($files as [$f, $type, $u]) {
                if ($type === 'cover') {
                    $store->saveImage($id, $u->getTempName(), $u->getClientName(), session()->get('user_id'));
                } else {
                    $title = ['lyrics_pdf' => 'Lyrics', 'sheet_music' => 'Sheet music', 'chord_sheet' => 'Chord sheet'][$type] ?? mb_substr(pathinfo($u->getClientName(), PATHINFO_FILENAME), 0, 190);
                    $store->saveDocument(['music_id' => $id, 'document_title' => $title, 'document_type' => $type, 'visibility' => $vis, 'uploaded_by' => session()->get('user_id')], $u->getTempName(), $u->getClientName());
                }
            }
            $this->log($existing ? 'admin.music.updated' : 'admin.music.created', 'music', $id, ['status' => $status]);
            $db->transCommit();
        } catch (Throwable $e) {
            while ($db->transRollback()) { /* unwind */ }
            log_message('error', 'Admin music save failed: ' . $e->getMessage());

            return $this->done(false, $e instanceof RuntimeException ? $e->getMessage() : 'Could not save. Please try again.', null, [], 500);
        }

        return $this->done(true, 'Music saved.', '/admin/music');
    }

    /** Quick actions: publish, unpublish, feature (toggle), delete. */
    public function action(string $id, string $what): ResponseInterface
    {
        $db = Database::connect();
        $m  = $db->table('music')->select('id, title, is_featured')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $msg = match ($what) {
            'publish'   => $db->query("UPDATE music SET status = 'published', published_at = COALESCE(published_at, now()) WHERE id = ?", [$id]) ? 'Published.' : '',
            'unpublish' => $db->query("UPDATE music SET status = 'unpublished' WHERE id = ?", [$id]) ? 'Unpublished.' : '',
            'feature'   => $db->query('UPDATE music SET is_featured = NOT is_featured WHERE id = ?', [$id]) ? ($m['is_featured'] === 't' || $m['is_featured'] === true ? 'Removed from featured.' : 'Marked as featured.') : '',
            'delete'    => (new MusicModel())->delete($id) ? 'Deleted.' : '',
            default     => throw PageNotFoundException::forPageNotFound(),
        };
        $this->log('admin.music.' . $what, 'music', $id);

        return $this->done(true, $msg);
    }

    public function replaceDocument(string $docId): ResponseInterface
    {
        $db  = Database::connect();
        $doc = $db->table('music_documents')->select('id, music_id')->where(['id' => $docId, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $f   = $this->request->getFile('file');
        if (! $f || $f->getError() !== UPLOAD_ERR_OK) {
            return $this->done(false, 'Choose a file to upload.', null, [], 422);
        }
        try {
            (new DocumentStorage())->replaceDocument($docId, $f->getTempName(), $f->getClientName());
        } catch (RuntimeException $e) {
            return $this->done(false, $e->getMessage(), null, [], 422);
        }
        $this->log('admin.document.replaced', 'music', $doc['music_id'], ['document' => $docId]);

        return $this->done(true, 'Document replaced.');
    }

    public function deleteDocument(string $docId): ResponseInterface
    {
        $db  = Database::connect();
        $doc = $db->table('music_documents')->select('id, music_id')->where(['id' => $docId, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $db->query('UPDATE music_documents SET deleted_at = now() WHERE id = ?', [$docId]);
        $this->log('admin.document.deleted', 'music', $doc['music_id'], ['document' => $docId]);

        return $this->done(true, 'Document deleted.');
    }

    private function formData(?array $m): array
    {
        $db = Database::connect();
        $d  = ['title' => $m ? 'Edit music' : 'Add music', 'music' => null, 'docs' => [], 'statuses' => self::STATUSES, 'selected' => [],
            'categories' => $db->query('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY sort_order, name')->getResultArray(),
            'genres' => $db->query('SELECT id, name FROM genres WHERE deleted_at IS NULL ORDER BY name')->getResultArray(),
            'languages' => \App\Controllers\Upload::LANGUAGES];
        if ($m) {
            $m['composer'] = $db->table('composers')->select('name')->where('id', $m['composer_id'])->get()->getRow('name');
            $m['artist']   = $db->table('artists')->select('name')->where('id', $m['artist_id'])->get()->getRow('name');
            $m['lyrics']   = $db->table('lyrics')->select('content')->where(['music_id' => $m['id'], 'deleted_at' => null])->get()->getRow('content');
            $d['selected'] = array_column($db->table('music_categories')->select('category_id')->where('music_id', $m['id'])->get()->getResultArray(), 'category_id');
            $d['docs']     = (new DocumentModel())->metaForMusic($m['id'], ['public', 'members', 'private']);
            $d['music']    = $m;
        }

        return $d;
    }

    private function named(string $table, string $name): ?string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '' || ! in_array($table, ['composers', 'artists'], true)) { return null; }
        helper('uuid');
        $slug = url_title($name, '-', true) ?: 'item-' . substr(md5($name), 0, 6);

        return Database::connect()->query("INSERT INTO $table (id, name, slug) VALUES (?, ?, ?) ON CONFLICT (slug) DO UPDATE SET slug = EXCLUDED.slug RETURNING id", [uuid_v4(), $name, $slug])->getRow('id');
    }

    private function uniqueSlug(string $title): string
    {
        $base = url_title($title, '-', true) ?: 'song';
        $slug = $base;
        $db   = Database::connect();
        while ($db->table('music')->where('slug', $slug)->countAllResults()) { $slug = $base . '-' . bin2hex(random_bytes(2)); }

        return $slug;
    }
}
