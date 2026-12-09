<?php

namespace App\Filters;

use App\Libraries\Release;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Services;
use Throwable;

/**
 * After new code is deployed (by git pull, FTP, rsync ...) the first web request brings the database up to date.
 * Only runs for release builds on an already installed site, once per release, under a file lock, and at most
 * every 5 minutes if it fails. Turn off with  deploy.autoMigrate = false  in .env.
 */
class AutoMigrate implements FilterInterface
{
    private static bool $checked = false;

    public function before(RequestInterface $request, $arguments = null)
    {
        if (self::$checked) {
            return null;
        }
        self::$checked = true;

        $flag = filter_var(env('deploy.autoMigrate', 'true'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($flag === false) {
            return null;
        }
        $rel = new Release();
        if (! $rel->pending() || $rel->throttled()) {
            return null;
        }
        $rel->touchAttempt();

        $lock = @fopen($rel->lockPath(), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return null; // another request is already doing it
        }
        try {
            $db = Database::connect();
            if ($db->table('website_settings')->where('setting_key', 'installed')->countAllResults() < 1) {
                return null; // not installed yet: the installer does the first migration
            }
            Services::migrations()->setNamespace('App')->latest();
            cache()->clean();
            $rel->markDeployed();
            log_message('info', 'Deployed release ' . $rel->id() . ': database migrated.');
        } catch (Throwable $e) {
            log_message('error', 'Automatic migration for release ' . $rel->id() . ' failed: ' . $e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
