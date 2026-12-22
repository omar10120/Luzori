<?php

namespace App\Services;

use App\Models\Center;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CenterLookup
{
    public const TTL_CENTER = 300;
    public const TTL_LOGIN_LIST = 120;

    public static function byDomain(?string $domain): ?Center
    {
        $domain = is_string($domain) ? trim($domain) : '';
        if ($domain === '') {
            return null;
        }

        $attrs = Cache::remember('center:domain:'.$domain, self::TTL_CENTER, function () use ($domain) {
            $center = Center::query()->where('domain', $domain)->first();

            return $center ? $center->getAttributes() : null;
        });

        return self::hydrate($attrs);
    }

    public static function byDatabase(?string $database): ?Center
    {
        $database = is_string($database) ? trim($database) : '';
        if ($database === '') {
            return null;
        }

        $attrs = Cache::remember('center:database:'.$database, self::TTL_CENTER, function () use ($database) {
            $center = Center::query()->where('database', $database)->first();

            return $center ? $center->getAttributes() : null;
        });

        return self::hydrate($attrs);
    }

    public static function loginList(): Collection
    {
        $rows = Cache::remember('centers:login-list', self::TTL_LOGIN_LIST, function () {
            return Center::query()
                ->get()
                ->map(fn (Center $center) => $center->getAttributes())
                ->all();
        });

        return collect($rows)->map(fn ($attrs) => self::hydrate($attrs))->filter();
    }

    private static function hydrate($attrs): ?Center
    {
        if (!is_array($attrs) || empty($attrs['id'])) {
            return null;
        }

        return (new Center)->newFromBuilder($attrs);
    }

    public static function forgetCenter(?Center $center, ?string $oldDomain = null, ?string $oldDatabase = null): void
    {
        if ($oldDomain) {
            Cache::forget('center:domain:'.$oldDomain);
        }
        if ($oldDatabase) {
            Cache::forget('center:database:'.$oldDatabase);
        }
        if ($center) {
            if ($center->domain) {
                Cache::forget('center:domain:'.$center->domain);
            }
            if ($center->database) {
                Cache::forget('center:database:'.$center->database);
            }
        }

        Cache::forget('centers:login-list');
        Cache::forget('admin:dashboard');
        Cache::forget('admin:dashboard:ar');
        Cache::forget('admin:dashboard:en');
    }
}
