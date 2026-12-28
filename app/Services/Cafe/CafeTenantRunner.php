<?php

namespace App\Services\Cafe;

use App\Models\Center;
use App\Services\Business\CafeSchemaGate;
use App\Services\TenantDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class CafeTenantRunner
{
    public function eachReadyTenant(callable $callback): void
    {
        $original = Config::get('database.connections.mysql.database');
        $centers = Center::query()
            ->where('is_setup', true)
            ->whereNotNull('database')
            ->where('database', '!=', '')
            ->orderBy('id')
            ->get();

        foreach ($centers as $center) {
            try {
                TenantDatabase::switch($center->database);
                if (!app(CafeSchemaGate::class)->ready()) {
                    continue;
                }
                $callback($center);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($original) {
            TenantDatabase::switch($original);
        } else {
            DB::purge('mysql');
        }
    }
}
