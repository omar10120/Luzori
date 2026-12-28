<?php

namespace App\Console\Commands;

use App\Services\Cafe\CafeOrderService;
use App\Services\Cafe\CafeTenantRunner;
use Illuminate\Console\Command;

class CafeReleaseExpiredReservationsCommand extends Command
{
    protected $signature = 'cafe:release-expired-reservations';
    protected $description = 'Release expired cafe stock reservations for every ready tenant';

    public function handle(CafeTenantRunner $tenants, CafeOrderService $orders): int
    {
        $total = 0;
        $tenants->eachReadyTenant(function () use ($orders, &$total) {
            $total += $orders->releaseExpiredReservations();
        });
        $this->info('Released expired cafe reservations: ' . $total);

        return self::SUCCESS;
    }
}
