<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateSystemTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('system');
    }

    public function down(): void
    {
        $this->dropTables(['website_settings', 'activity_logs', 'upload_submissions']);
        if ($this->isPg()) {
            $this->db->query('DROP FUNCTION IF EXISTS set_updated_at() CASCADE');
        }
    }
}
