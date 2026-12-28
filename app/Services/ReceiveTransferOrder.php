<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\MainStock;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReceiveTransferOrder
{
    public function receive(StockOrder $order, Collection $itemsById): void
    {
        DB::transaction(function () use ($order, $itemsById) {
            $order->loadMissing(['items', 'branches']);
            $branchIds = $order->branches->pluck('id')->map(fn ($id) => (int) $id)->all();
            $branchCount = count($branchIds);

            if ($branchCount === 0) {
                throw new RuntimeException('Stock transfer order has no destination branches.');
            }

            foreach ($order->items as $item) {
                $payload = $itemsById->get($item->id);
                $orderQuantity = \App\Support\CafeQuantity::of($item->order_qty);
                $receivedQuantity = \App\Support\CafeQuantity::of($payload['received_qty']);

                if ($receivedQuantity > $orderQuantity) {
                    throw new RuntimeException('Received quantity cannot exceed the ordered quantity.');
                }

                $product = Product::query()
                    ->with('primarySku')
                    ->lockForUpdate()
                    ->findOrFail($item->product_id);
                $skuId = $product->primarySku?->id;
                $stockQuery = MainStock::query()->where('product_id', $product->id);
                $skuId === null ? $stockQuery->whereNull('sku_id') : $stockQuery->where('sku_id', $skuId);
                $stock = $stockQuery->lockForUpdate()->first()
                    ?: MainStock::query()->where('product_id', $product->id)->lockForUpdate()->first();
                $reservedQuantity = $orderQuantity * $branchCount;
                $receivedTotal = $receivedQuantity * $branchCount;

                if (!$stock) {
                    $stock = MainStock::create([
                        'product_id' => $product->id,
                        'sku_id' => $skuId,
                        'quantity' => 0,
                        'reserved_quantity' => 0,
                        'reorder_level' => 0,
                    ]);
                }

                $releaseReserved = min((float) $stock->reserved_quantity, $reservedQuantity);
                if ($releaseReserved > 0) {
                    $stock->decrement('reserved_quantity', $releaseReserved);
                }

                $deductQuantity = min((float) $stock->quantity, $receivedTotal);
                if ($deductQuantity > 0) {
                    $stock->decrement('quantity', $deductQuantity);

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        null,
                        -$deductQuantity,
                        InventoryMovement::TYPE_TRANSFER_OUT,
                        $order,
                        $skuId ? (int) $skuId : null,
                        'Main stock transfer ' . $order->order_number,
                        true
                    );
                }

                if ($receivedQuantity > 0) {
                foreach ($branchIds as $branchId) {
                    app(BranchInventoryService::class)->addOnHand(
                        (int) $product->id,
                        (int) $branchId,
                        $receivedQuantity
                    );

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        $branchId,
                        $receivedQuantity,
                        InventoryMovement::TYPE_TRANSFER_IN,
                        $order,
                        $skuId ? (int) $skuId : null,
                        'Main stock transfer ' . $order->order_number
                    );
                }
                }

                $item->update([
                    'received_qty' => $receivedQuantity,
                ]);
            }
        });
    }
}
