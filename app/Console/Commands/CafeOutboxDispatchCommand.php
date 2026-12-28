<?php

namespace App\Console\Commands;

use App\Services\Cafe\CafeOutboxDispatcher;
use App\Services\Cafe\CafeTenantRunner;
use Illuminate\Console\Command;

class CafeOutboxDispatchCommand extends Command
{
    protected $signature = 'cafe:outbox-dispatch {--limit=50}';
    protected $description = 'Dispatch pending cafe outbox events for every ready tenant';

    public function handle(CafeTenantRunner $tenants, CafeOutboxDispatcher $dispatcher): int
    {
        $total = 0;
        $limit = (int) $this->option('limit');
        $tenants->eachReadyTenant(function () use ($dispatcher, $limit, &$total) {
            $total += $dispatcher->dispatchPending($limit);
        });
        $this->info('Processed cafe outbox rows: ' . $total);

        return self::SUCCESS;
    }
}
