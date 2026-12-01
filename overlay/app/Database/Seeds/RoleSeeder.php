<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        helper('uuid');
        $roles = ['super_admin' => 'Super Admin', 'administrator' => 'Administrator', 'editor' => 'Editor', 'contributor' => 'Contributor', 'user' => 'Registered User'];
        $perms = ['music.upload', 'music.edit', 'music.delete', 'music.publish', 'music.feature', 'documents.manage', 'categories.manage',
            'catalog.manage', 'users.manage', 'roles.manage', 'submissions.review', 'donations.manage', 'settings.manage', 'reports.view', 'logs.view'];
        $map = [
            'super_admin'   => $perms,
            'administrator' => array_values(array_diff($perms, ['roles.manage'])),
            'editor'        => ['music.upload', 'music.edit', 'music.publish', 'music.feature', 'documents.manage', 'categories.manage', 'catalog.manage', 'submissions.review'],
            'contributor'   => ['music.upload'],
            'user'          => [],
        ];
        $this->db->transStart();
        $rid = $pid = [];
        foreach ($roles as $slug => $name) {
            $rid[$slug] = $this->db->table('roles')->select('id')->where('slug', $slug)->get()->getRow('id') ?? uuid_v4();
            $this->db->query('INSERT INTO roles (id, name, slug) VALUES (?, ?, ?) ON CONFLICT (slug) DO NOTHING', [$rid[$slug], $name, $slug]);
        }
        foreach ($perms as $slug) {
            $pid[$slug] = $this->db->table('permissions')->select('id')->where('slug', $slug)->get()->getRow('id') ?? uuid_v4();
            $this->db->query('INSERT INTO permissions (id, name, slug) VALUES (?, ?, ?) ON CONFLICT (slug) DO NOTHING', [$pid[$slug], ucfirst(str_replace(['.', '_'], ' ', $slug)), $slug]);
        }
        foreach ($map as $role => $list) {
            foreach ($list as $p) {
                $this->db->query('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$rid[$role], $pid[$p]]);
            }
        }
        $this->db->transComplete();
    }
}
