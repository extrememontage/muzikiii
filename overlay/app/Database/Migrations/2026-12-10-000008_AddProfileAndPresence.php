<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

/** Profile phone number, "sign out everywhere" marker, profile photos and online-user tracking. */
class AddProfileAndPresence extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('profile');
    }

    public function down(): void
    {
        $this->dropTables(['user_avatars', 'user_presence']);
        $this->db->query('ALTER TABLE users DROP COLUMN phone');
        $this->db->query('ALTER TABLE users DROP COLUMN sessions_valid_after');
    }
}
