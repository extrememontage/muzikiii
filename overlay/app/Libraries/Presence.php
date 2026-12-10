<?php

namespace App\Libraries;

use Config\Database;
use Throwable;

/**
 * "Who is online": a signed-in person counts as online when any page of the site was requested in the last 5 minutes.
 * The database is written at most once a minute per person (the time is remembered in the session).
 * Only signed-in accounts are counted; anonymous visitors are not tracked.
 */
class Presence
{
    public const WINDOW = 300;   // seconds
    public const EVERY  = 60;    // write at most this often

    public static function touch(): void
    {
        $s   = session();
        $uid = $s->get('user_id');
        if (! $uid) {
            return;
        }
        $now = time();
        if ($now - (int) $s->get('seen_at') < self::EVERY) {
            return;
        }
        $s->set('seen_at', $now);
        try {
            Database::connect()->query(Dialect::upsert('user_presence', ['user_id', 'last_seen_at'], ['user_id'], ['last_seen_at']), [$uid, Dialect::now($now)]);
        } catch (Throwable $e) {
            log_message('error', 'Presence update failed: ' . $e->getMessage());
        }
    }

    public static function forget(string $userId): void
    {
        try {
            Database::connect()->query('DELETE FROM user_presence WHERE user_id = ?', [$userId]);
        } catch (Throwable $e) {
        }
    }

    private static function cutoff(): string
    {
        return Dialect::now(time() - self::WINDOW);
    }

    public static function count(): int
    {
        try {
            return (int) Database::connect()->query("SELECT count(*) AS n FROM user_presence p JOIN users u ON u.id = p.user_id
                WHERE u.deleted_at IS NULL AND u.status = 'active' AND p.last_seen_at >= ?", [self::cutoff()])->getRow('n');
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** @return array<int, array{id:string,name:string,email:string,last_seen_at:string}> most recently active first */
    public static function users(int $limit = 50): array
    {
        try {
            return Database::connect()->query("SELECT u.id, u.name, u.email, p.last_seen_at FROM user_presence p JOIN users u ON u.id = p.user_id
                WHERE u.deleted_at IS NULL AND u.status = 'active' AND p.last_seen_at >= ? ORDER BY p.last_seen_at DESC LIMIT " . max(1, min(200, $limit)), [self::cutoff()])->getResultArray();
        } catch (Throwable $e) {
            return [];
        }
    }

    /** SQL fragment (with one "?" parameter, see cutoffParam) for "was online recently" on a joined user_presence alias. */
    public static function cutoffParam(): string
    {
        return self::cutoff();
    }
}
