<?php

namespace App\Commands;

use App\Libraries\Release;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Config\Services;

/** Run after new code is in place:  php spark deploy:post  (migrates the database, clears the cache, records the release). */
class DeployPost extends BaseCommand
{
    protected $group       = 'Deploy';
    protected $name        = 'deploy:post';
    protected $description = 'Migrates the database and clears caches after a new release was copied to the server.';

    public function run(array $params)
    {
        $rel = new Release();
        try {
            $installed = Database::connect()->table('website_settings')->where('setting_key', 'installed')->countAllResults() > 0;
        } catch (\Throwable $e) {
            $installed = false;
        }
        if (! $installed) {
            CLI::write('This site is not installed yet. Open /install/<INSTALL_TOKEN> in a browser first; nothing was changed.', 'yellow');

            return EXIT_SUCCESS;
        }
        try {
            Services::migrations()->setNamespace('App')->latest();
            cache()->clean();
            $rel->markDeployed();
        } catch (\Throwable $e) {
            CLI::error('Migration failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }
        CLI::write('Release ' . ($rel->id() ?? '(development checkout)') . ' is live.', 'green');

        return EXIT_SUCCESS;
    }
}
