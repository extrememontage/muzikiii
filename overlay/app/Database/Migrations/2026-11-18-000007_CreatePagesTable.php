<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreatePagesTable extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('pages');
    }

    public function down(): void
    {
        $this->dropTables(['pages']);
    }
}
