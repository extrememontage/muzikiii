<?php

namespace App\Controllers;

use App\Libraries\Dialect;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Throwable;

/**
 * One-time browser installer for hosting without SSH (for example Hostinger shared plans).
 * Disabled unless INSTALL_TOKEN (24+ characters) is set in .env, and it locks itself after a successful run.
 */
class Install extends BaseController
{
    public function index(string $token): string
    {
        $this->guard($token);

        return view('install/index', ['token' => $token, 'driver' => Database::connect()->DBDriver]);
    }

    public function run(): string
    {
        $token = (string) $this->request->getPost('token');
        $this->guard($token);
        $demo = $this->request->getPost('demo') === '1';

        ob_start();
        try {
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace('App')->latest();
            $seeder = Database::seeder();
            if ($demo) {
                $seeder->call('DatabaseSeeder');
            } else {
                foreach (['RoleSeeder', 'CatalogSeeder', 'PagesSeeder', 'AdminSeeder'] as $s) { $seeder->call($s); }
            }
            Database::connect()->query(Dialect::upsert('website_settings', ['setting_key', 'setting_value'], ['setting_key'], ['setting_value']), ['installed', 'true']);
            (new \App\Libraries\Release())->markDeployed();
            $ok = true;
        } catch (Throwable $e) {
            log_message('error', 'Installer failed: ' . $e->getMessage());
            echo 'Installation failed: ' . $e->getMessage();
            $ok = false;
        }
        $log = trim((string) ob_get_clean());

        return view('install/done', ['ok' => $ok, 'log' => $log, 'adminEmail' => (string) env('ADMIN_EMAIL', 'admin@example.org')]);
    }

    private function guard(string $token): void
    {
        $expected = (string) env('INSTALL_TOKEN', '');
        if (strlen($expected) < 24 || ! hash_equals($expected, $token)) {
            throw PageNotFoundException::forPageNotFound();
        }
        try {
            if (Database::connect()->table('website_settings')->where('setting_key', 'installed')->countAllResults() > 0) {
                throw PageNotFoundException::forPageNotFound();
            }
        } catch (PageNotFoundException $e) {
            throw $e;
        } catch (Throwable $e) {
            // Tables do not exist yet: installation is still pending.
        }
    }
}
