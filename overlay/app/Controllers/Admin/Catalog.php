<?php

namespace App\Controllers\Admin;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/** Genres, artists and composers share one CRUD controller. */
class Catalog extends AdminBase
{
    private const CFG = [
        'genres'    => ['label' => 'Genre', 'desc' => 'description', 'ref' => 'genre_id', 'active' => true],
        'artists'   => ['label' => 'Artist', 'desc' => 'bio', 'ref' => 'artist_id', 'active' => false],
        'composers' => ['label' => 'Composer', 'desc' => 'bio', 'ref' => 'composer_id', 'active' => false],
    ];

    public function index(string $type): string
    {
        $c = self::CFG[$type] ?? throw PageNotFoundException::forPageNotFound();
        $q = trim((string) $this->request->getGet('q'));
        $b = Database::connect()->table("$type t")->select("t.id, t.name, t.slug, t.{$c['desc']} AS description, " . ($c['active'] ? 't.is_active' : 'true AS is_active')
            . ", (SELECT count(*) FROM music m WHERE m.{$c['ref']} = t.id AND m.deleted_at IS NULL) AS songs", false)->where('t.deleted_at', null);
        if ($q !== '') { $b->like('t.name', $q, 'both', null, true); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('t.name')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();

        return view('admin/catalog/index', ['title' => ucfirst($type), 'type' => $type, 'c' => $c, 'rows' => $rows, 'q' => $q, 'pager' => $this->pager($total)]);
    }

    public function create(string $type): string
    {
        return view('admin/catalog/form', ['title' => 'Add ' . strtolower($this->cfg($type)['label']), 'type' => $type, 'c' => $this->cfg($type), 'row' => null]);
    }

    public function edit(string $type, string $id): string
    {
        return view('admin/catalog/form', ['title' => 'Edit ' . strtolower($this->cfg($type)['label']), 'type' => $type, 'c' => $this->cfg($type), 'row' => $this->find($type, $id)]);
    }

    public function store(string $type): ResponseInterface { return $this->save($type, null); }
    public function update(string $type, string $id): ResponseInterface { return $this->save($type, $this->find($type, $id)); }

    private function save(string $type, ?array $row): ResponseInterface
    {
        $c = $this->cfg($type);
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[150]', 'description' => 'permit_empty|max_length[2000]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $db   = Database::connect();
        $name = trim(preg_replace('/\s+/', ' ', $this->request->getPost('name')));
        $desc = trim((string) $this->request->getPost('description')) ?: null;
        $self = $row['id'] ?? '00000000-0000-0000-0000-000000000000';
        if ($db->table($type)->where('lower(name)', mb_strtolower($name))->where('id !=', $self)->where('deleted_at', null)->countAllResults()) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['name' => 'This name already exists.'], 422);
        }
        $active = $this->request->getPost('is_active') === '1' ? 't' : 'f';
        if ($row) {
            $sql = "UPDATE $type SET name = ?, {$c['desc']} = ?" . ($c['active'] ? ', is_active = ?::boolean' : '') . ' WHERE id = ?';
            $db->query($sql, $c['active'] ? [$name, $desc, $active, $row['id']] : [$name, $desc, $row['id']]);
            $id = $row['id'];
        } else {
            helper('uuid');
            $id   = uuid_v4();
            $base = url_title($name, '-', true) ?: 'item';
            $slug = $base;
            while ($db->table($type)->where('slug', $slug)->countAllResults()) { $slug = $base . '-' . bin2hex(random_bytes(2)); }
            $db->query("INSERT INTO $type (id, name, slug, {$c['desc']}" . ($c['active'] ? ', is_active' : '') . ') VALUES (?, ?, ?, ?' . ($c['active'] ? ', ?::boolean' : '') . ')',
                $c['active'] ? [$id, $name, $slug, $desc, $active] : [$id, $name, $slug, $desc]);
        }
        $this->log('admin.' . $type . ($row ? '.updated' : '.created'), $type, $id);

        return $this->done(true, $c['label'] . ' saved.', '/admin/catalog/' . $type);
    }

    public function delete(string $type, string $id): ResponseInterface
    {
        $this->find($type, $id);
        Database::connect()->query("UPDATE $type SET deleted_at = now() WHERE id = ?", [$id]);
        $this->log('admin.' . $type . '.deleted', $type, $id);

        return $this->done(true, $this->cfg($type)['label'] . ' deleted.');
    }

    private function cfg(string $type): array { return self::CFG[$type] ?? throw PageNotFoundException::forPageNotFound(); }

    private function find(string $type, string $id): array
    {
        $c = $this->cfg($type);

        return Database::connect()->query("SELECT id, name, slug, {$c['desc']} AS description" . ($c['active'] ? ', is_active' : ', true AS is_active') . " FROM $type WHERE id = ? AND deleted_at IS NULL", [$id])->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }
}
