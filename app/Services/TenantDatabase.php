<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantDatabase
{
    public static function switch(?string $database): bool
    {
        if (!is_string($database) || $database === '') {
            return false;
        }

        Config::set('database.connections.mysql.database', $database);

        if (!preg_match('/^[A-Za-z0-9_-]+$/', $database)) {
            DB::purge('mysql');
            DB::reconnect('mysql');

            return true;
        }

        $connection = DB::connection('mysql');

        if ($connection->getDatabaseName() === $database && $connection->getPdo()) {
            return true;
        }

        try {
            $connection->getPdo()->exec('USE `'.$database.'`');
            $connection->setDatabaseName($database);
        } catch (\Throwable $e) {
            DB::purge('mysql');
            DB::reconnect('mysql');
        }

        return true;
    }
}
