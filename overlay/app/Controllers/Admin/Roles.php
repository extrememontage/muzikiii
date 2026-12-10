<?php

namespace App\Controllers\Admin;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/** Roles and permissions matrix. Super Admin always has every permission and cannot be edited. */
class Roles extends AdminBase
{
    public function index(): string
    {
        $db = Database::connect();
        $roles = $db->query("SELECT r.id, r.slug, r.name, (SELECT count(*) FROM user_roles ur JOIN users u ON u.id = ur.user_id AND u.deleted_at IS NULL WHERE ur.role_id = r.id) AS members
                             FROM roles r ORDER BY CASE r.slug WHEN 'super_admin' THEN 1 WHEN 'administrator' THEN 2 WHEN 'editor' THEN 3 WHEN 'contributor' THEN 4 WHEN 'user' THEN 5 ELSE 6 END, r.name")->getResultArray();
        $granted = [];
        foreach ($db->query('SELECT r.slug AS role, p.slug AS perm FROM role_permissions rp JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id')->getResultArray() as $g) {
            $granted[$g['role']][$g['perm']] = true;
        }

        return view('admin/roles/index', ['title' => 'Roles & Permissions', 'roles' => $roles, 'builtIn' => self::BUILT_IN, 'perms' => $db->query('SELECT slug, name FROM permissions ORDER BY slug')->getResultArray(), 'granted' => $granted]);
    }

    private const BUILT_IN = ['super_admin', 'administrator', 'editor', 'contributor', 'user'];

    /** Create a custom role. It starts with no permissions; tick them in the table afterwards. */
    public function create(): ResponseInterface
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[60]', 'description' => 'permit_empty|max_length[200]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        helper('uuid');
        $name = trim((string) $this->request->getPost('name'));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($name)), '_');
        $db   = Database::connect();
        if ($slug === '' || in_array($slug, self::BUILT_IN, true) || $db->query('SELECT 1 FROM roles WHERE slug = ?', [$slug])->getRow()) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['name' => 'A role with this name already exists.'], 422);
        }
        $db->query('INSERT INTO roles (id, name, slug, description) VALUES (?, ?, ?, ?)', [uuid_v4(), $name, $slug, trim((string) $this->request->getPost('description')) ?: null]);
        $this->log('admin.roles.created', 'role');

        return $this->done(true, 'Role created. Tick its permissions and save.');
    }

    /** Only custom roles that nobody holds can be deleted. */
    public function delete(string $id): ResponseInterface
    {
        $db = Database::connect();
        $r  = $db->query('SELECT id, slug, name FROM roles WHERE id = ?', [$id])->getRowArray();
        if (! $r) {
            return $this->done(false, 'Role not found.', null, [], 404);
        }
        if (in_array($r['slug'], self::BUILT_IN, true)) {
            return $this->done(false, 'Built-in roles cannot be deleted.', null, [], 403);
        }
        if ((int) $db->query('SELECT count(*) AS c FROM user_roles ur JOIN users u ON u.id = ur.user_id AND u.deleted_at IS NULL WHERE ur.role_id = ?', [$id])->getRow()->c > 0) {
            return $this->done(false, 'Remove this role from its users first.', null, [], 409);
        }
        // Links left behind by deleted (soft-deleted) accounts go with the role.
        $db->query('DELETE FROM user_roles WHERE role_id = ?', [$id]);
        $db->query('DELETE FROM role_permissions WHERE role_id = ?', [$id]);
        $db->query('DELETE FROM roles WHERE id = ?', [$id]);
        $this->log('admin.roles.deleted', 'role');

        return $this->done(true, 'Role deleted.');
    }

    public function save(): ResponseInterface
    {
        $db    = Database::connect();
        $post  = (array) $this->request->getPost('perms');
        $roles = $db->query("SELECT id, slug FROM roles WHERE slug <> 'super_admin'")->getResultArray();
        $valid = array_column($db->query('SELECT id, slug FROM permissions')->getResultArray(), 'id', 'slug');
        $db->transStart();
        // Only roles listed in `shown` are touched, so a role added meanwhile is never wiped by a stale form.
        $shown = (array) $this->request->getPost('shown');
        foreach ($roles as $r) {
            if (! in_array($r['slug'], $shown, true)) {
                continue;
            }
            $db->query('DELETE FROM role_permissions WHERE role_id = ?', [$r['id']]);
            foreach (array_unique((array) ($post[$r['slug']] ?? [])) as $slug) {
                if (isset($valid[$slug])) {
                    $db->query('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)', [$r['id'], $valid[$slug]]);
                }
            }
        }
        $db->transComplete();
        $this->log('admin.roles.updated', 'role');

        return $this->done(true, 'Permissions saved. They apply within a minute.');
    }
}
