<?php

namespace App\Services\Cafe;

use App\Models\CafeOrder;
use App\Models\CafeOrderPayment;
use App\Models\CafePreparationTicketItem;
use App\Models\CafeRefund;
use App\Models\CafeStockReservation;
use App\Models\Setting;
use App\Services\BranchInventoryService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeRefundService
{
    public function __construct(
        private CafeBranchScope $scope,
        private CafeOrderStateMachine $states,
        private BranchInventoryService $inventory
    ) {
    }

    public function refund(CafeOrder $order, array $data): CafeRefund
    {
        return DB::transaction(function () use ($order, $data) {
            $order = CafeOrder::query()->with(['items', 'payments', 'recipeSnapshots'])->lockForUpdate()->findOrFail($order->id);
            $this->scope->assertBranch((int) $order->branch_id);

            if (!in_array($order->payment_status, [CafeOrder::PAYMENT_PAID, CafeOrder::PAYMENT_PARTIALLY_REFUNDED], true)) {
                throw new RuntimeException(__('field.cafe_refund_unpaid'));
            }

            $user = auth('center_user')->user();
            $requiresApproval = (string) Setting::query()->where('key', 'cafe_refund_requires_approval')->value('value') === '1';
            $canRefund = $user?->can('REFUND_CAFE_ORDERS', 'center_api');
            if (!$canRefund) {
                throw new RuntimeException(__('field.cafe_refund_forbidden'));
            }

            $type = ($data['type'] ?? CafeRefund::TYPE_FULL) === CafeRefund::TYPE_PARTIAL
                ? CafeRefund::TYPE_PARTIAL
                : CafeRefund::TYPE_FULL;

            $lineIds = $type === CafeRefund::TYPE_FULL
                ? $order->items->pluck('id')->all()
                : array_map('intval', $data['item_ids'] ?? []);

            if (empty($lineIds)) {
                throw new RuntimeException(__('field.cafe_refund_items_required'));
            }

            $amount = 0;
            $lines = $order->items->whereIn('id', $lineIds);
            foreach ($lines as $line) {
                $amount += (float) $line->line_total;
            }
            $amount = round($amount, 2);

            $refund = CafeRefund::query()->create([
                'cafe_order_id' => $order->id,
                'sale_id' => $order->sale_id,
                'type' => $type,
                'status' => $requiresApproval ? CafeRefund::STATUS_PENDING : CafeRefund::STATUS_APPROVED,
                'amount' => $amount,
                'requested_by' => $user?->id,
                'reason' => $data['reason'] ?? null,
            ]);

            foreach ($lines as $line) {
                $decision = $this->inventoryDecision($line->id);
                $refund->items()->create([
                    'cafe_order_item_id' => $line->id,
                    'quantity' => $line->quantity,
                    'amount' => $line->line_total,
                    'inventory_decision' => $decision,
                ]);
            }

            $remaining = $amount;
            foreach ($order->payments()->where('status', CafeOrderPayment::STATUS_CONFIRMED)->get() as $payment) {
                if ($remaining <= 0) {
                    break;
                }
                $chunk = min($remaining, (float) $payment->amount);
                $refund->payments()->create([
                    'cafe_order_payment_id' => $payment->id,
                    'amount' => $chunk,
                    'confirmation_reference' => $data['confirmation_reference'] ?? null,
                    'status' => 'confirmed',
                ]);
                $remaining = round($remaining - $chunk, 2);
            }

            if ($requiresApproval) {
                if ($type === CafeRefund::TYPE_FULL && $order->status !== CafeOrder::STATUS_REFUND_PENDING) {
                    $this->states->transition($order, CafeOrder::STATUS_REFUND_PENDING, 'Refund requested');
                }
                return $refund->fresh(['items', 'payments']);
            }

            return $this->approve($refund, $user?->id);
        });
    }

    public function approve(CafeRefund $refund, ?int $approverId = null): CafeRefund
    {
        return DB::transaction(function () use ($refund, $approverId) {
            $refund = CafeRefund::query()->with(['items.orderItem', 'order'])->lockForUpdate()->findOrFail($refund->id);
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($refund->cafe_order_id);
            $decisions = [];

            foreach ($refund->items as $item) {
                $decision = $item->inventory_decision ?: $this->inventoryDecision((int) $item->cafe_order_item_id);
                if ($decision === CafeRefund::INVENTORY_RESTORED) {
                    $this->restoreLine($order, (int) $item->cafe_order_item_id, $refund);
                }
                $item->update(['inventory_decision' => $decision]);
                $decisions[] = $decision;
            }

            $refund->update([
                'status' => CafeRefund::STATUS_APPROVED,
                'approved_by' => $approverId ?? auth('center_user')->id(),
                'approved_at' => now(),
                'inventory_decision' => in_array(CafeRefund::INVENTORY_RESTORED, $decisions, true)
                    ? (in_array(CafeRefund::INVENTORY_NOT_RESTORED, $decisions, true) ? 'mixed' : CafeRefund::INVENTORY_RESTORED)
                    : CafeRefund::INVENTORY_NOT_RESTORED,
            ]);

            if ($refund->type === CafeRefund::TYPE_FULL) {
                $order->payment_status = CafeOrder::PAYMENT_REFUNDED;
                $order->save();
                if ($order->status !== CafeOrder::STATUS_REFUND_PENDING) {
                    $this->states->transition($order, CafeOrder::STATUS_REFUND_PENDING, 'Full refund');
                    $order = $order->fresh();
                }
                $this->states->transition($order, CafeOrder::STATUS_REFUNDED, 'Refund approved');
            } else {
                $order->payment_status = CafeOrder::PAYMENT_PARTIALLY_REFUNDED;
                $order->save();
            }

            $order->payments()->where('status', CafeOrderPayment::STATUS_CONFIRMED)
                ->when($refund->type === CafeRefund::TYPE_FULL, fn ($q) => $q->update(['status' => CafeOrderPayment::STATUS_REFUNDED]));

            return $refund->fresh(['items', 'payments']);
        });
    }

    private function inventoryDecision(int $orderItemId): string
    {
        $started = CafePreparationTicketItem::query()
            ->where('cafe_order_item_id', $orderItemId)
            ->whereIn('status', [
                CafePreparationTicketItem::STATUS_PREPARING,
                CafePreparationTicketItem::STATUS_READY,
            ])
            ->exists();

        return $started ? CafeRefund::INVENTORY_NOT_RESTORED : CafeRefund::INVENTORY_RESTORED;
    }

    private function restoreLine(CafeOrder $order, int $orderItemId, CafeRefund $refund): void
    {
        $reservations = CafeStockReservation::query()
            ->where('cafe_order_item_id', $orderItemId)
            ->where('status', CafeStockReservation::STATUS_CONSUMED)
            ->get();

        foreach ($reservations as $reservation) {
            $this->inventory->restore(
                (int) $reservation->product_id,
                (int) $reservation->branch_id,
                (float) $reservation->quantity,
                $refund,
                'Cafe refund #' . $refund->id
            );
            $reservation->update(['status' => CafeStockReservation::STATUS_RELEASED]);
        }
    }
}
