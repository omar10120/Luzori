<?php

namespace App\Console\Commands;

use App\Models\Center;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class MigrateTenantsCommand extends Command
{
    protected $signature = 'tenants:migrate
                            {--dry-run : List pending tenant migrations without running them}
                            {--center= : Limit migration to a single center ID}';

    protected $description = 'Run pending shared tenant migrations for each center database';

    public function handle(): int
    {
        $originalMysql = Config::get('database.connections.mysql.database');
        $originalTenant = Config::get('database.connections.tenant.database');
        $dryRun = (bool) $this->option('dry-run');
        $centerId = $this->option('center');

        $query = Center::query()
            ->where('is_setup', true)
            ->whereNotNull('database')
            ->where('database', '!=', '');

        if ($centerId) {
            $query->whereKey((int) $centerId);
        }

        $centers = $query->orderBy('id')->get();

        if ($centers->isEmpty()) {
            $this->warn('No matching setup centers found.');
            $this->restoreConnections($originalMysql, $originalTenant);

            return self::SUCCESS;
        }

        $migrationFiles = collect(File::files(database_path('migrations/centers')))
            ->map(fn ($file) => pathinfo($file->getFilename(), PATHINFO_FILENAME))
            ->sort()
            ->values();

        $failed = 0;
        $succeeded = 0;

        foreach ($centers as $center) {
            $dbName = $center->database;
            $this->info("Center #{$center->id} ({$center->domain}) → {$dbName}");

            try {
                $this->connectTenant($dbName);

                if (!Schema::connection('tenant')->hasTable('migrations')) {
                    throw new \RuntimeException("Tenant database [{$dbName}] has no migrations table.");
                }

                $ran = DB::connection('tenant')->table('migrations')->pluck('migration')->all();
                $pending = $migrationFiles->reject(fn ($name) => in_array($name, $ran, true))->values();

                if ($pending->isEmpty()) {
                    $this->line('  No pending migrations.');
                    $succeeded++;
                    continue;
                }

                foreach ($pending as $name) {
                    $this->line('  pending: ' . $name);
                }

                if ($dryRun) {
                    $succeeded++;
                    continue;
                }

                $exit = Artisan::call('migrate', [
                    '--path' => 'database/migrations/centers',
                    '--database' => 'tenant',
                    '--force' => true,
                ]);

                $output = trim(Artisan::output());
                if ($output !== '') {
                    $this->line($output);
                }

                if ($exit !== 0) {
                    throw new \RuntimeException("migrate exited with code {$exit}");
                }

                $this->info('  Migrated successfully.');
                $succeeded++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error('  Failed: ' . $e->getMessage());
            } finally {
                $this->restoreConnections($originalMysql, $originalTenant);
            }
        }

        $this->newLine();
        $this->info("Done. Success: {$succeeded}. Failed: {$failed}." . ($dryRun ? ' (dry-run)' : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function connectTenant(string $dbName): void
    {
        Config::set('database.connections.tenant.database', $dbName);
        Config::set('database.connections.mysql.database', $dbName);
        DB::purge('tenant');
        DB::purge('mysql');
        DB::reconnect('tenant');
        DB::reconnect('mysql');
    }

    private function restoreConnections(?string $mysql, ?string $tenant): void
    {
        Config::set('database.connections.mysql.database', $mysql);
        Config::set('database.connections.tenant.database', $tenant);
        DB::purge('mysql');
        DB::purge('tenant');
        DB::reconnect('mysql');
        if ($tenant) {
            DB::reconnect('tenant');
        }
    }
}
