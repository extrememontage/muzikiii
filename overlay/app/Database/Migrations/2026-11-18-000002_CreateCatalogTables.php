<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateCatalogTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('catalog');
    }

    public function down(): void
    {
        $this->dropTables(['composers', 'artists', 'genres', 'categories']);
    }
}
