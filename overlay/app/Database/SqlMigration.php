<?php

namespace App\Database;

use CodeIgniter\Database\Migration;

/** Runs raw PostgreSQL statements separated by a line containing only "-- //". */
abstract class SqlMigration extends Migration
{
    protected function runSql(string $sql): void
    {
        foreach (array_filter(array_map('trim', explode('-- //', $sql))) as $stmt) {
            $this->db->query($stmt);
        }
    }
}
