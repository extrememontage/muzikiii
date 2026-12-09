<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateMusicTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('music');
    }

    public function down(): void
    {
        $this->dropTables(['music_categories', 'music_images', 'music_documents', 'lyrics', 'music']);
    }
}
