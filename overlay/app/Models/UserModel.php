<?php

namespace App\Models;

class UserModel extends BaseUuidModel
{
    protected $table         = 'users';
    protected $allowedFields = ['id', 'name', 'email', 'password_hash', 'bio', 'status', 'email_verified_at', 'last_login_at', 'metadata', 'phone', 'sessions_valid_after'];

    public function findByEmail(string $email): ?array
    {
        return $this->where('LOWER(email) =', mb_strtolower(trim($email)))->first();
    }

    /** @return string[] role slugs */
    public function roleSlugs(string $userId): array
    {
        return array_column(
            $this->db->table('user_roles ur')->select('r.slug')->join('roles r', 'r.id = ur.role_id')->where('ur.user_id', $userId)->get()->getResultArray(),
            'slug'
        );
    }

    public function assignRole(string $userId, string $roleSlug): void
    {
        $roleId = (new RoleModel())->idBySlug($roleSlug);
        if ($roleId) {
            $this->db->table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);
        }
    }
}
