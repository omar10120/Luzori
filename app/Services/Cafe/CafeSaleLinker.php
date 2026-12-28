<?php

namespace App\Services\Cafe;

use App\Models\CafeOrder;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeSaleLinker
{
    public function createForPaidOrder(CafeOrder $order): Sale
    {
        return DB::transaction(function () use ($order) {
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($order->sale_id) {
                return Sale::query()->findOrFail($order->sale_id);
            }

            $vat = Sale::splitInclusiveVat((float) $order->total);
            $sale = Sale::query()->create([
                'subtotal' => $vat['subtotal'],
                'tax' => $vat['vat'],
                'tip' => 0,
                'total' => $vat['inclusive'],
                'client_id' => $order->customer_id,
                'branch_id' => $order->branch_id,
                'created_by' => $order->cashier_id,
            ]);

            $order->sale_id = $sale->id;
            $order->save();

            $order->load('items');
            foreach ($order->items as $item) {
                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'item_type' => 'cafe_order',
                    'itemable_id' => $item->id,
                    'itemable_type' => $item::class,
                    'quantity' => $item->quantity,
                    'price' => $item->unit_price,
                    'subtotal' => $item->line_total,
                ]);
            }

            $order->payments()->where('status', 'confirmed')->update(['sale_id' => $sale->id]);

            return $sale;
        });
    }
}
