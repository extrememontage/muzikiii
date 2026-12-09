<?php

namespace App\Database;

use CodeIgniter\Database\Migration;

/**
 * Runs the SQL files for the active database driver (PostgreSQL or MySQL/MariaDB).
 * Statements inside a file are separated by a line containing only "-- //".
 */
abstract class SqlMigration extends Migration
{
    protected function isPg(): bool
    {
        return $this->db->DBDriver === 'Postgre';
    }

    protected function runSqlFile(string $name): void
    {
        $dir = $this->isPg() ? 'postgres' : 'mysql';
        $this->runSql(file_get_contents(APPPATH . "Database/sql/$dir/$name.sql"));
    }

    protected function runSql(string $sql): void
    {
        foreach (array_filter(array_map('trim', explode('-- //', $sql))) as $stmt) {
            $this->db->query($stmt);
        }
    }

    protected function dropTables(array $tables): void
    {
        if ($this->isPg()) {
            $this->db->query('DROP TABLE IF EXISTS ' . implode(', ', $tables) . ' CASCADE');

            return;
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) {
            $this->db->query("DROP TABLE IF EXISTS `$t`");
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
