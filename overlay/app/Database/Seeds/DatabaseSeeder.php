<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('RoleSeeder');
        $this->call('CatalogSeeder');
        $this->call('PagesSeeder');
        $this->call('AdminSeeder');
        $this->call('DemoMusicSeeder'); // sample data only; skip in production: php spark db:seed RoleSeeder
    }
}
