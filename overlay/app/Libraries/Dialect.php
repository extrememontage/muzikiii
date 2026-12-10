<?php

namespace App\Libraries;

use Config\Database;

/** Small helpers that hide the differences between PostgreSQL and MySQL/MariaDB. */
class Dialect
{
    public static function isPg(): bool
    {
        return Database::connect()->DBDriver === 'Postgre';
    }

    /** SQL that is true when `$column` is more than $seconds old by the DATABASE's own clock (no PHP/database time zone mix-ups). */
    public static function olderThan(string $column, int $seconds): string
    {
        $seconds = max(0, $seconds);

        return self::isPg() ? "$column < now() - interval '$seconds seconds'" : "$column < NOW() - INTERVAL $seconds SECOND";
    }

    /** Current time as a string both databases accept. */
    public static function now(?int $ts = null): string
    {
        return date('Y-m-d H:i:s', $ts ?? time());
    }

    /**
     * INSERT with "update on conflict". $updates: ['col'] copies the new value; ['col' => 'NULL'] sets a raw SQL expression.
     * Returns SQL with one "?" per column, in $cols order.
     */
    public static function upsert(string $table, array $cols, array $conflict, array $updates): string
    {
        $head = "INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $pg   = self::isPg();
        $set  = [];
        foreach ($updates as $k => $v) {
            $set[] = is_int($k) ? ($pg ? "$v = EXCLUDED.$v" : "$v = VALUES($v)") : "$k = $v";
        }

        return $pg ? "$head ON CONFLICT (" . implode(', ', $conflict) . ') DO UPDATE SET ' . implode(', ', $set) : "$head ON DUPLICATE KEY UPDATE " . implode(', ', $set);
    }

    /** INSERT that silently skips rows that already exist. */
    public static function insertIgnore(string $table, array $cols, array $conflict = []): string
    {
        $vals = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $cols = '(' . implode(', ', $cols) . ')';

        return self::isPg()
            ? "INSERT INTO $table $cols VALUES $vals ON CONFLICT " . ($conflict ? '(' . implode(', ', $conflict) . ') ' : '') . 'DO NOTHING'
            : "INSERT IGNORE INTO $table $cols VALUES $vals";
    }

    /** SQL expression turning a hex string placeholder into binary. */
    public static function fromHex(string $placeholder = '?'): string
    {
        return self::isPg() ? "decode($placeholder, 'hex')" : "UNHEX($placeholder)";
    }

    /** SQL expression appending hex-encoded bytes to a binary column. */
    public static function appendHex(string $column): string
    {
        return self::isPg() ? "$column || decode(?, 'hex')" : "CONCAT($column, UNHEX(?))";
    }

    /** Converts a fetched binary column to raw bytes (PostgreSQL returns an escaped string). */
    public static function blob(?string $v): string
    {
        return $v === null ? '' : (self::isPg() ? pg_unescape_bytea($v) : $v);
    }

    public static function like(): string
    {
        return self::isPg() ? 'ILIKE' : 'LIKE';
    }

    /** Full-text condition for songs (title and description). $quoted is an already escaped string literal. */
    public static function ftMusic(string $quoted): string
    {
        return self::isPg() ? "music.search_vector @@ plainto_tsquery('simple', $quoted)" : "MATCH(music.title, music.description) AGAINST ($quoted IN NATURAL LANGUAGE MODE)";
    }

    /** Full-text condition for lyrics rows aliased $alias. */
    public static function ftLyrics(string $alias, string $quoted): string
    {
        return self::isPg() ? "$alias.search_vector @@ plainto_tsquery('simple', $quoted)" : "MATCH($alias.content) AGAINST ($quoted IN NATURAL LANGUAGE MODE)";
    }
}
