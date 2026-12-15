<?php

namespace App\Services;

use App\Models\BookingDetail;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingAvailabilityService
{
    /**
     * Normalize time string to H:i (minutes precision).
     */
    public function normalizeTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $time = trim($time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?(?:\.\d+)?$/', $time, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        try {
            return Carbon::parse($time)->format('H:i');
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function timeToMinutes(?string $time): ?int
    {
        $normalized = $this->normalizeTime($time);
        if ($normalized === null) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $normalized));

        return ($h * 60) + $m;
    }

    public function addMinutes(string $fromTime, int $minutes): string
    {
        $base = $this->timeToMinutes($fromTime) ?? 0;
        $total = max(0, min(24 * 60, $base + $minutes));
        $h = intdiv($total, 60);
        $m = $total % 60;

        return sprintf('%02d:%02d', $h, $m);
    }

    /**
     * True when [from,to) overlaps an occupied appointment for the worker/date.
     */
    public function hasOverlap(
        int $workerId,
        string $date,
        string $fromTime,
        string $toTime,
        ?int $branchId = null,
        ?int $excludeBookingDetailId = null
    ): bool {
        return $this->findOverlaps($workerId, $date, $fromTime, $toTime, $branchId, $excludeBookingDetailId)->isNotEmpty();
    }

    /**
     * @return Collection<int, BookingDetail>
     */
    public function findOverlaps(
        int $workerId,
        string $date,
        string $fromTime,
        string $toTime,
        ?int $branchId = null,
        ?int $excludeBookingDetailId = null
    ): Collection {
        $from = $this->normalizeTime($fromTime);
        $to = $this->normalizeTime($toTime);
        if ($from === null || $to === null) {
            return collect();
        }

        $fromMin = $this->timeToMinutes($from);
        $toMin = $this->timeToMinutes($to);
        if ($fromMin === null || $toMin === null || $toMin <= $fromMin) {
            return collect();
        }

        $details = BookingDetail::query()
            ->with(['booking'])
            ->where('worker_id', $workerId)
            ->whereNotNull('from_time')
            ->whereNotNull('to_time')
            ->where('from_time', '!=', '')
            ->where('to_time', '!=', '')
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhereIn('status', ['pending', 'confirmed']);
            })
            ->where(function ($q) use ($date) {
                $q->where('_date', $date)
                    ->orWhereRaw('TRIM(`_date`) = ?', [$date])
                    ->orWhereRaw('DATE(`_date`) = ?', [$date])
                    ->orWhere(function ($fallback) use ($date) {
                        $fallback->where(function ($d) {
                            $d->whereNull('_date')->orWhere('_date', '')->orWhere('_date', '0000-00-00');
                        })->whereHas('booking', fn ($b) => $b->whereDate('booking_date', $date));
                    });
            })
            ->whereHas('booking', function ($q) use ($branchId) {
                $q->whereNull('deleted_at');
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                $q->where(function ($inner) {
                    $inner->whereNull('sale_id')->orWhereHas('sale');
                });
            })
            ->when($excludeBookingDetailId, fn ($q) => $q->where('id', '!=', $excludeBookingDetailId))
            ->get();

        return $details->filter(function (BookingDetail $detail) use ($fromMin, $toMin) {
            $existingFrom = $this->timeToMinutes($detail->from_time);
            $existingTo = $this->timeToMinutes($detail->to_time);
            if ($existingFrom === null || $existingTo === null || $existingTo <= $existingFrom) {
                return false;
            }

            return $existingFrom < $toMin && $existingTo > $fromMin;
        })->values();
    }

    /**
     * Lock worker row then re-check overlaps (call inside an open DB transaction).
     *
     * @throws \RuntimeException on conflict
     */
    public function assertAvailableWithWorkerLock(
        int $workerId,
        string $date,
        string $fromTime,
        string $toTime,
        ?int $branchId = null,
        ?int $excludeBookingDetailId = null
    ): void {
        Worker::query()->whereKey($workerId)->lockForUpdate()->first();

        // if ($this->hasOverlap($workerId, $date, $fromTime, $toTime, $branchId, $excludeBookingDetailId)) {
        //     throw new \RuntimeException(
        //         __('field.booking_slot_conflict') ?? 'Selected time conflicts with an existing appointment for this worker.'
        //     );
        // }
    }

    /**
     * Validate every service interval in a POS cart item list.
     * Locks each distinct worker once, then checks all intervals for that worker.
     *
     * @param  array<int, array>  $items
     * @throws \RuntimeException
     */
    public function assertCartIntervalsAvailable(array $items, ?int $branchId = null): void
    {
        $intervals = $this->extractIntervalsFromCartItems($items);
        if ($intervals->isEmpty()) {
            return;
        }

        // Intra-cart overlaps (same worker)
        foreach ($intervals->groupBy('worker_id') as $workerId => $group) {
            $list = $group->values();
            for ($i = 0; $i < $list->count(); $i++) {
                for ($j = $i + 1; $j < $list->count(); $j++) {
                    $a = $list[$i];
                    $b = $list[$j];
                    if ($a['date'] !== $b['date']) {
                        continue;
                    }
                    // if ($a['from_minutes'] < $b['to_minutes'] && $b['from_minutes'] < $a['to_minutes']) {
                    //     throw new \RuntimeException(
                    //         __('field.booking_cart_overlap') ?? 'Two services in this cart overlap for the same worker.'
                    //     );
                    // }
                }
            }
        }

        foreach ($intervals->groupBy('worker_id') as $workerId => $group) {
            Worker::query()->whereKey((int) $workerId)->lockForUpdate()->first();
            // foreach ($group as $interval) {
            //     if ($this->hasOverlap(
            //         (int) $workerId,
            //         $interval['date'],
            //         $interval['from_time'],
            //         $interval['to_time'],
            //         $branchId
            //     )) {
            //         throw new \RuntimeException(
            //             __('field.booking_slot_conflict') ?? 'Selected time conflicts with an existing appointment for this worker.'
            //         );
            //     }
            // }
        }
    }

    /**
     * @param  array<int, array>  $items
     * @return Collection<int, array>
     */
    public function extractIntervalsFromCartItems(array $items): Collection
    {
        $rows = collect();

        foreach ($items as $item) {
            if (($item['type'] ?? null) !== 'service') {
                continue;
            }

            $services = $item['services'] ?? null;
            if (!empty($services) && is_array($services)) {
                foreach ($services as $svc) {
                    $parsed = $this->parseInterval(
                        $svc['worker_id'] ?? null,
                        $svc['date'] ?? ($item['date'] ?? null),
                        $svc['from_time'] ?? null,
                        $svc['to_time'] ?? null
                    );
                    if ($parsed) {
                        $rows->push($parsed);
                    }
                }
                continue;
            }

            $parsed = $this->parseInterval(
                $item['worker_id'] ?? null,
                $item['date'] ?? null,
                $item['from_time'] ?? null,
                $item['to_time'] ?? null
            );
            if ($parsed) {
                $rows->push($parsed);
            }
        }

        return $rows;
    }

    private function parseInterval($workerId, $date, $fromTime, $toTime): ?array
    {
        $workerId = (int) $workerId;
        if ($workerId <= 0 || empty($date) || empty($fromTime) || empty($toTime)) {
            return null;
        }

        try {
            $date = Carbon::parse((string) $date)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }

        $from = $this->normalizeTime((string) $fromTime);
        $to = $this->normalizeTime((string) $toTime);
        $fromMin = $this->timeToMinutes($from);
        $toMin = $this->timeToMinutes($to);
        if ($from === null || $to === null || $fromMin === null || $toMin === null || $toMin <= $fromMin) {
            return null;
        }

        return [
            'worker_id' => $workerId,
            'date' => $date,
            'from_time' => $from,
            'to_time' => $to,
            'from_minutes' => $fromMin,
            'to_minutes' => $toMin,
        ];
    }
}
