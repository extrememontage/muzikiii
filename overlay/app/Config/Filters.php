<?php

namespace Config;

use App\Filters\AuthFilter;
use App\Filters\AutoMigrate;
use App\Filters\PresenceFilter;
use App\Filters\GuestFilter;
use App\Filters\PermissionFilter;
use App\Filters\RoleFilter;
use App\Filters\SecurityHeaders;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => AuthFilter::class,
        'guest'         => GuestFilter::class,
        'role'          => RoleFilter::class,
        'perm'          => PermissionFilter::class,
        'sechead'       => SecurityHeaders::class,
        'automigrate'   => AutoMigrate::class,
        'presence'      => PresenceFilter::class,
    ];

    public array $required = [
        'before' => ['forcehttps', 'pagecache'],
        'after'  => ['pagecache', 'performance', 'toolbar'],
    ];

    // Safaricom posts to donations/callback/{secret} without a CSRF token; the secret path protects it.
    public array $globals = [
        'before' => ['automigrate', 'presence', 'csrf' => ['except' => ['donations/callback/*']], 'invalidchars'],
        'after'  => ['secureheaders', 'sechead'],
    ];

    public array $methods = [];
    public array $filters = [];
}
