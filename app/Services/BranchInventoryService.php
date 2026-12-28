<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Support\CafeQuantity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BranchInventoryService
{
    public function available(int $productId, int $branchId): float
    {
        $row = $this->findBranchRow($productId, $branchId);
        if (!$row) {
            return 0.0;
        }

        return CafeQuantity::of(max(0, (float) $row->stock_quantity - $this->reservedOf($row)));
    }

    public function reserve(int $productId, int $branchId, float $quantity): ProductBranch
    {
        return DB::transaction(function () use ($productId, $branchId, $quantity) {
            $row = $this->lockBranchRow($productId, $branchId);
            $qty = CafeQuantity::of($quantity);
            if ($qty <= 0) {
                throw new RuntimeException(__('field.cafe_invalid_quantity'));
            }
            if ($this->availableFromRow($row) < $qty) {
                throw new RuntimeException(__('field.insufficient_available_stock'));
            }
            if ($this->hasReservedColumn()) {
                $row->reserved_quantity = CafeQuantity::of((float) $row->reserved_quantity + $qty);
                $row->save();
            }

            return $row->fresh();
        });
    }

    public function release(int $productId, int $branchId, float $quantity): ProductBranch
    {
        return DB::transaction(function () use ($productId, $branchId, $quantity) {
            $row = $this->lockBranchRow($productId, $branchId, true);
            if ($this->hasReservedColumn()) {
                $row->reserved_quantity = CafeQuantity::of(max(0, (float) $row->reserved_quantity - CafeQuantity::of($quantity)));
                $row->save();
            }

            return $row->fresh();
        });
    }

    public function consume(
        int $productId,
        int $branchId,
        float $quantity,
        ?Model $reference = null,
        ?string $notes = null
    ): ProductBranch {
        return DB::transaction(function () use ($productId, $branchId, $quantity, $reference, $notes) {
            $row = $this->lockBranchRow($productId, $branchId);
            $qty = CafeQuantity::of($quantity);
            if ((float) $row->stock_quantity < $qty) {
                throw new RuntimeException(__('field.insufficient_available_stock'));
            }

            $row->stock_quantity = CafeQuantity::of((float) $row->stock_quantity - $qty);
            if ($this->hasReservedColumn()) {
                $row->reserved_quantity = CafeQuantity::of(max(0, (float) $row->reserved_quantity - $qty));
            }
            $row->save();

            $this->recordMovement($productId, $branchId, -$qty, InventoryMovement::TYPE_CONSUMPTION, $reference, $notes);

            return $row->fresh();
        });
    }

    public function restore(
        int $productId,
        int $branchId,
        float $quantity,
        ?Model $reference = null,
        ?string $notes = null
    ): ProductBranch {
        return DB::transaction(function () use ($productId, $branchId, $quantity, $reference, $notes) {
            $row = $this->lockBranchRow($productId, $branchId, true);
            $qty = CafeQuantity::of($quantity);
            $row->stock_quantity = CafeQuantity::of((float) $row->stock_quantity + $qty);
            $row->save();

            $this->recordMovement($productId, $branchId, $qty, InventoryMovement::TYPE_CONSUMPTION, $reference, $notes);

            return $row->fresh();
        });
    }

    public function deductOnHand(
        int $productId,
        int $branchId,
        float $quantity,
        string $movementType,
        ?Model $reference = null,
        ?string $notes = null
    ): ?ProductBranch {
        return DB::transaction(function () use ($productId, $branchId, $quantity, $movementType, $reference, $notes) {
            $product = Product::query()->find($productId);
            $row = ProductBranch::withTrashed()
                ->where('product_id', $productId)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->first();

            if ($product && !$product->track_stock && !$row) {
                return null;
            }
            if (!$row) {
                throw new RuntimeException(__('field.insufficient_available_stock'));
            }
            if ($row->trashed()) {
                $row->restore();
                $row = $this->lockBranchRow($productId, $branchId);
            }

            $qty = CafeQuantity::of($quantity);
            if ($this->availableFromRow($row) < $qty) {
                throw new RuntimeException(__('field.insufficient_available_stock'));
            }

            $row->stock_quantity = CafeQuantity::of((float) $row->stock_quantity - $qty);
            $row->save();

            $this->recordMovement($productId, $branchId, -$qty, $movementType, $reference, $notes);

            return $row->fresh();
        });
    }

    public function addOnHand(int $productId, int $branchId, float $quantity): ProductBranch
    {
        return DB::transaction(function () use ($productId, $branchId, $quantity) {
            $row = $this->lockBranchRow($productId, $branchId, true);
            $row->stock_quantity = CafeQuantity::of((float) $row->stock_quantity + CafeQuantity::of($quantity));
            $row->save();

            return $row->fresh();
        });
    }

    public function setOnHand(int $productId, int $branchId, float $quantity): ProductBranch
    {
        return DB::transaction(function () use ($productId, $branchId, $quantity) {
            $row = $this->lockBranchRow($productId, $branchId, true);
            $row->stock_quantity = CafeQuantity::of($quantity);
            $row->save();

            return $row->fresh();
        });
    }

    public function lockBranchRows(array $pairs): void
    {
        usort($pairs, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        foreach ($pairs as [$productId, $branchId]) {
            $this->lockBranchRow((int) $productId, (int) $branchId, true);
        }
    }

    private function findBranchRow(int $productId, int $branchId): ?ProductBranch
    {
        return ProductBranch::query()
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->first();
    }

    private function lockBranchRow(int $productId, int $branchId, bool $create = false): ProductBranch
    {
        $row = ProductBranch::withTrashed()
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->lockForUpdate()
            ->first();

        if ($row) {
            if ($row->trashed()) {
                $row->restore();
            }
            return $row;
        }

        if (!$create) {
            throw new RuntimeException(__('field.insufficient_available_stock'));
        }

        $created = ProductBranch::query()->create([
            'product_id' => $productId,
            'branch_id' => $branchId,
            'stock_quantity' => 0,
            'reserved_quantity' => $this->hasReservedColumn() ? 0 : null,
        ]);

        return ProductBranch::query()->whereKey($created->id)->lockForUpdate()->first();
    }

    private function availableFromRow(ProductBranch $row): float
    {
        return CafeQuantity::of(max(0, (float) $row->stock_quantity - $this->reservedOf($row)));
    }

    private function reservedOf(ProductBranch $row): float
    {
        return $this->hasReservedColumn() ? (float) ($row->reserved_quantity ?? 0) : 0.0;
    }

    private function hasReservedColumn(): bool
    {
        static $has = null;
        if ($has === null) {
            $has = Schema::hasColumn('product_branches', 'reserved_quantity');
        }

        return $has;
    }

    private function recordMovement(
        int $productId,
        int $branchId,
        float $quantity,
        string $type,
        ?Model $reference,
        ?string $notes
    ): void {
        $skuId = Product::query()->with('primarySku')->find($productId)?->primarySku?->id;
        app(InventoryMovementService::class)->record(
            $productId,
            $branchId,
            $quantity,
            $type,
            $reference,
            $skuId ? (int) $skuId : null,
            $notes
        );
    }
}
