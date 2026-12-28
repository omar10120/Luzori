<?php

namespace App\Services\Cafe;

use App\Models\CafeOrder;
use App\Models\CafeOrderStatusHistory;
use RuntimeException;

class CafeOrderStateMachine
{
    public const TRANSITIONS = [
        CafeOrder::STATUS_DRAFT => [
            CafeOrder::STATUS_RESERVED,
            CafeOrder::STATUS_CANCELLED,
        ],
        CafeOrder::STATUS_RESERVED => [
            CafeOrder::STATUS_PAYMENT_PENDING,
            CafeOrder::STATUS_DRAFT,
            CafeOrder::STATUS_CANCELLED,
        ],
        CafeOrder::STATUS_PAYMENT_PENDING => [
            CafeOrder::STATUS_PAID,
            CafeOrder::STATUS_RESERVED,
            CafeOrder::STATUS_DRAFT,
            CafeOrder::STATUS_CANCELLED,
        ],
        CafeOrder::STATUS_PAID => [
            CafeOrder::STATUS_SUBMITTED,
            CafeOrder::STATUS_REFUND_PENDING,
        ],
        CafeOrder::STATUS_SUBMITTED => [
            CafeOrder::STATUS_PREPARING,
            CafeOrder::STATUS_READY,
            CafeOrder::STATUS_REFUND_PENDING,
            CafeOrder::STATUS_CANCELLED,
        ],
        CafeOrder::STATUS_PREPARING => [
            CafeOrder::STATUS_READY,
            CafeOrder::STATUS_REFUND_PENDING,
        ],
        CafeOrder::STATUS_READY => [
            CafeOrder::STATUS_COMPLETED,
            CafeOrder::STATUS_REFUND_PENDING,
        ],
        CafeOrder::STATUS_COMPLETED => [
            CafeOrder::STATUS_REFUND_PENDING,
        ],
        CafeOrder::STATUS_REFUND_PENDING => [
            CafeOrder::STATUS_REFUNDED,
            CafeOrder::STATUS_SUBMITTED,
            CafeOrder::STATUS_PREPARING,
            CafeOrder::STATUS_READY,
            CafeOrder::STATUS_COMPLETED,
        ],
    ];

    public function transition(CafeOrder $order, string $to, ?string $note = null, ?int $actorId = null): CafeOrder
    {
        $from = (string) $order->status;
        if ($from === $to) {
            return $order;
        }

        $allowed = self::TRANSITIONS[$from] ?? [];
        if (!in_array($to, $allowed, true)) {
            throw new RuntimeException(__('field.cafe_invalid_status_transition', [
                'from' => $from,
                'to' => $to,
            ]));
        }

        $order->status = $to;
        $order->save();

        CafeOrderStatusHistory::query()->create([
            'cafe_order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => $actorId ?? auth('center_user')->id(),
            'note' => $note,
        ]);

        return $order->fresh();
    }
}
