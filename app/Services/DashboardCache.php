<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class DashboardCache
{
    public const TTL = 120;

    public static function tenantKey(string $suffix): string
    {
        $db = (string) Config::get('database.connections.mysql.database');
        $ver = (int) Cache::get(self::versionKey($db), 1);

        return 'dashboard:stats:'.$db.':v'.$ver.':'.$suffix;
    }

    public static function remember(string $suffix, callable $callback, int $ttl = self::TTL)
    {
        return Cache::remember(self::tenantKey($suffix), $ttl, $callback);
    }

    public static function bumpTenant(?string $database = null): void
    {
        $db = $database ?: (string) Config::get('database.connections.mysql.database');
        if ($db === '') {
            return;
        }

        $key = self::versionKey($db);
        if (!Cache::has($key)) {
            Cache::forever($key, 2);
            return;
        }

        Cache::increment($key);
    }

    public static function rememberAdmin(callable $callback)
    {
        return Cache::remember('admin:dashboard:'.app()->getLocale(), 300, $callback);
    }

    public static function forgetAdmin(): void
    {
        Cache::forget('admin:dashboard:ar');
        Cache::forget('admin:dashboard:en');
        Cache::forget('admin:dashboard');
    }

    private static function versionKey(string $db): string
    {
        return 'dashboard:ver:'.$db;
    }
}
