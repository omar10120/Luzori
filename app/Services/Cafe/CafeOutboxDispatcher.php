<?php

namespace App\Services\Cafe;

use App\Models\CafeEventOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CafeOutboxDispatcher
{
    public function __construct(private CafeKitchenService $kitchen)
    {
    }

    public function enqueue(string $eventType, int $aggregateId, array $payload, string $dedupeKey): CafeEventOutbox
    {
        return CafeEventOutbox::query()->firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'event_type' => $eventType,
                'aggregate_id' => $aggregateId,
                'payload' => $payload,
                'status' => CafeEventOutbox::STATUS_PENDING,
                'attempts' => 0,
            ]
        );
    }

    public function dispatchPending(int $limit = 20, ?int $branchId = null): int
    {
        $processed = 0;
        $query = CafeEventOutbox::query()
            ->where('status', CafeEventOutbox::STATUS_PENDING)
            ->orderBy('id')
            ->limit($limit);

        foreach ($query->pluck('id') as $id) {
            if ($this->dispatchOne((int) $id, $branchId)) {
                $processed++;
            }
        }

        return $processed;
    }

    public function retry(int $id): CafeEventOutbox
    {
        $row = CafeEventOutbox::query()->findOrFail($id);
        $row->update([
            'status' => CafeEventOutbox::STATUS_PENDING,
            'last_error' => null,
        ]);
        $this->dispatchOne($row->id);

        return $row->fresh();
    }

    private function dispatchOne(int $id, ?int $branchId = null): bool
    {
        return DB::transaction(function () use ($id, $branchId) {
            $row = CafeEventOutbox::query()->lockForUpdate()->find($id);
            if (!$row || $row->status !== CafeEventOutbox::STATUS_PENDING) {
                return false;
            }

            try {
                if ($row->event_type === CafeEventOutbox::EVENT_KITCHEN_TICKETS_CREATE) {
                    $orderBranch = (int) ($row->payload['branch_id'] ?? 0);
                    if ($branchId && $orderBranch && $orderBranch !== $branchId) {
                        return false;
                    }
                    $this->kitchen->createTicketsForOrder((int) $row->aggregate_id);
                }

                $row->update([
                    'status' => CafeEventOutbox::STATUS_PROCESSED,
                    'processed_at' => now(),
                    'last_error' => null,
                ]);

                return true;
            } catch (\Throwable $e) {
                $attempts = (int) $row->attempts + 1;
                $row->update([
                    'attempts' => $attempts,
                    'last_error' => $e->getMessage(),
                    'status' => $attempts >= 10 ? CafeEventOutbox::STATUS_FAILED : CafeEventOutbox::STATUS_PENDING,
                ]);
                Log::error('Cafe outbox failed: ' . $e->getMessage(), ['outbox_id' => $row->id]);

                return false;
            }
        });
    }
}
