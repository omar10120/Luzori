<?php

namespace App\Traits;

use App\Services\DashboardCache;

trait BumpsDashboardCache
{
    public static function bootBumpsDashboardCache(): void
    {
        $bump = function () {
            DashboardCache::bumpTenant();
        };

        static::saved($bump);
        static::deleted($bump);

        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored($bump);
        }
    }
}
