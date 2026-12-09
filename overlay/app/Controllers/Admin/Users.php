<?php

namespace App\Controllers\Admin;

use App\Libraries\Dialect;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Users extends AdminBase
{
    private const ALL_ROLES = ['super_admin', 'administrator', 'editor', 'contributor', 'user'];
    private const PROTECTED = ['super_admin', 'administrator'];

    public function index(): string
    {
        $q    = trim((string) $this->request->getGet('q'));
        $role = in_array($this->request->getGet('role'), self::ALL_ROLES, true) ? $this->request->getGet('role') : '';
        $db = Database::connect();
        $b  = $db->table('users u')->select('u.id, u.name, u.email, u.status, u.email_verified_at, u.last_login_at, u.created_at')->where('u.deleted_at', null);
        if ($q !== '') { $b->groupStart()->like('u.name', $q, 'both', null, true)->orLike('u.email', $q, 'both', null, true)->groupEnd(); }
        if ($role !== '') { $b->where('EXISTS (SELECT 1 FROM user_roles x JOIN roles y ON y.id = x.role_id WHERE x.user_id = u.id AND y.slug = ' . $db->escape($role) . ')', null, false); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('u.created_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        $names = [];
        if ($rows) {
            foreach ($db->table('user_roles ur')->select('ur.user_id, r.name')->join('roles r', 'r.id = ur.role_id')->whereIn('ur.user_id', array_column($rows, 'id'))->orderBy('r.name')->get()->getResultArray() as $x) {
                $names[$x['user_id']][] = $x['name'];
            }
        }
        foreach ($rows as &$r) { $r['roles'] = implode(', ', $names[$r['id']] ?? []); }
        unset($r);

        return view('admin/users/index', ['title' => 'Manage Users', 'rows' => $rows, 'q' => $q, 'role' => $role, 'roles' => self::ALL_ROLES, 'pager' => $this->pager($total)]);
    }

    public function edit(string $id): string
    {
        $u = $this->find($id);
        $this->authorizeTarget($u);

        return view('admin/users/form', ['title' => 'Edit user', 'u' => $u, 'allRoles' => Database::connect()->query('SELECT slug, name FROM roles ORDER BY name')->getResultArray(),
            'assignable' => $this->assignable(), 'self' => $id === session()->get('user_id')]);
    }

    public function update(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[120]', 'status' => 'required|in_list[active,suspended]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $self   = $id === session()->get('user_id');
        $db     = Database::connect();
        $status = $this->request->getPost('status');
        $newRoles = array_values(array_intersect((array) $this->request->getPost('roles'), $this->assignable()));
        // Roles the actor is not allowed to touch are kept as they are.
        $keep = array_values(array_diff($u['role_slugs'], $this->assignable()));
        $final = array_values(array_unique([...$keep, ...$newRoles]));

        if ($self && ($status !== 'active' || array_diff($u['role_slugs'], $final))) {
            return $this->done(false, 'You cannot suspend yourself or remove your own roles.', null, [], 422);
        }
        if (in_array('super_admin', $u['role_slugs'], true) && ! in_array('super_admin', $final, true)) {
            $others = $db->query("SELECT count(*) AS n FROM user_roles ur JOIN roles r ON r.id = ur.role_id JOIN users x ON x.id = ur.user_id
                                  WHERE r.slug = 'super_admin' AND x.status = 'active' AND x.deleted_at IS NULL AND x.id <> ?", [$id])->getRow('n');
            if (! $others) { return $this->done(false, 'There must be at least one active Super Admin.', null, [], 422); }
        }
        $db->transStart();
        $db->query('UPDATE users SET name = ?, status = ? WHERE id = ?', [trim($this->request->getPost('name')), $status, $id]);
        if ($this->request->getPost('verified') === '1') {
            $db->query('UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [Dialect::now(), $id]);
        }
        $db->query('DELETE FROM user_roles WHERE user_id = ?', [$id]);
        foreach ($final as $slug) {
            $rid = $db->table('roles')->select('id')->where('slug', $slug)->get()->getRow('id');
            if ($rid) { $db->query('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', [$id, $rid]); }
        }
        $db->transComplete();
        $this->log('admin.user.updated', 'user', $id, ['status' => $status, 'roles' => $final]);

        return $this->done(true, 'User updated. Changes apply within a minute.', '/admin/users');
    }

    public function delete(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($id === session()->get('user_id')) { return $this->done(false, 'You cannot delete your own account.', null, [], 422); }
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        Database::connect()->query("UPDATE users SET deleted_at = now(), status = 'suspended' WHERE id = ?", [$id]);
        $this->log('admin.user.deleted', 'user', $id);

        return $this->done(true, 'User deleted.');
    }

    /** Roles the current admin may grant: super admins everything, administrators only the lower roles. */
    private function assignable(): array
    {
        return $this->isSuper() ? self::ALL_ROLES : array_values(array_diff(self::ALL_ROLES, self::PROTECTED));
    }

    /** Administrators may not edit Super Admins or other Administrators. */
    private function authorizeTarget(array $u, bool $json = false): ?ResponseInterface
    {
        if (! $this->isSuper() && array_intersect($u['role_slugs'], self::PROTECTED) && $u['id'] !== session()->get('user_id')) {
            if ($json) { return $this->done(false, 'Only a Super Admin can change this account.', null, [], 403); }
            throw PageNotFoundException::forPageNotFound();
        }

        return null;
    }

    private function find(string $id): array
    {
        $db = Database::connect();
        $u  = $db->table('users')->select('id, name, email, status, email_verified_at, last_login_at, created_at')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $u['role_slugs'] = array_column($db->query('SELECT r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$id])->getResultArray(), 'slug');

        return $u;
    }
}
