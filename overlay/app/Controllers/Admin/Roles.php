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
                             FROM roles r ORDER BY CASE r.slug WHEN 'super_admin' THEN 1 WHEN 'administrator' THEN 2 WHEN 'editor' THEN 3 WHEN 'contributor' THEN 4 ELSE 5 END")->getResultArray();
        $granted = [];
        foreach ($db->query('SELECT r.slug AS role, p.slug AS perm FROM role_permissions rp JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id')->getResultArray() as $g) {
            $granted[$g['role']][$g['perm']] = true;
        }

        return view('admin/roles/index', ['title' => 'Roles & Permissions', 'roles' => $roles, 'perms' => $db->query('SELECT slug, name FROM permissions ORDER BY slug')->getResultArray(), 'granted' => $granted]);
    }

    public function save(): ResponseInterface
    {
        $db    = Database::connect();
        $post  = (array) $this->request->getPost('perms');
        $roles = $db->query("SELECT id, slug FROM roles WHERE slug <> 'super_admin'")->getResultArray();
        $valid = array_column($db->query('SELECT id, slug FROM permissions')->getResultArray(), 'id', 'slug');
        $db->transStart();
        foreach ($roles as $r) {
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
