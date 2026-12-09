<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateAuthTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('auth');
    }

    public function down(): void
    {
        $this->dropTables(['ci_sessions', 'email_verifications', 'password_resets', 'user_roles', 'users', 'role_permissions', 'permissions', 'roles']);
    }
}
