<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\MainStock;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockIssue;
use App\Models\Worker;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockIssueService
{
    public function createDraft(array $data, int $createdBy): StockIssue
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $normalized = $this->normalizePayload($data);

            $issue = StockIssue::create([
                'issue_number' => StockIssue::nextIssueNumber(),
                'issue_type' => $normalized['issue_type'],
                'source_type' => $normalized['source_type'],
                'branch_id' => $normalized['branch_id'],
                'issue_date' => $normalized['issue_date'],
                'status' => StockIssue::STATUS_DRAFT,
                'notes' => $normalized['notes'],
                'total_cost' => $normalized['total_cost'],
                'worker_id' => $normalized['worker_id'],
                'created_by' => $createdBy,
            ]);

            foreach ($normalized['items'] as $line) {
                $issue->items()->create($line);
            }

            return $issue->load(['items.product.translation', 'branch.translation', 'worker', 'createdBy']);
        });
    }

    public function updateDraft(StockIssue $issue, array $data): StockIssue
    {
        return DB::transaction(function () use ($issue, $data) {
            $issue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);
            if (!$issue->isDraft()) {
                throw new RuntimeException(__('field.stock_issue_not_editable'));
            }

            $normalized = $this->normalizePayload($data);

            $issue->update([
                'issue_type' => $normalized['issue_type'],
                'source_type' => $normalized['source_type'],
                'branch_id' => $normalized['branch_id'],
                'issue_date' => $normalized['issue_date'],
                'notes' => $normalized['notes'],
                'total_cost' => $normalized['total_cost'],
                'worker_id' => $normalized['worker_id'],
            ]);

            $issue->items()->delete();
            foreach ($normalized['items'] as $line) {
                $issue->items()->create($line);
            }

            return $issue->fresh(['items.product.translation', 'branch.translation', 'worker', 'createdBy']);
        });
    }

    public function post(StockIssue $issue, int $postedBy): StockIssue
    {
        return DB::transaction(function () use ($issue, $postedBy) {
            $issue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);
            if (!$issue->isDraft()) {
                throw new RuntimeException(__('field.stock_issue_already_posted'));
            }

            $alreadyApplied = InventoryMovement::query()
                ->where('reference_type', class_basename($issue))
                ->where('reference_id', $issue->id)
                ->exists();
            if ($alreadyApplied) {
                throw new RuntimeException(__('field.stock_issue_already_posted'));
            }

            $issue->load(['items.product.primarySku']);
            if ($issue->items->isEmpty()) {
                throw new RuntimeException(__('field.no_products_selected'));
            }

            $movementType = $issue->issue_type === StockIssue::TYPE_DAMAGED
                ? InventoryMovement::TYPE_DAMAGED
                : InventoryMovement::TYPE_CONSUMPTION;

            $totalCost = 0.0;

            foreach ($issue->items as $item) {
                $qty = (int) $item->quantity;
                if ($qty <= 0) {
                    throw new RuntimeException(__('field.stock_issue_invalid_quantity'));
                }

                $product = Product::query()
                    ->with('primarySku')
                    ->lockForUpdate()
                    ->findOrFail($item->product_id);
                $skuId = $product->primarySku?->id;

                $unitCost = (float) $item->unit_cost;
                if ($unitCost <= 0) {
                    $unitCost = (float) ($product->supply_price ?? 0);
                }
                $lineTotal = round($qty * $unitCost, 2);
                $totalCost += $lineTotal;

                $item->update([
                    'unit' => $item->unit ?: $product->measure_unit,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ]);

                $notes = trim($issue->issue_number . ' | ' . (string) ($item->reason ?? ''));

                if ($issue->source_type === StockIssue::SOURCE_MAIN_STOCK) {
                    $stock = $this->lockMainStock((int) $product->id, $skuId ? (int) $skuId : null);
                    if (!$stock) {
                        throw new RuntimeException(__('field.insufficient_available_stock'));
                    }
                    if ($stock->available_quantity < $qty) {
                        throw new RuntimeException(__('field.insufficient_available_stock'));
                    }
                    $stock->decrement('quantity', $qty);

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        null,
                        -$qty,
                        $movementType,
                        $issue,
                        $skuId ? (int) $skuId : null,
                        $notes,
                        true
                    );
                } else {
                    $branchId = (int) $issue->branch_id;
                    $productBranch = ProductBranch::query()
                        ->where('product_id', $product->id)
                        ->where('branch_id', $branchId)
                        ->lockForUpdate()
                        ->first();

                    if (!$productBranch || (int) $productBranch->stock_quantity < $qty) {
                        throw new RuntimeException(__('field.insufficient_available_stock'));
                    }

                    $productBranch->decrement('stock_quantity', $qty);

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        $branchId,
                        -$qty,
                        $movementType,
                        $issue,
                        $skuId ? (int) $skuId : null,
                        $notes,
                        false
                    );
                }
            }

            $issue->update([
                'status' => StockIssue::STATUS_POSTED,
                'posted_by' => $postedBy,
                'posted_at' => now(),
                'total_cost' => round($totalCost, 2),
            ]);

            return $issue->fresh([
                'items.product.translation',
                'branch.translation',
                'worker',
                'createdBy',
                'postedBy',
            ]);
        });
    }

    public function reverse(StockIssue $issue, int $reversedBy): StockIssue
    {
        return DB::transaction(function () use ($issue, $reversedBy) {
            $issue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);
            if (!$issue->isPosted()) {
                throw new RuntimeException(__('field.stock_issue_not_reversible'));
            }

            $issue->load(['items.product.primarySku']);
            $movementType = $issue->issue_type === StockIssue::TYPE_DAMAGED
                ? InventoryMovement::TYPE_DAMAGED
                : InventoryMovement::TYPE_CONSUMPTION;

            foreach ($issue->items as $item) {
                $qty = (int) $item->quantity;
                if ($qty <= 0) {
                    continue;
                }

                $product = Product::query()
                    ->with('primarySku')
                    ->lockForUpdate()
                    ->findOrFail($item->product_id);
                $skuId = $product->primarySku?->id;
                $notes = 'Reversal of ' . $issue->issue_number;

                if ($issue->source_type === StockIssue::SOURCE_MAIN_STOCK) {
                    $stock = $this->lockMainStock((int) $product->id, $skuId ? (int) $skuId : null);
                    if (!$stock) {
                        $stock = MainStock::create([
                            'product_id' => $product->id,
                            'sku_id' => $skuId,
                            'quantity' => 0,
                            'reserved_quantity' => 0,
                            'reorder_level' => 0,
                        ]);
                        $stock = MainStock::query()->whereKey($stock->id)->lockForUpdate()->first();
                    }
                    $stock->increment('quantity', $qty);

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        null,
                        $qty,
                        $movementType,
                        $issue,
                        $skuId ? (int) $skuId : null,
                        $notes,
                        true
                    );
                } else {
                    $branchId = (int) $issue->branch_id;
                    $productBranch = ProductBranch::withTrashed()->firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'branch_id' => $branchId,
                        ],
                        ['stock_quantity' => 0]
                    );
                    if ($productBranch->trashed()) {
                        $productBranch->restore();
                    }
                    $productBranch = ProductBranch::query()
                        ->whereKey($productBranch->id)
                        ->lockForUpdate()
                        ->first();
                    $productBranch->increment('stock_quantity', $qty);

                    app(InventoryMovementService::class)->record(
                        (int) $product->id,
                        $branchId,
                        $qty,
                        $movementType,
                        $issue,
                        $skuId ? (int) $skuId : null,
                        $notes,
                        false
                    );
                }
            }

            $issue->update([
                'status' => StockIssue::STATUS_REVERSED,
                'reversed_by' => $reversedBy,
                'reversed_at' => now(),
            ]);

            return $issue->fresh([
                'items.product.translation',
                'branch.translation',
                'worker',
                'createdBy',
                'postedBy',
                'reversedBy',
            ]);
        });
    }

    public function availableQty(string $sourceType, ?int $branchId, int $productId): int
    {
        $product = Product::query()->with('primarySku')->find($productId);
        if (!$product) {
            return 0;
        }

        if ($sourceType === StockIssue::SOURCE_MAIN_STOCK) {
            $skuId = $product->primarySku?->id;
            $query = MainStock::query()->where('product_id', $productId);
            $skuId === null ? $query->whereNull('sku_id') : $query->where('sku_id', $skuId);
            $stock = $query->first() ?: MainStock::query()->where('product_id', $productId)->first();
            return $stock ? (int) $stock->available_quantity : 0;
        }

        if (!$branchId) {
            return 0;
        }

        return (int) ProductBranch::query()
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->value('stock_quantity');
    }

    public function deleteDraft(StockIssue $issue): void
    {
        DB::transaction(function () use ($issue) {
            $issue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);
            if (!$issue->isDraft()) {
                throw new RuntimeException(__('field.stock_issue_not_deletable'));
            }
            $issue->items()->delete();
            $issue->delete();
        });
    }

    private function normalizePayload(array $data): array
    {
        $issueType = (string) ($data['issue_type'] ?? '');
        $sourceType = (string) ($data['source_type'] ?? '');
        $branchId = $sourceType === StockIssue::SOURCE_BRANCH
            ? (int) ($data['branch_id'] ?? 0)
            : null;

        if (!in_array($issueType, [StockIssue::TYPE_DAMAGED, StockIssue::TYPE_CONSUMPTION], true)) {
            throw new RuntimeException(__('field.invalid_stock_issue_type'));
        }
        if (!in_array($sourceType, [StockIssue::SOURCE_MAIN_STOCK, StockIssue::SOURCE_BRANCH], true)) {
            throw new RuntimeException(__('field.invalid_stock_issue_source'));
        }
        if ($sourceType === StockIssue::SOURCE_BRANCH && !$branchId) {
            throw new RuntimeException(__('field.select_one_or_more_branches'));
        }

        $workerId = !empty($data['worker_id']) ? (int) $data['worker_id'] : null;
        if ($issueType === StockIssue::TYPE_CONSUMPTION && !$workerId) {
            throw new RuntimeException(__('field.worker_required_for_consumption'));
        }
        if ($workerId && $sourceType === StockIssue::SOURCE_BRANCH) {
            $worker = Worker::query()->find($workerId);
            if (!$worker || ((int) get_user_role() !== 1 && (int) $worker->branch_id !== $branchId)) {
                throw new RuntimeException(__('field.worker_branch_mismatch'));
            }
            if ((int) get_user_role() === 1 && (int) $worker->branch_id !== $branchId) {
                throw new RuntimeException(__('field.worker_branch_mismatch'));
            }
        }

        $itemsInput = $data['items'] ?? [];
        if (!is_array($itemsInput) || count($itemsInput) < 1) {
            throw new RuntimeException(__('field.no_products_selected'));
        }

        $lines = [];
        $totalCost = 0.0;
        foreach ($itemsInput as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                throw new RuntimeException(__('field.stock_issue_invalid_quantity'));
            }

            $product = Product::query()->findOrFail($productId);
            $unitCost = isset($item['unit_cost']) ? (float) $item['unit_cost'] : (float) ($product->supply_price ?? 0);
            if ($unitCost < 0) {
                $unitCost = 0;
            }
            $lineTotal = round($qty * $unitCost, 2);
            $totalCost += $lineTotal;

            $reason = isset($item['reason']) ? trim((string) $item['reason']) : null;
            if ($issueType === StockIssue::TYPE_DAMAGED && ($reason === null || $reason === '')) {
                throw new RuntimeException(__('field.damage_reason_required'));
            }

            $lines[] = [
                'product_id' => $productId,
                'quantity' => $qty,
                'unit' => $product->measure_unit,
                'unit_cost' => $unitCost,
                'line_total' => $lineTotal,
                'reason' => $reason,
            ];
        }

        return [
            'issue_type' => $issueType,
            'source_type' => $sourceType,
            'branch_id' => $branchId,
            'issue_date' => $data['issue_date'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'worker_id' => $workerId,
            'items' => $lines,
            'total_cost' => round($totalCost, 2),
        ];
    }

    private function lockMainStock(int $productId, ?int $skuId): ?MainStock
    {
        $query = MainStock::query()->where('product_id', $productId);
        $skuId === null ? $query->whereNull('sku_id') : $query->where('sku_id', $skuId);
        $stock = $query->lockForUpdate()->first();
        if ($stock) {
            return $stock;
        }

        return MainStock::query()
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();
    }
}
