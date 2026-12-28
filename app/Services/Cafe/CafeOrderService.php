<?php

namespace App\Services\Cafe;

use App\Models\CafeBranchMenuSetting;
use App\Models\CafeBranchModifierSetting;
use App\Models\CafeBranchVariantSetting;
use App\Models\CafeEventOutbox;
use App\Models\CafeMenuItem;
use App\Models\CafeMenuVariant;
use App\Models\CafeModifier;
use App\Models\CafeOrder;
use App\Models\CafeOrderItem;
use App\Models\CafeOrderPayment;
use App\Models\CafeOrderRecipeSnapshot;
use App\Models\CafeStockReservation;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\BranchInventoryService;
use App\Support\CafeQuantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CafeOrderService
{
    public function __construct(
        private CafeBranchScope $scope,
        private CafeMenuService $menu,
        private CafeRecipeResolver $recipes,
        private CafeOrderStateMachine $states,
        private BranchInventoryService $inventory,
        private CafeSaleLinker $saleLinker,
        private CafeOutboxDispatcher $outbox
    ) {
    }

    public function createDraft(array $data): CafeOrder
    {
        $branchId = $this->scope->resolveBranchId(isset($data['branch_id']) ? (int) $data['branch_id'] : null);

        $order = CafeOrder::query()->create([
            'order_number' => CafeOrder::nextOrderNumber(),
            'branch_id' => $branchId,
            'customer_id' => $data['customer_id'] ?? null,
            'cashier_id' => auth('center_user')->id(),
            'order_type' => $data['order_type'] ?? CafeOrder::TYPE_TAKEAWAY,
            'status' => CafeOrder::STATUS_DRAFT,
            'payment_status' => CafeOrder::PAYMENT_UNPAID,
            'notes' => $data['notes'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? (string) Str::uuid(),
        ]);

        $order->histories()->create([
            'from_status' => null,
            'to_status' => CafeOrder::STATUS_DRAFT,
            'actor_id' => auth('center_user')->id(),
            'note' => 'Draft created',
        ]);

        return $order;
    }

    public function addLine(CafeOrder $order, array $data): CafeOrder
    {
        return DB::transaction(function () use ($order, $data) {
            $order = $this->lockEditable($order);
            $this->scope->assertBranch((int) $order->branch_id);

            $item = CafeMenuItem::query()->with(['translations', 'variants', 'modifierGroups.modifiers.translations'])->findOrFail((int) $data['menu_item_id']);
            $variant = !empty($data['variant_id'])
                ? CafeMenuVariant::query()->where('menu_item_id', $item->id)->findOrFail((int) $data['variant_id'])
                : null;
            $qty = max(1, (int) ($data['quantity'] ?? 1));
            $modifierIds = array_map('intval', $data['modifier_ids'] ?? []);
            $this->assertModifiers($item, $modifierIds);

            $setting = CafeBranchMenuSetting::query()
                ->where('branch_id', $order->branch_id)
                ->where('menu_item_id', $item->id)
                ->first();
            if (!$this->menu->itemSellable($item, $setting, (int) $order->branch_id)) {
                throw new RuntimeException(__('field.cafe_item_unavailable'));
            }

            $unitPrice = $variant
                ? (float) (CafeBranchVariantSetting::query()->where('branch_id', $order->branch_id)->where('variant_id', $variant->id)->value('selling_price') ?? $variant->price)
                : $this->menu->itemPrice($item, $setting);

            $modifiers = CafeModifier::query()->with('translations')->whereIn('id', $modifierIds)->get();
            $modifierTotal = 0;
            foreach ($modifiers as $modifier) {
                $modPrice = CafeBranchModifierSetting::query()
                    ->where('branch_id', $order->branch_id)
                    ->where('modifier_id', $modifier->id)
                    ->value('selling_price');
                $modifierTotal += (float) ($modPrice ?? $modifier->price);
            }

            $lineUnit = round($unitPrice + $modifierTotal, 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $lineTotal = round(max(0, ($lineUnit * $qty) - $discount), 2);
            $vat = Sale::splitInclusiveVat($lineTotal);

            $resolved = $this->recipes->resolve($item->id, $variant?->id, $modifierIds, $qty);

            $line = CafeOrderItem::query()->create([
                'cafe_order_id' => $order->id,
                'menu_item_id' => $item->id,
                'variant_id' => $variant?->id,
                'recipe_version_id' => $resolved['recipe_version_id'],
                'item_name' => $item->localizedName(),
                'variant_name' => $variant?->code,
                'quantity' => $qty,
                'unit_price' => $lineUnit,
                'discount' => $discount,
                'tax' => $vat['vat'],
                'line_total' => $lineTotal,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($modifiers as $modifier) {
                $modPrice = CafeBranchModifierSetting::query()
                    ->where('branch_id', $order->branch_id)
                    ->where('modifier_id', $modifier->id)
                    ->value('selling_price');
                $line->modifiers()->create([
                    'modifier_id' => $modifier->id,
                    'modifier_name' => $modifier->localizedName(),
                    'price' => (float) ($modPrice ?? $modifier->price),
                    'quantity' => 1,
                ]);
            }

            foreach ($resolved['ingredients'] as $ingredient) {
                CafeOrderRecipeSnapshot::query()->create([
                    'cafe_order_id' => $order->id,
                    'cafe_order_item_id' => $line->id,
                    'product_id' => $ingredient['product_id'],
                    'stock_unit' => $ingredient['stock_unit'],
                    'quantity' => $ingredient['quantity'],
                    'conversion_factor' => $ingredient['conversion_factor'],
                    'source' => $ingredient['source'],
                    'unit_cost' => $ingredient['unit_cost'],
                ]);
            }

            $this->reprice($order);

            return $order->fresh(['items.modifiers', 'items.recipeSnapshots']);
        });
    }

    public function removeLine(CafeOrder $order, int $lineId): CafeOrder
    {
        return DB::transaction(function () use ($order, $lineId) {
            $order = $this->lockEditable($order);
            $line = $order->items()->whereKey($lineId)->firstOrFail();
            $line->modifiers()->delete();
            $line->recipeSnapshots()->delete();
            $line->delete();
            $this->reprice($order);

            return $order->fresh(['items.modifiers']);
        });
    }

    public function reserve(CafeOrder $order): CafeOrder
    {
        return DB::transaction(function () use ($order) {
            $order = CafeOrder::query()->with(['items.recipeSnapshots'])->lockForUpdate()->findOrFail($order->id);
            $this->scope->assertBranch((int) $order->branch_id);
            if (!in_array($order->status, [CafeOrder::STATUS_DRAFT, CafeOrder::STATUS_RESERVED], true)) {
                throw new RuntimeException(__('field.cafe_order_not_reservable'));
            }
            if ($order->items->isEmpty()) {
                throw new RuntimeException(__('field.cafe_order_empty'));
            }

            $pairs = [];
            foreach ($order->items as $item) {
                foreach ($item->recipeSnapshots as $snapshot) {
                    $pairs[] = [(int) $snapshot->product_id, (int) $order->branch_id];
                }
            }
            $this->inventory->lockBranchRows($pairs);

            foreach ($order->items as $item) {
                foreach ($item->recipeSnapshots as $snapshot) {
                    $existing = CafeStockReservation::query()
                        ->where('cafe_order_item_id', $item->id)
                        ->where('product_id', $snapshot->product_id)
                        ->first();
                    if ($existing && $existing->status === CafeStockReservation::STATUS_ACTIVE) {
                        continue;
                    }

                    $this->inventory->reserve((int) $snapshot->product_id, (int) $order->branch_id, (float) $snapshot->quantity);
                    CafeStockReservation::query()->updateOrCreate(
                        [
                            'cafe_order_item_id' => $item->id,
                            'product_id' => $snapshot->product_id,
                        ],
                        [
                            'cafe_order_id' => $order->id,
                            'branch_id' => $order->branch_id,
                            'quantity' => $snapshot->quantity,
                            'status' => CafeStockReservation::STATUS_ACTIVE,
                            'expires_at' => now()->addMinutes(15),
                        ]
                    );
                }
            }

            if ($order->status === CafeOrder::STATUS_DRAFT) {
                $this->states->transition($order, CafeOrder::STATUS_RESERVED, 'Ingredients reserved');
            }

            return $order->fresh(['items', 'reservations']);
        });
    }

    public function startPayment(CafeOrder $order, array $tenders): CafeOrder
    {
        $order = $this->reserve($order);

        return DB::transaction(function () use ($order, $tenders) {
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($order->status === CafeOrder::STATUS_RESERVED) {
                $this->states->transition($order, CafeOrder::STATUS_PAYMENT_PENDING, 'Payment started');
            }

            $sum = 0;
            foreach ($tenders as $tender) {
                $amount = round((float) ($tender['amount'] ?? 0), 2);
                if ($amount <= 0) {
                    throw new RuntimeException(__('field.cafe_invalid_payment_amount'));
                }
                $sum += $amount;
                $method = !empty($tender['payment_method_id'])
                    ? PaymentMethod::query()->find($tender['payment_method_id'])
                    : null;
                $key = $tender['idempotency_key'] ?? (string) Str::uuid();

                CafeOrderPayment::query()->firstOrCreate(
                    ['idempotency_key' => $key],
                    [
                        'cafe_order_id' => $order->id,
                        'payment_method_id' => $method?->id,
                        'method_name' => $method?->name ?? ($tender['method_name'] ?? 'cash'),
                        'amount' => $amount,
                        'status' => CafeOrderPayment::STATUS_PENDING,
                    ]
                );
            }

            if (round($sum, 2) !== round((float) $order->total, 2)) {
                throw new RuntimeException(__('field.cafe_payment_total_mismatch'));
            }

            $order->payment_status = CafeOrder::PAYMENT_PENDING;
            $order->save();

            return $order->fresh(['payments', 'items']);
        });
    }

    public function confirmPayment(CafeOrder $order, string $idempotencyKey, ?string $reference = null): CafeOrder
    {
        $existing = CafeOrderPayment::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing && $existing->status === CafeOrderPayment::STATUS_CONFIRMED && $existing->order?->sale_id) {
            return $existing->order->fresh(['sale', 'payments', 'items']);
        }

        $order = CafeOrder::query()->with('payments')->findOrFail($order->id);
        if ($order->payment_status === CafeOrder::PAYMENT_PAID && $order->sale_id) {
            throw new RuntimeException(__('field.cafe_order_already_paid'));
        }

        if (in_array($order->status, [CafeOrder::STATUS_CANCELLED], true) || $this->reservationsExpired($order)) {
            return $this->recoverLatePayment($order, $idempotencyKey, $reference);
        }

        return DB::transaction(function () use ($order, $idempotencyKey, $reference) {
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($order->id);
            $payments = $order->payments()->lockForUpdate()->get();
            foreach ($payments as $payment) {
                if ($payment->status === CafeOrderPayment::STATUS_PENDING) {
                    $payment->update([
                        'status' => CafeOrderPayment::STATUS_CONFIRMED,
                        'confirmation_reference' => $reference,
                        'confirmed_at' => now(),
                    ]);
                }
            }

            $confirmed = (float) $order->payments()->where('status', CafeOrderPayment::STATUS_CONFIRMED)->sum('amount');
            if (round($confirmed, 2) < round((float) $order->total, 2)) {
                throw new RuntimeException(__('field.cafe_payment_incomplete'));
            }

            $sale = $this->saleLinker->createForPaidOrder($order->fresh());
            $order->payment_status = CafeOrder::PAYMENT_PAID;
            $order->save();

            if ($order->status === CafeOrder::STATUS_PAYMENT_PENDING) {
                $this->states->transition($order, CafeOrder::STATUS_PAID, 'Payment confirmed');
            } elseif ($order->status === CafeOrder::STATUS_RESERVED) {
                $this->states->transition($order, CafeOrder::STATUS_PAYMENT_PENDING, 'Payment recovered');
                $this->states->transition($order->fresh(), CafeOrder::STATUS_PAID, 'Payment confirmed');
            }

            return $order->fresh(['sale', 'payments', 'items']);
        });

        $order = $order->fresh();
        try {
            $this->consumeAndSubmit($order);
        } catch (\Throwable $e) {
            $order->processing_status = 'recovery_required';
            $order->save();
        }

        return $order->fresh(['sale', 'payments', 'items', 'tickets']);
    }

    public function failPayment(CafeOrder $order, string $idempotencyKey): CafeOrder
    {
        return DB::transaction(function () use ($order, $idempotencyKey) {
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $order->payments()->where('idempotency_key', $idempotencyKey)->first();
            if ($payment && $payment->status === CafeOrderPayment::STATUS_PENDING) {
                $payment->update(['status' => CafeOrderPayment::STATUS_FAILED]);
            }
            if ($order->status === CafeOrder::STATUS_PAYMENT_PENDING) {
                $this->states->transition($order, CafeOrder::STATUS_RESERVED, 'Payment failed');
            }
            $order->payment_status = CafeOrder::PAYMENT_UNPAID;
            $order->save();

            return $order->fresh(['payments']);
        });
    }

    public function cancel(CafeOrder $order, ?string $reason = null): CafeOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            $order = CafeOrder::query()->with('reservations')->lockForUpdate()->findOrFail($order->id);
            $this->scope->assertBranch((int) $order->branch_id);

            if (in_array($order->status, [CafeOrder::STATUS_DRAFT, CafeOrder::STATUS_RESERVED, CafeOrder::STATUS_PAYMENT_PENDING], true)) {
                $this->releaseReservations($order, CafeStockReservation::STATUS_RELEASED);
                return $this->states->transition($order, CafeOrder::STATUS_CANCELLED, $reason ?: 'Cancelled before payment');
            }

            throw new RuntimeException(__('field.cafe_cancel_requires_refund'));
        });
    }

    public function recoverPaidOrder(CafeOrder $order): CafeOrder
    {
        if ($order->status !== CafeOrder::STATUS_PAID && $order->processing_status !== 'recovery_required') {
            return $order;
        }

        try {
            $this->consumeAndSubmit($order);
            $order->processing_status = null;
            $order->save();
        } catch (\Throwable $e) {
            $order->processing_status = 'recovery_required';
            $order->save();
        }

        return $order->fresh();
    }

    public function releaseExpiredReservations(): int
    {
        $count = 0;
        $orders = CafeOrder::query()
            ->whereIn('status', [CafeOrder::STATUS_DRAFT, CafeOrder::STATUS_RESERVED, CafeOrder::STATUS_PAYMENT_PENDING])
            ->whereHas('reservations', function ($q) {
                $q->where('status', CafeStockReservation::STATUS_ACTIVE)
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now());
            })
            ->get();

        foreach ($orders as $order) {
            DB::transaction(function () use ($order, &$count) {
                $locked = CafeOrder::query()->lockForUpdate()->find($order->id);
                if (!$locked) {
                    return;
                }
                $this->releaseReservations($locked, CafeStockReservation::STATUS_EXPIRED);
                if ($locked->status !== CafeOrder::STATUS_CANCELLED) {
                    $this->states->transition($locked, CafeOrder::STATUS_CANCELLED, 'Reservation expired');
                }
                $count++;
            });
        }

        return $count;
    }

    public function consumeAndSubmit(CafeOrder $order): CafeOrder
    {
        $order = DB::transaction(function () use ($order) {
            $order = CafeOrder::query()->with('reservations')->lockForUpdate()->findOrFail($order->id);
            foreach ($order->reservations as $reservation) {
                if ($reservation->status !== CafeStockReservation::STATUS_ACTIVE) {
                    continue;
                }
                $this->inventory->consume(
                    (int) $reservation->product_id,
                    (int) $reservation->branch_id,
                    (float) $reservation->quantity,
                    $order,
                    'Cafe order ' . $order->order_number
                );
                $reservation->update(['status' => CafeStockReservation::STATUS_CONSUMED]);
            }

            if ($order->status === CafeOrder::STATUS_PAID) {
                $this->states->transition($order, CafeOrder::STATUS_SUBMITTED, 'Stock consumed');
            }

            $this->outbox->enqueue(
                CafeEventOutbox::EVENT_KITCHEN_TICKETS_CREATE,
                (int) $order->id,
                ['order_id' => $order->id, 'branch_id' => $order->branch_id],
                'kitchen.tickets:' . $order->id
            );

            return $order->fresh(['reservations']);
        });

        try {
            $this->outbox->dispatchPending();
        } catch (\Throwable $e) {
            report($e);
        }

        return $order->fresh(['tickets', 'reservations']);
    }

    private function recoverLatePayment(CafeOrder $order, string $idempotencyKey, ?string $reference): CafeOrder
    {
        try {
            if ($order->status === CafeOrder::STATUS_CANCELLED) {
                $order->status = CafeOrder::STATUS_DRAFT;
                $order->save();
            }
            $this->reserve($order->fresh());
        } catch (\Throwable $e) {
            $order->processing_status = 'recovery_required';
            $order->payment_status = CafeOrder::PAYMENT_PENDING;
            $order->save();
            throw new RuntimeException(__('field.cafe_late_payment_recovery'));
        }

        $order = $order->fresh();
        if ($order->status === CafeOrder::STATUS_RESERVED) {
            $this->states->transition($order, CafeOrder::STATUS_PAYMENT_PENDING, 'Late payment recovery');
        }

        return $this->confirmPayment($order->fresh(), $idempotencyKey, $reference);
    }

    private function reservationsExpired(CafeOrder $order): bool
    {
        return $order->reservations()
            ->where('status', CafeStockReservation::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->exists();
    }

    public function releaseReservations(CafeOrder $order, string $status): void
    {
        foreach ($order->reservations()->where('status', CafeStockReservation::STATUS_ACTIVE)->get() as $reservation) {
            $this->inventory->release((int) $reservation->product_id, (int) $reservation->branch_id, (float) $reservation->quantity);
            $reservation->update(['status' => $status]);
        }
    }

    private function lockEditable(CafeOrder $order): CafeOrder
    {
        $order = CafeOrder::query()->lockForUpdate()->findOrFail($order->id);
        if (!$order->isEditable() && $order->status !== CafeOrder::STATUS_DRAFT) {
            if ($order->status === CafeOrder::STATUS_RESERVED) {
                $this->releaseReservations($order, CafeStockReservation::STATUS_RELEASED);
                $this->states->transition($order, CafeOrder::STATUS_DRAFT, 'Returned to draft for edit');
                $order = $order->fresh();
            } else {
                throw new RuntimeException(__('field.cafe_order_not_editable'));
            }
        }

        return $order;
    }

    private function reprice(CafeOrder $order): void
    {
        $order->load('items');
        $total = round((float) $order->items->sum('line_total'), 2);
        $discount = round((float) $order->items->sum('discount'), 2);
        $vat = Sale::splitInclusiveVat($total);
        $order->update([
            'subtotal' => $vat['subtotal'],
            'discount_total' => $discount,
            'tax' => $vat['vat'],
            'total' => $vat['inclusive'],
        ]);
    }

    private function assertModifiers(CafeMenuItem $item, array $modifierIds): void
    {
        foreach ($item->modifierGroups as $group) {
            $selected = $group->modifiers->whereIn('id', $modifierIds)->count();
            if ($group->is_required && $selected < max(1, (int) $group->min_select)) {
                throw new RuntimeException(__('field.cafe_modifier_required'));
            }
            if ($selected < (int) $group->min_select || $selected > (int) $group->max_select) {
                throw new RuntimeException(__('field.cafe_modifier_selection_invalid'));
            }
        }
    }
}
