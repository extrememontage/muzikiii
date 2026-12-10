<?php

namespace App\Libraries;

use Config\Database;

/** One-time links (email verification, password reset). Only a SHA-256 hash of the token is stored. */
class AuthTokens
{
    public const PW_RULES = 'required|min_length[10]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    /** Replaces any unused token of this user and returns the raw token to put in the link. */
    public static function issue(string $table, string $userId, int $ttl, array $extra = []): string
    {
        $db = Database::connect();
        $db->table($table)->where('user_id', $userId)->where('used_at', null)->delete();
        $raw = bin2hex(random_bytes(32));
        helper('uuid');
        $db->table($table)->insert($extra + ['id' => uuid_v4(), 'user_id' => $userId, 'token_hash' => hash('sha256', $raw), 'expires_at' => Dialect::now(time() + $ttl)]);

        return $raw;
    }
}
