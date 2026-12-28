<?php

namespace App\Console\Commands;

use App\Models\CafeOrder;
use App\Services\Cafe\CafeOrderService;
use App\Services\Cafe\CafeTenantRunner;
use Illuminate\Console\Command;

class CafeRecoverPaidOrdersCommand extends Command
{
    protected $signature = 'cafe:recover-paid-orders';
    protected $description = 'Retry consume and kitchen outbox for paid cafe orders that need recovery';

    public function handle(CafeTenantRunner $tenants, CafeOrderService $orders): int
    {
        $count = 0;
        $tenants->eachReadyTenant(function () use ($orders, &$count) {
            CafeOrder::query()
                ->where('processing_status', 'recovery_required')
                ->where('payment_status', CafeOrder::PAYMENT_PAID)
                ->orderBy('id')
                ->each(function (CafeOrder $order) use ($orders, &$count) {
                    $orders->recoverPaidOrder($order);
                    $count++;
                });
        });
        $this->info('Recovered cafe orders: ' . $count);

        return self::SUCCESS;
    }
}
