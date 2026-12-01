<?php

namespace App\Controllers\Admin;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Pages extends AdminBase
{
    public function index(): string
    {
        return view('admin/pages/index', ['title' => 'Manage Pages', 'rows' => Database::connect()->query('SELECT id, slug, title, is_published, updated_at FROM pages WHERE deleted_at IS NULL ORDER BY title')->getResultArray()]);
    }

    public function create(): string { return view('admin/pages/form', ['title' => 'Add page', 'p' => null]); }
    public function edit(string $id): string { return view('admin/pages/form', ['title' => 'Edit page', 'p' => $this->find($id)]); }
    public function store(): ResponseInterface { return $this->save(null); }
    public function update(string $id): ResponseInterface { return $this->save($this->find($id)); }

    private function save(?array $p): ResponseInterface
    {
        if (! $this->validate(['title' => 'required|min_length[2]|max_length[200]', 'slug' => 'permit_empty|max_length[120]|regex_match[/^[a-z0-9-]+$/]', 'body' => 'permit_empty|max_length[50000]'],
            ['slug' => ['regex_match' => 'Use lowercase letters, numbers and hyphens.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $db    = Database::connect();
        $title = trim($this->request->getPost('title'));
        $slug  = trim((string) $this->request->getPost('slug')) ?: (url_title($title, '-', true) ?: 'page');
        if ($db->table('pages')->where('slug', $slug)->where('id !=', $p['id'] ?? '00000000-0000-0000-0000-000000000000')->countAllResults()) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['slug' => 'This slug is already in use.'], 422);
        }
        $vals = [$title, $slug, (string) $this->request->getPost('body'), $this->request->getPost('is_published') === '1' ? 't' : 'f'];
        if ($p) {
            $db->query('UPDATE pages SET title = ?, slug = ?, body = ?, is_published = ?::boolean WHERE id = ?', [...$vals, $p['id']]);
            $id = $p['id'];
        } else {
            helper('uuid');
            $id = uuid_v4();
            $db->query('INSERT INTO pages (title, slug, body, is_published, id) VALUES (?, ?, ?, ?::boolean, ?)', [...$vals, $id]);
        }
        $this->log($p ? 'admin.page.updated' : 'admin.page.created', 'page', $id);

        return $this->done(true, 'Page saved.', '/admin/pages');
    }

    public function delete(string $id): ResponseInterface
    {
        $this->find($id);
        Database::connect()->query('UPDATE pages SET deleted_at = now() WHERE id = ?', [$id]);
        $this->log('admin.page.deleted', 'page', $id);

        return $this->done(true, 'Page deleted.');
    }

    private function find(string $id): array
    {
        return Database::connect()->table('pages')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
    }
}
