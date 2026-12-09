<?php

namespace App\Controllers\Admin;

use App\Libraries\Dialect;
use App\Libraries\DocumentStorage;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;

class Categories extends AdminBase
{
    public function index(): string
    {
        $rows = Database::connect()->query('SELECT c.id, c.name, c.slug, c.description, c.is_active, c.sort_order, (c.image_data IS NOT NULL) AS has_image,
                (SELECT count(*) FROM music_categories mc JOIN music m ON m.id = mc.music_id AND m.deleted_at IS NULL WHERE mc.category_id = c.id) AS songs
            FROM categories c WHERE c.deleted_at IS NULL ORDER BY c.sort_order, c.name')->getResultArray();

        return view('admin/categories/index', ['title' => 'Categories', 'rows' => $rows]);
    }

    public function create(): string { return view('admin/categories/form', ['title' => 'Add category', 'c' => null]); }

    public function edit(string $id): string
    {
        return view('admin/categories/form', ['title' => 'Edit category', 'c' => $this->find($id)]);
    }

    public function store(): ResponseInterface { return $this->save(null); }
    public function update(string $id): ResponseInterface { return $this->save($this->find($id)); }

    private function save(?array $c): ResponseInterface
    {
        $db = Database::connect();
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[100]', 'slug' => 'permit_empty|max_length[120]|regex_match[/^[a-z0-9-]+$/]',
            'description' => 'permit_empty|max_length[1000]', 'sort_order' => 'permit_empty|integer|less_than[10000]'], ['slug' => ['regex_match' => 'Use lowercase letters, numbers and hyphens.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $name = trim($this->request->getPost('name'));
        $slug = trim((string) $this->request->getPost('slug')) ?: (url_title($name, '-', true) ?: 'category');
        $dup  = $db->table('categories')->where('slug', $slug)->where('id !=', $c['id'] ?? '00000000-0000-0000-0000-000000000000')->countAllResults();
        if ($dup) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['slug' => 'This slug is already in use.'], 422);
        }
        $img = $this->request->getFile('image');
        $imgHex = $imgMime = null;
        if ($img && $img->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                if ($img->getError() !== UPLOAD_ERR_OK) { throw new RuntimeException($img->getErrorString()); }
                [, $imgMime, $size] = (new DocumentStorage())->inspect($img->getTempName(), $img->getClientName(), ['jpg', 'jpeg', 'png']);
                if ($size > 2097152) { throw new RuntimeException('Category image must be 2 MB or smaller.'); }
                $src = (new DocumentStorage())->cleanImage($img->getTempName(), strtolower(pathinfo($img->getClientName(), PATHINFO_EXTENSION)));
                $imgHex = bin2hex(file_get_contents($src));
                if ($src !== $img->getTempName()) {
                    @unlink($src);
                }
            } catch (RuntimeException $e) {
                return $this->done(false, 'Please fix the highlighted fields.', null, ['image' => $e->getMessage()], 422);
            }
        }
        $vals = [$name, $slug, trim((string) $this->request->getPost('description')) ?: null, (int) $this->request->getPost('sort_order'), $this->request->getPost('is_active') === '1'];
        if ($c) {
            $db->query('UPDATE categories SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?', [...$vals, $c['id']]);
            $id = $c['id'];
        } else {
            helper('uuid');
            $id = uuid_v4();
            $db->query('INSERT INTO categories (name, slug, description, sort_order, is_active, id) VALUES (?, ?, ?, ?, ?, ?)', [...$vals, $id]);
        }
        if ($imgHex) {
            $db->query('UPDATE categories SET image_data = ' . Dialect::fromHex() . ', image_mime = ? WHERE id = ?', [$imgHex, $imgMime, $id]);
        } elseif ($this->request->getPost('remove_image') === '1') {
            $db->query('UPDATE categories SET image_data = NULL, image_mime = NULL WHERE id = ?', [$id]);
        }
        $this->log($c ? 'admin.category.updated' : 'admin.category.created', 'category', $id);

        return $this->done(true, 'Category saved.', '/admin/categories');
    }

    public function toggle(string $id): ResponseInterface
    {
        $c = $this->find($id);
        Database::connect()->query('UPDATE categories SET is_active = NOT is_active WHERE id = ?', [$id]);
        $this->log('admin.category.toggled', 'category', $id);

        return $this->done(true, pg_bool($c['is_active']) ? 'Category disabled.' : 'Category enabled.');
    }

    public function delete(string $id): ResponseInterface
    {
        $this->find($id);
        Database::connect()->query('UPDATE categories SET deleted_at = now(), is_active = false WHERE id = ?', [$id]);
        $this->log('admin.category.deleted', 'category', $id);

        return $this->done(true, 'Category deleted.');
    }

    private function find(string $id): array
    {
        return Database::connect()->query('SELECT id, name, slug, description, is_active, sort_order, (image_data IS NOT NULL) AS has_image FROM categories WHERE id = ? AND deleted_at IS NULL', [$id])->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }
}
