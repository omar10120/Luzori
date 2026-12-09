<?php

namespace App\Http\Controllers\CenterUser\Report;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CenterUser;
use App\Models\InventoryMovement;
use App\Models\MainStock;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use niklasravnsborg\LaravelPdf\Facades\Pdf;

class InventoryReportController extends Controller
{
    public function products_report(Request $request)
    {
        $can = 'VIEW_INVENTORY_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $branchId = $this->resolveBranchId($request);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $selected_branch = $branchId;

        $products = $this->buildProductsRows($branchId, $startDate, $endDate);
        $kpis = $this->buildKpis($branchId);
        if (!empty($startDate) || !empty($endDate)) {
            $kpis['total_products'] = $products->count();
        }

        $template = (string) view('CenterUser.SubViews.Report.template.inventory_products_report', compact(
            'products',
            'kpis',
            'branchId',
            'startDate',
            'endDate'
        ));

        if ($request->boolean('is_pdf')) {
            $options = [
                'format' => 'A4',
                'orientation' => 'landscape',
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

            $pdf = Pdf::loadView('CenterUser.SubViews.Report.pdf.inventory_products_report', compact('template'), [], $options);
            return $pdf->stream('inventory_products_report.pdf');
        }

        $branches = $this->availableBranches();

        return view('CenterUser.SubViews.Report.inventory_products_report', compact(
            'template',
            'branches',
            'selected_branch',
            'startDate',
            'endDate',
            'kpis',
            'request'
        ));
    }

    public function stock_orders_report(Request $request)
    {
        $can = 'VIEW_INVENTORY_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $branchId = $this->resolveBranchId($request);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $status = $request->get('status');
        $sourceType = $request->get('source_type');
        $selected_branch = $branchId;

        $kpis = $this->buildKpis($branchId);
        $orders = $this->buildStockOrderRows($branchId, $startDate, $endDate, $status, $sourceType);

        $template = (string) view('CenterUser.SubViews.Report.template.stock_orders_report', compact(
            'orders',
            'kpis',
            'branchId',
            'startDate',
            'endDate',
            'status',
            'sourceType'
        ));

        if ($request->boolean('is_pdf')) {
            $options = [
                'format' => 'A4',
                'orientation' => 'landscape',
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

            $pdf = Pdf::loadView('CenterUser.SubViews.Report.pdf.stock_orders_report', compact('template'), [], $options);
            return $pdf->stream('stock_orders_report.pdf');
        }

        $branches = $this->availableBranches();
        $statuses = [
            StockOrder::STATUS_ORDERED,
            StockOrder::STATUS_RECEIVED,
            StockOrder::STATUS_RECEPTION_RECEIVE,
        ];

        return view('CenterUser.SubViews.Report.stock_orders_report', compact(
            'template',
            'branches',
            'selected_branch',
            'startDate',
            'endDate',
            'status',
            'sourceType',
            'statuses',
            'kpis',
            'request'
        ));
    }

    public function branch_stock_report(Request $request)
    {
        $can = 'VIEW_INVENTORY_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $branchId = $this->resolveBranchId($request);
        $selected_branch = $branchId;
        $kpis = $this->buildKpis($branchId);
        $rows = $this->buildBranchStockRows($branchId);

        $template = (string) view('CenterUser.SubViews.Report.template.branch_stock_report', compact(
            'rows',
            'kpis',
            'branchId'
        ));

        if ($request->boolean('is_pdf')) {
            $options = [
                'format' => 'A4',
                'orientation' => 'landscape',
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

            $pdf = Pdf::loadView('CenterUser.SubViews.Report.pdf.branch_stock_report', compact('template'), [], $options);
            return $pdf->stream('branch_stock_report.pdf');
        }

        $branches = $this->availableBranches();

        return view('CenterUser.SubViews.Report.branch_stock_report', compact(
            'template',
            'branches',
            'selected_branch',
            'kpis',
            'request'
        ));
    }

    public function stock_distribution_report(Request $request)
    {
        $can = 'VIEW_INVENTORY_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $branchId = $this->resolveBranchId($request);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $status = $request->get('status');
        $selected_branch = $branchId;

        $kpis = $this->buildKpis($branchId);
        $rows = $this->buildStockDistributionRows($branchId, $startDate, $endDate, $status);

        $template = (string) view('CenterUser.SubViews.Report.template.stock_distribution_report', compact(
            'rows',
            'kpis',
            'branchId',
            'startDate',
            'endDate',
            'status'
        ));

        if ($request->boolean('is_pdf')) {
            $options = [
                'format' => 'A4',
                'orientation' => 'landscape',
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

            $pdf = Pdf::loadView('CenterUser.SubViews.Report.pdf.stock_distribution_report', compact('template'), [], $options);
            return $pdf->stream('stock_distribution_report.pdf');
        }

        $branches = $this->availableBranches();
        $statuses = [
            StockOrder::STATUS_ORDERED,
            StockOrder::STATUS_RECEIVED,
            StockOrder::STATUS_RECEPTION_RECEIVE,
        ];

        return view('CenterUser.SubViews.Report.stock_distribution_report', compact(
            'template',
            'branches',
            'selected_branch',
            'startDate',
            'endDate',
            'status',
            'statuses',
            'kpis',
            'request'
        ));
    }

    private function buildKpis(?int $branchId): array
    {
        $isBranchScoped = (int) get_user_role() !== 1 || $branchId !== null;

        // Distinct products with stock_quantity > 0 in product_branches (scoped by branch when locked/filtered).
        $totalProducts = (int) ProductBranch::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('stock_quantity', '>', 0)
            ->distinct()
            ->count('product_id');

        $mainQtyByProduct = collect();
        if (!$isBranchScoped) {
            $mainQtyByProduct = MainStock::query()
                ->selectRaw('product_id, SUM(quantity) as main_qty')
                ->groupBy('product_id')
                ->pluck('main_qty', 'product_id');
        }

        $branchQtyQuery = ProductBranch::query()
            ->selectRaw('product_id, SUM(stock_quantity) as branch_qty')
            ->where('stock_quantity', '>', 0)
            ->groupBy('product_id');
        if ($branchId) {
            $branchQtyQuery->where('branch_id', $branchId);
        }
        $branchQtyByProduct = $branchQtyQuery->pluck('branch_qty', 'product_id');

        $productIds = collect($mainQtyByProduct->keys())
            ->merge($branchQtyByProduct->keys())
            ->unique()
            ->values();

        $supplyPrices = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('supply_price', 'id');

        $estimatedValue = 0.0;
        $missingCostCount = 0;
        $missingCostUnits = 0;

        foreach ($productIds as $productId) {
            $mainQty = $isBranchScoped ? 0 : (int) ($mainQtyByProduct[$productId] ?? 0);
            $branchQty = (int) ($branchQtyByProduct[$productId] ?? 0);
            $units = $mainQty + $branchQty;
            if ($units <= 0) {
                continue;
            }

            $price = $supplyPrices[$productId] ?? null;
            if ($price === null || (float) $price <= 0) {
                $missingCostCount++;
                $missingCostUnits += $units;
                continue;
            }

            // Reserved is already inside main quantity — do not add reserved again.
            $estimatedValue += $units * (float) $price;
        }

        $reorderAlerts = MainStock::query()
            ->where('reorder_level', '>', 0)
            ->get()
            ->filter(fn (MainStock $row) => $row->available_quantity <= (int) $row->reorder_level)
            ->count();

        $awaitingPosting = StockOrder::query()
            ->where('status', StockOrder::STATUS_RECEIVED)
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($inner) use ($branchId) {
                    $inner->whereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId))
                        ->orWhere(function ($supplierQ) {
                            $supplierQ->where(function ($st) {
                                $st->whereNull('source_type')
                                    ->orWhere('source_type', '!=', 'main_stock');
                            });
                        });
                });
            })
            ->count();

        return [
            'total_products' => $totalProducts,
            'estimated_stock_value' => round($estimatedValue, 2),
            'missing_cost_products' => $missingCostCount,
            'missing_cost_units' => $missingCostUnits,
            'reorder_alerts' => $reorderAlerts,
            'awaiting_stock_posting' => $awaitingPosting,
        ];
    }

    private function buildProductsRows(?int $branchId, ?string $startDate, ?string $endDate)
    {
        $query = Product::query()
            ->with([
                'translation',
                'brand',
                'category',
                'primarySku',
                'mainStocks',
            ]);

        $query->whereHas('productBranches', function ($q) use ($branchId) {
            $q->where('stock_quantity', '>', 0);
            if ($branchId) {
                $q->where('branch_id', $branchId);
            }
        });

        $applyMovementDates = function ($q) use ($startDate, $endDate) {
            if (!empty($startDate)) {
                $q->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $q->whereDate('created_at', '<=', $endDate);
            }
        };

        $hasDateFilter = !empty($startDate) || !empty($endDate);
        if ($hasDateFilter) {
            // Only products with inventory activity inside the selected range.
            $query->whereHas('inventoryMovements', function ($q) use ($branchId, $applyMovementDates) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                $applyMovementDates($q);
            });
        }

        return $query
            ->withSum([
                'productBranches as branch_stock' => function ($q) use ($branchId) {
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    }
                },
            ], 'stock_quantity')
            ->withSum([
                'inventoryMovements as sold_out' => function ($q) use ($branchId, $applyMovementDates) {
                    $q->where('movement_type', InventoryMovement::TYPE_SALE);
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    }
                    $applyMovementDates($q);
                },
            ], 'quantity')
            ->withSum([
                'inventoryMovements as sold_restored' => function ($q) use ($branchId, $applyMovementDates) {
                    $q->where('movement_type', InventoryMovement::TYPE_SALE_DELETED);
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    }
                    $applyMovementDates($q);
                },
            ], 'quantity')
            ->withSum([
                'inventoryMovements as total_ordered' => function ($q) use ($branchId, $applyMovementDates) {
                    $q->whereIn('movement_type', [
                        InventoryMovement::TYPE_STOCK_ORDER,
                        InventoryMovement::TYPE_PURCHASE,
                        InventoryMovement::TYPE_INITIAL,
                    ])->where('quantity', '>', 0);
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    }
                    $applyMovementDates($q);
                },
            ], 'quantity')
            ->orderBy('products.id', 'DESC')
            ->get()
            ->map(function (Product $product) {
                $mainQty = (int) $product->mainStocks->sum('quantity');
                $reservedQty = (int) $product->mainStocks->sum('reserved_quantity');
                $mainAvailable = max(0, $mainQty - $reservedQty);
                $soldOut = abs((int) ($product->sold_out ?? 0));
                $restored = (int) ($product->sold_restored ?? 0);
                $supplyPrice = (float) ($product->supply_price ?? 0);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'barcode' => $product->barcode,
                    'sku' => $product->primarySku?->sku,
                    'brand' => $product->brand?->name ?? null,
                    'category' => $product->category?->name ?? null,
                    'measure' => trim((string) ($product->measure_amount ?? '') . ' ' . (string) ($product->measure_unit ?? '')),
                    'supply_price' => $supplyPrice,
                    'missing_cost' => $supplyPrice <= 0,
                    'main_stock' => $mainQty,
                    'reserved' => $reservedQty,
                    'main_available' => $mainAvailable,
                    'branch_stock' => (int) ($product->branch_stock ?? 0),
                    'net_sold' => max(0, $soldOut - $restored),
                    'total_ordered' => (int) ($product->total_ordered ?? 0),
                    'show_url' => route('center_user.inventorymovements.show', ['productId' => $product->id]),
                ];
            });
    }

    private function buildStockOrderRows(?int $branchId, ?string $startDate, ?string $endDate, ?string $status, ?string $sourceType)
    {
        $query = StockOrder::query()
            ->with(['items.product.translation', 'branches.translation', 'supplier', 'createdBy'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($sourceType, fn ($q) => $q->where('source_type', $sourceType))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($inner) use ($branchId) {
                    $inner->whereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId))
                        ->orWhere(function ($supplierQ) {
                            $supplierQ->where(function ($st) {
                                $st->whereNull('source_type')
                                    ->orWhere('source_type', '!=', 'main_stock');
                            });
                        });
                });
            })
            ->orderByDesc('id');

        return $query->get()->map(function (StockOrder $order) {
            $branchCount = max(1, $order->branches->count());
            $isTransfer = $order->source_type === 'main_stock';
            $qtyPerBranch = (float) $order->items->sum('order_qty');
            $receivedPerBranch = (float) $order->items->sum(fn ($item) => $item->received_qty ?? 0);

            // main_stock: qty copied to each destination. supplier: no branch multiply.
            $totalBranchAllocation = $isTransfer
                ? $qtyPerBranch * $branchCount
                : $qtyPerBranch;
            $receivedAllocation = $isTransfer
                ? $receivedPerBranch * $branchCount
                : $receivedPerBranch;

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'created_at' => optional($order->created_at)->format('Y-m-d H:i'),
                'source_type' => $order->source_type ?: 'supplier',
                'deliver_from' => $order->deliver_from,
                'supplier' => $order->supplier?->name,
                'destinations' => $order->branches->map(fn ($b) => $b->name)->filter()->values()->all(),
                'products_count' => $order->items->count(),
                'quantity_per_branch' => $qtyPerBranch,
                'total_branch_allocation' => $totalBranchAllocation,
                'received_quantity' => $receivedAllocation,
                'total_cost' => (float) ($order->total_cost ?? 0),
                'expected_at' => optional($order->expected_at)->format('Y-m-d'),
                'received_at' => optional($order->received_at)->format('Y-m-d H:i'),
                'status' => $order->status,
                'created_by' => $order->createdBy?->name,
                'show_url' => route('center_user.stockorders.show', $order->id),
            ];
        });
    }

    private function buildBranchStockRows(?int $branchId): Collection
    {
        $products = Product::query()
            ->with(['translation', 'primarySku', 'mainStocks', 'productBranches.branch.translation'])
            ->when($branchId, fn ($q) => $q->whereHas('productBranches', fn ($pq) => $pq->where('branch_id', $branchId)))
            ->orderBy('products.id', 'DESC')
            ->get();

        $rows = collect();

        foreach ($products as $product) {
            $mainQty = (int) $product->mainStocks->sum('quantity');
            $reservedQty = (int) $product->mainStocks->sum('reserved_quantity');
            $mainAvailable = max(0, $mainQty - $reservedQty);
            $supplyPrice = (float) ($product->supply_price ?? 0);

            $branchRows = $product->productBranches;
            if ($branchId) {
                $branchRows = $branchRows->where('branch_id', (int) $branchId);
            }

            $allBranchesQty = (int) $product->productBranches->sum('stock_quantity');
            $totalInventory = $mainQty + $allBranchesQty;

            if ($branchRows->isEmpty()) {
                $rows->push([
                    'product' => $product->name,
                    'barcode' => $product->barcode,
                    'sku' => $product->primarySku?->sku,
                    'branch' => '—',
                    'branch_qty' => 0,
                    'main_stock' => $mainQty,
                    'reserved' => $reservedQty,
                    'main_available' => $mainAvailable,
                    'total_inventory' => $totalInventory,
                    'branch_stock_value' => 0.0,
                    'total_stock_value' => $supplyPrice > 0 ? round($totalInventory * $supplyPrice, 2) : null,
                    'missing_cost' => $supplyPrice <= 0 && $totalInventory > 0,
                    'show_url' => route('center_user.inventorymovements.show', ['productId' => $product->id]),
                ]);
                continue;
            }

            foreach ($branchRows as $pb) {
                $branchQty = (int) $pb->stock_quantity;
                $rows->push([
                    'product' => $product->name,
                    'barcode' => $product->barcode,
                    'sku' => $product->primarySku?->sku,
                    'branch' => $pb->branch?->name ?? ('#' . $pb->branch_id),
                    'branch_qty' => $branchQty,
                    'main_stock' => $mainQty,
                    'reserved' => $reservedQty,
                    'main_available' => $mainAvailable,
                    'total_inventory' => $totalInventory,
                    'branch_stock_value' => $supplyPrice > 0 ? round($branchQty * $supplyPrice, 2) : null,
                    'total_stock_value' => $supplyPrice > 0 ? round($totalInventory * $supplyPrice, 2) : null,
                    'missing_cost' => $supplyPrice <= 0 && ($branchQty > 0 || $totalInventory > 0),
                    'show_url' => route('center_user.inventorymovements.show', ['productId' => $product->id]),
                ]);
            }
        }

        return $rows;
    }

    private function buildStockDistributionRows(?int $branchId, ?string $startDate, ?string $endDate, ?string $status): Collection
    {
        $orders = StockOrder::query()
            ->with(['items.product.translation', 'branches.translation', 'createdBy'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId));
            })
            ->where('source_type', 'main_stock')
            ->orderByDesc('id')
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $movements = InventoryMovement::query()
            ->where('movement_type', InventoryMovement::TYPE_TRANSFER_IN)
            ->where('reference_type', 'StockOrder')
            ->whereIn('reference_id', $orderIds)
            ->get()
            ->groupBy(fn ($m) => $m->reference_id . ':' . $m->product_id . ':' . $m->branch_id);

        $receiverIds = [];
        foreach ($movements as $group) {
            foreach ($group as $movement) {
                if (preg_match('/center_user:(\d+)/', (string) $movement->notes, $m)) {
                    $receiverIds[] = (int) $m[1];
                }
            }
        }
        $receivers = CenterUser::query()
            ->whereIn('id', array_unique($receiverIds))
            ->pluck('name', 'id');

        $rows = collect();

        foreach ($orders as $order) {
            $destinations = $order->branches;
            if ($branchId) {
                $destinations = $destinations->where('id', (int) $branchId);
            }

            $isPosted = $order->status === StockOrder::STATUS_RECEPTION_RECEIVE;
            $isConfirmed = in_array($order->status, [
                StockOrder::STATUS_RECEIVED,
                StockOrder::STATUS_RECEPTION_RECEIVE,
            ], true);

            foreach ($destinations as $branch) {
                foreach ($order->items as $item) {
                    $requested = (float) $item->order_qty;
                    $confirmed = $item->received_qty !== null ? (float) $item->received_qty : 0.0;
                    $dispatched = $isConfirmed ? $confirmed : 0.0;
                    $received = $isPosted ? $confirmed : 0.0;
                    $outstanding = max(0, $requested - $received);
                    $discrepancy = $dispatched - $received;

                    $key = $order->id . ':' . $item->product_id . ':' . $branch->id;
                    $movement = optional($movements->get($key))->first();
                    $receiverName = null;
                    $receptionDate = null;
                    if ($movement) {
                        $receptionDate = optional($movement->created_at)->format('Y-m-d H:i');
                        if (preg_match('/center_user:(\d+)/', (string) $movement->notes, $m)) {
                            $receiverName = $receivers[(int) $m[1]] ?? ('center_user:' . $m[1]);
                        }
                    } elseif ($isPosted && $order->received_at) {
                        $receptionDate = optional($order->received_at)->format('Y-m-d H:i');
                    }

                    $rows->push([
                        'order_number' => $order->order_number,
                        'status' => $order->status,
                        'branch' => $branch->name,
                        'product' => $item->product?->name ?? ('#' . $item->product_id),
                        'requested_qty' => $requested,
                        'dispatched_qty' => $dispatched,
                        'received_qty' => $received,
                        'outstanding_qty' => $outstanding,
                        'discrepancy' => $discrepancy,
                        'reception_date' => $receptionDate,
                        'receiver' => $receiverName,
                        'show_url' => route('center_user.stockorders.show', $order->id),
                    ]);
                }
            }
        }

        return $rows;
    }

    private function resolveBranchId(Request $request): ?int
    {
        if ((int) get_user_role() !== 1) {
            $locked = auth('center_user')->user()?->branch_id;
            return $locked ? (int) $locked : null;
        }

        $branchId = $request->get('branch_id');
        return $branchId !== null && $branchId !== '' ? (int) $branchId : null;
    }

    private function availableBranches()
    {
        $query = Branch::query()->with('translation')->orderBy('id');
        if ((int) get_user_role() !== 1) {
            $branchId = auth('center_user')->user()?->branch_id;
            $query->where('id', $branchId ?: 0);
        }

        return $query->get();
    }
}
