<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateDonationTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSqlFile('donations');
    }

    public function down(): void
    {
        $this->dropTables(['donation_transactions', 'donations']);
    }
}
