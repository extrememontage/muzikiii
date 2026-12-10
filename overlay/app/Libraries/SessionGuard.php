<?php

namespace App\Libraries;

use Config\Database;

/** Re-checks the signed-in account at most once a minute so suspensions and role changes take effect quickly. */
class SessionGuard
{
    private const KEYS = ['user_id', 'name', 'email', 'roles', 'verified', 'guard_at', 'perms', 'login_at', 'seen_at', 'avatar_v'];

    public static function check(): bool
    {
        $s   = session();
        $uid = $s->get('user_id');
        if (! $uid) {
            return false;
        }
        if (time() - (int) $s->get('guard_at') < 60) {
            return true;
        }
        $db = Database::connect();
        // "stale" = the account asked to sign out everywhere after this session began (compared inside the database so time zones cannot disagree)
        $u  = $db->query('SELECT status, email_verified_at, (CASE WHEN sessions_valid_after IS NOT NULL AND sessions_valid_after > ? THEN 1 ELSE 0 END) AS stale
                          FROM users WHERE id = ? AND deleted_at IS NULL', [Dialect::now((int) $s->get('login_at')), $uid])->getRowArray();
        if (! $u || $u['status'] !== 'active' || (int) $u['stale'] === 1) {
            $s->remove(self::KEYS);

            return false;
        }
        $roles = array_column($db->query('SELECT r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$uid])->getResultArray(), 'slug');
        $perms = array_column($db->query('SELECT DISTINCT p.slug FROM user_roles ur JOIN role_permissions rp ON rp.role_id = ur.role_id JOIN permissions p ON p.id = rp.permission_id WHERE ur.user_id = ?', [$uid])->getResultArray(), 'slug');
        $s->set(['perms' => $perms, 'roles' => $roles, 'verified' => $u['email_verified_at'] !== null, 'guard_at' => time()]);

        return true;
    }
}
