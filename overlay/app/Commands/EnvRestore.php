<?php

namespace App\Commands;

use App\Libraries\EnvFile;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Emergency undo for System Settings changes: php spark env:restore [backup-name] */
class EnvRestore extends BaseCommand
{
    protected $group       = 'Mziki';
    protected $name        = 'env:restore';
    protected $description = 'Restores the newest (or a named) .env backup made by System Settings.';
    protected $usage       = 'env:restore [env-YYYYMMDD-HHMMSS.bak]';

    public function run(array $params)
    {
        $env = new EnvFile();
        $list = $env->backups();
        if (! $list) {
            CLI::error('No backups found in writable/backups.');

            return;
        }
        CLI::write('Available backups (newest first): ' . implode(', ', $list));
        $name = $params[0] ?? $list[0];
        $ok = $env->revert($name);
        CLI::write($ok ? 'Restored ' . $name : 'Could not restore ' . $name, $ok ? 'green' : 'red');
    }
}
