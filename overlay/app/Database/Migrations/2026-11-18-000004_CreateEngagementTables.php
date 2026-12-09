<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateEngagementTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('engagement');
    }

    public function down(): void
    {
        $this->dropTables(['downloads', 'favorites']);
    }
}
