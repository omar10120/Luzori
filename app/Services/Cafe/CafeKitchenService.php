<?php

namespace App\Services\Cafe;

use App\Models\CafeKitchenStation;
use App\Models\CafeOrder;
use App\Models\CafePreparationTicket;
use App\Models\CafePreparationTicketItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeKitchenService
{
    public function __construct(
        private CafeOrderStateMachine $states,
        private CafeBranchScope $scope
    ) {
    }

    public function createTicketsForOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $order = CafeOrder::query()->with(['items.menuItem.stations', 'items.modifiers'])->lockForUpdate()->findOrFail($orderId);
            $defaultStation = CafeKitchenStation::query()->where('is_active', true)->orderBy('display_order')->first();

            foreach ($order->items as $item) {
                $stations = $item->menuItem?->stations;
                if (!$stations || $stations->isEmpty()) {
                    $stations = collect($defaultStation ? [$defaultStation] : []);
                }

                foreach ($stations as $station) {
                    $ticket = CafePreparationTicket::query()->firstOrCreate(
                        [
                            'cafe_order_id' => $order->id,
                            'station_id' => $station->id,
                        ],
                        [
                            'branch_id' => $order->branch_id,
                            'status' => CafePreparationTicket::STATUS_PENDING,
                        ]
                    );

                    CafePreparationTicketItem::query()->firstOrCreate(
                        [
                            'ticket_id' => $ticket->id,
                            'cafe_order_item_id' => $item->id,
                        ],
                        [
                            'status' => CafePreparationTicketItem::STATUS_PENDING,
                            'quantity' => $item->quantity,
                            'notes' => $item->notes,
                        ]
                    );
                }
            }
        });
    }

    public function board(?int $stationId, int $branchId)
    {
        $this->scope->assertBranch($branchId);

        return CafePreparationTicket::query()
            ->with(['order.items.modifiers', 'items.orderItem.modifiers', 'station'])
            ->where('branch_id', $branchId)
            ->when($stationId, fn ($q) => $q->where('station_id', $stationId))
            ->whereNotIn('status', [CafePreparationTicket::STATUS_COMPLETED, CafePreparationTicket::STATUS_CANCELLED])
            ->orderBy('id')
            ->get();
    }

    public function startTicket(int $ticketId): CafePreparationTicket
    {
        return DB::transaction(function () use ($ticketId) {
            $ticket = CafePreparationTicket::query()->lockForUpdate()->findOrFail($ticketId);
            $this->scope->assertBranch((int) $ticket->branch_id);
            $ticket->update([
                'status' => CafePreparationTicket::STATUS_PREPARING,
                'accepted_at' => $ticket->accepted_at ?: now(),
                'started_at' => now(),
            ]);
            $ticket->items()->where('status', CafePreparationTicketItem::STATUS_PENDING)
                ->update(['status' => CafePreparationTicketItem::STATUS_PREPARING]);

            $order = CafeOrder::query()->lockForUpdate()->findOrFail($ticket->cafe_order_id);
            if ($order->status === CafeOrder::STATUS_SUBMITTED) {
                $this->states->transition($order, CafeOrder::STATUS_PREPARING, 'Kitchen started');
            }

            return $ticket->fresh(['items.orderItem', 'order', 'station']);
        });
    }

    public function markTicketReady(int $ticketId): CafePreparationTicket
    {
        return DB::transaction(function () use ($ticketId) {
            $ticket = CafePreparationTicket::query()->lockForUpdate()->findOrFail($ticketId);
            $this->scope->assertBranch((int) $ticket->branch_id);
            $ticket->update([
                'status' => CafePreparationTicket::STATUS_READY,
                'ready_at' => now(),
            ]);
            $ticket->items()->update([
                'status' => CafePreparationTicketItem::STATUS_READY,
                'ready_at' => now(),
            ]);

            $order = CafeOrder::query()->with('tickets')->lockForUpdate()->findOrFail($ticket->cafe_order_id);
            $allReady = $order->tickets->every(fn ($row) => in_array($row->status, [
                CafePreparationTicket::STATUS_READY,
                CafePreparationTicket::STATUS_COMPLETED,
            ], true));

            if ($allReady && in_array($order->status, [CafeOrder::STATUS_SUBMITTED, CafeOrder::STATUS_PREPARING], true)) {
                if ($order->status === CafeOrder::STATUS_SUBMITTED) {
                    $this->states->transition($order, CafeOrder::STATUS_PREPARING, 'Kitchen ready');
                    $order = $order->fresh();
                }
                $this->states->transition($order, CafeOrder::STATUS_READY, 'All stations ready');
            }

            return $ticket->fresh(['items.orderItem', 'order', 'station']);
        });
    }

    public function completeOrder(int $orderId): CafeOrder
    {
        return DB::transaction(function () use ($orderId) {
            $order = CafeOrder::query()->lockForUpdate()->findOrFail($orderId);
            $this->scope->assertBranch((int) $order->branch_id);
            if ($order->status !== CafeOrder::STATUS_READY) {
                throw new RuntimeException(__('field.cafe_order_not_ready'));
            }
            $order->tickets()->update(['status' => CafePreparationTicket::STATUS_COMPLETED]);

            return $this->states->transition($order, CafeOrder::STATUS_COMPLETED, 'Order completed');
        });
    }

    public function remakeItem(int $ticketItemId): CafePreparationTicketItem
    {
        $item = CafePreparationTicketItem::query()->with('ticket')->findOrFail($ticketItemId);
        $this->scope->assertBranch((int) $item->ticket->branch_id);
        $item->update([
            'status' => CafePreparationTicketItem::STATUS_PENDING,
            'remake_count' => (int) $item->remake_count + 1,
            'ready_at' => null,
        ]);
        $item->ticket->update(['status' => CafePreparationTicket::STATUS_PREPARING]);

        return $item->fresh();
    }
}
