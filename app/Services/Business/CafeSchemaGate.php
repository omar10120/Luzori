<?php

namespace App\Services\Business;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CafeSchemaGate
{
    public const CAFE_MODULES = [
        'cafe_dashboard',
        'cafe_menu',
        'cafe_pos',
        'cafe_orders',
        'cafe_kitchen',
        'cafe_recipes',
        'cafe_reports',
        'cafe_settings',
        'cafe_waste',
    ];

    public function isCafeModule(string $module): bool
    {
        return in_array($module, self::CAFE_MODULES, true);
    }

    public function ready(): bool
    {
        try {
            if (!Schema::hasTable('cafe_orders') || !Schema::hasTable('cafe_menu_items')) {
                return false;
            }

            return DB::table('permissions')
                ->where('guard_name', 'center_api')
                ->where('name', 'VIEW_CAFE_DASHBOARD')
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
