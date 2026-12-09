<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/** Creates the first Super Admin. Set ADMIN_EMAIL / ADMIN_PASSWORD in .env, otherwise a random password is printed once. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $users = new UserModel();
        $email = env('ADMIN_EMAIL', 'admin@example.org');
        if ($users->findByEmail($email)) {
            return;
        }
        $pw = env('ADMIN_PASSWORD') ?: bin2hex(random_bytes(8)) . 'A1';
        helper('uuid');
        $id = uuid_v4();
        $users->insert(['id' => $id, 'name' => 'Super Admin', 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
            'status' => 'active', 'email_verified_at' => date('Y-m-d H:i:s')]);
        $users->assignRole($id, 'super_admin');
        if (! env('ADMIN_PASSWORD')) {
            echo "\nSuper Admin created: {$email}  password: {$pw}  (change it after first login)\n";
        }
    }
}
