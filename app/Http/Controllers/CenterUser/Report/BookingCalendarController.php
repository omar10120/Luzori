<?php

namespace App\Http\Controllers\CenterUser\Report;

use App\Datatables\CenterUser\SalesDataTable;
use App\Http\Controllers\Controller;
use App\Models\BookingDetail;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\Worker;
use App\Services\BookingAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class BookingCalendarController extends Controller
{
    private const PERMISSION = 'VIEW_BOOKING_CALENDAR';
    private const DEFAULT_OPEN = '08:00';
    private const DEFAULT_CLOSE = '22:00';
    private const PX_PER_MINUTE = 1.6;

    public function index(Request $request)
    {
        $this->authorizeCalendar();

        $branchId = $this->resolveBranchId($request);
        $date = $this->resolveDate($request->get('date'));
        $branches = $this->availableBranches();
        $isMain = (int) get_user_role() === 1;
        $lockedBranchId = $isMain ? null : (auth('center_user')->user()?->branch_id);
        $workers = $this->buildWorkerColumns($branchId, collect(), []);
        $user = auth('center_user')->user();
        $canUpdateBookings = (bool) $user?->can('UPDATE_BOOKINGS', 'center_api');
        $canCreateSales = (bool) $user?->can('CREATE_SALES', 'center_api');

        return view('CenterUser.SubViews.Report.bookings_calendar', [
            'branches' => $branches,
            'selected_branch' => $branchId,
            'selected_date' => $date,
            'isMain' => $isMain,
            'lockedBranchId' => $lockedBranchId,
            'initialWorkers' => $workers->values()->all(),
            'canUpdateBookings' => $canUpdateBookings,
            'canCreateSales' => $canCreateSales,
            'confirmUrl' => route('center_user.bookings.confirm'),
            'rejectUrl' => route('center_user.bookings.reject'),
            'eventsUrl' => route('center_user.reports.bookings-calendar.events'),
            'workersUrl' => route('center_user.reports.bookings-calendar.workers'),
            'detailUrlTemplate' => route('center_user.reports.bookings-calendar.detail', ['id' => '__ID__']),
            'salePanelUrlTemplate' => route('center_user.reports.bookings-calendar.sale-panel', ['saleId' => '__ID__']),
            'checkSlotUrl' => route('center_user.reports.bookings-calendar.check-slot'),
            'startSaleUrl' => route('center_user.reports.bookings-calendar.start-sale'),
            'salesCartUrl' => route('center_user.sales.cart'),
            'pxPerMinute' => self::PX_PER_MINUTE,
        ]);
    }

    /**
     * Soft availability check for a provisional 15-minute start slot (or full interval if to_time given).
     */
    public function checkSlot(Request $request, BookingAvailabilityService $availability)
    {
        $this->authorizeCalendar();
        $this->authorizeCreateSales();

        $payload = $this->validateSlotRequest($request, $availability, false);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $toTime = $payload['to_time'] ?? $availability->addMinutes($payload['from_time'], 15);
        $available = !$availability->hasOverlap(
            $payload['worker_id'],
            $payload['date'],
            $payload['from_time'],
            $toTime,
            $payload['branch_id']
        );

        return response()->json([
            'available' => $available,
            'from_time' => $payload['from_time'],
            'to_time' => $toTime,
            'message' => $available
                ? null
                : (__('field.booking_slot_conflict') ?: 'Selected time conflicts with an existing appointment for this worker.'),
        ]);
    }

    /**
     * Stash booking_context in sales_cart and redirect into the existing sales cart wizard.
     * Does not create Booking or Sale records.
     */
    public function startSale(Request $request, BookingAvailabilityService $availability)
    {
        $this->authorizeCalendar();
        $this->authorizeCreateSales();

        $payload = $this->validateSlotRequest($request, $availability, true);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $provisionalTo = $availability->addMinutes($payload['from_time'], 15);
        if ($availability->hasOverlap(
            $payload['worker_id'],
            $payload['date'],
            $payload['from_time'],
            $provisionalTo,
            $payload['branch_id']
        )) {
            return response()->json([
                'message' => __('field.booking_slot_conflict') ?: 'Selected time conflicts with an existing appointment for this worker.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $worker = Worker::query()->find($payload['worker_id']);
        $branch = $payload['branch_id']
            ? Branch::query()->with('translation')->find($payload['branch_id'])
            : null;

        $cart = [
            'items' => [],
            'client_id' => null,
            'worker_id' => $payload['worker_id'],
            'tip' => 0,
            'tax' => 0,
            'payment_type' => null,
            'booking_context' => [
                'branch_id' => $payload['branch_id'],
                'branch_name' => $branch?->name,
                'worker_id' => $payload['worker_id'],
                'worker_name' => $worker?->name,
                'date' => $payload['date'],
                'from_time' => $payload['from_time'],
                'source' => 'booking_calendar',
            ],
        ];

        session(['sales_cart' => $cart]);

        $redirectUrl = route('center_user.sales.cart');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'redirect_url' => $redirectUrl,
                'booking_context' => $cart['booking_context'],
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    private function authorizeCreateSales(): void
    {
        if (!auth('center_user')->user()?->can('CREATE_SALES', 'center_api')) {
            abort(403);
        }
    }

    /**
     * @return array| \Illuminate\Http\JsonResponse
     */
    private function validateSlotRequest(Request $request, BookingAvailabilityService $availability, bool $requireBranch)
    {
        $validated = $request->validate([
            'branch_id' => ($requireBranch ? 'required' : 'nullable') . '|integer|exists:branches,id',
            'worker_id' => 'required|integer|exists:workers,id',
            'date' => 'required|date_format:Y-m-d',
            'from_time' => 'required|string',
            'to_time' => 'nullable|string',
        ]);

        $fromTime = $availability->normalizeTime($validated['from_time']);
        if ($fromTime === null) {
            return response()->json(['message' => 'Invalid from_time'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $fromMinutes = $availability->timeToMinutes($fromTime);
        if ($fromMinutes === null || ($fromMinutes % 15) !== 0) {
            return response()->json([
                'message' => __('field.booking_slot_must_be_15') ?: 'Start time must align to a 15-minute slot.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $toTime = null;
        if (!empty($validated['to_time'])) {
            $toTime = $availability->normalizeTime($validated['to_time']);
            if ($toTime === null) {
                return response()->json(['message' => 'Invalid to_time'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $toMinutes = $availability->timeToMinutes($toTime);
            if ($toMinutes === null || $toMinutes <= $fromMinutes) {
                return response()->json([
                    'message' => __('field.booking_end_after_start') ?: 'End time must be after start time.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $branchId = $this->resolveBranchId($request);
        if ($requireBranch && !$branchId) {
            return response()->json([
                'message' => __('field.select_branch') ?: 'Please select a branch.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Non-main users are locked to their branch; main users may pass branch_id.
        if ((int) get_user_role() !== 1) {
            $locked = auth('center_user')->user()?->branch_id;
            if ($locked) {
                $branchId = (int) $locked;
            }
        } elseif (!empty($validated['branch_id'])) {
            $branchId = (int) $validated['branch_id'];
        }

        $worker = Worker::query()->whereKey((int) $validated['worker_id'])->first();
        if (!$worker || $worker->trashed()) {
            return response()->json(['message' => 'Worker not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($branchId && (int) $worker->branch_id !== (int) $branchId) {
            return response()->json([
                'message' => __('field.worker_branch_mismatch') ?: 'Worker does not belong to the selected branch.',
            ], Response::HTTP_FORBIDDEN);
        }

        return [
            'branch_id' => $branchId ? (int) $branchId : null,
            'worker_id' => (int) $validated['worker_id'],
            'date' => Carbon::parse($validated['date'])->toDateString(),
            'from_time' => $fromTime,
            'to_time' => $toTime,
        ];
    }

    public function resources(Request $request)
    {
        $this->authorizeCalendar();

        $branchId = $this->resolveBranchId($request);
        $date = $this->resolveDate($request->get('date'));
        $includeCancelled = $request->boolean('include_cancelled');
        $workerIdsFilter = $this->normalizeWorkerIds($request->input('worker_ids'));

        $details = $this->queryDetails($date, $branchId, $includeCancelled, [])->get();
        $workers = $this->buildWorkerColumns($branchId, $details, $workerIdsFilter);

        return response()->json([
            'date' => $date,
            'branch_id' => $branchId,
            'workers' => $workers->values()->all(),
        ]);
    }

    public function events(Request $request)
    {
        $this->authorizeCalendar();

        $branchId = $this->resolveBranchId($request);
        $date = $this->resolveDate($request->get('date'));
        $includeCancelled = $request->boolean('include_cancelled');
        $workerIdsFilter = $this->normalizeWorkerIds($request->input('worker_ids'));

        // Always load unfiltered details for worker columns (include archived with appointments).
        $allDetails = $this->queryDetails($date, $branchId, $includeCancelled, [])->get();
        $workers = $this->buildWorkerColumns($branchId, $allDetails, []);

        $details = $workerIdsFilter
            ? $allDetails->whereIn('worker_id', $workerIdsFilter)->values()
            : $allDetails;

        $window = $this->resolveTimeWindow($branchId, $details);

        $events = $details->map(function (BookingDetail $detail) use ($includeCancelled) {
            return $this->mapEvent($detail, $includeCancelled);
        })->filter()->values();

        $eventsByWorker = [];
        foreach ($events->groupBy('worker_id') as $workerId => $group) {
            $eventsByWorker[(string) $workerId] = $this->assignOverlapLanes($group)->values()->all();
        }

        // When filter active, only show selected worker columns.
        if ($workerIdsFilter) {
            $workers = $workers->whereIn('id', $workerIdsFilter)->values();
        }

        return response()->json([
            'date' => $date,
            'branch_id' => $branchId,
            'window' => $window,
            'px_per_minute' => self::PX_PER_MINUTE,
            'workers' => $workers->values()->all(),
            'events' => $events->all(),
            'events_by_worker' => $eventsByWorker,
        ]);
    }

    public function showDetail(Request $request, $id)
    {
        $this->authorizeCalendar();

        $branchId = $this->resolveBranchId($request);
        $includeCancelled = $request->boolean('include_cancelled');

        $detail = BookingDetail::query()
            ->with([
                'booking' => function ($q) use ($includeCancelled) {
                    if ($includeCancelled) {
                        $q->withTrashed();
                    }
                    $q->with([
                        'user',
                        'branch.translation',
                        'sale' => function ($s) use ($includeCancelled) {
                            if ($includeCancelled) {
                                $s->withTrashed();
                            }
                        },
                    ]);
                },
                'worker' => fn ($q) => $q->withTrashed(),
                'service.translation',
            ])
            ->findOrFail($id);

        $booking = $detail->booking;
        if (!$booking) {
            abort(404);
        }

        if (!$includeCancelled && $booking->trashed()) {
            abort(404);
        }

        if ($booking->sale_id) {
            $sale = $booking->sale;
            if (!$sale || $sale->trashed()) {
                if (!$includeCancelled) {
                    abort(404);
                }
            }
        }

        if ($branchId !== null && (int) $booking->branch_id !== (int) $branchId) {
            abort(403);
        }

        if ((int) get_user_role() !== 1) {
            $locked = auth('center_user')->user()?->branch_id;
            if ($locked && (int) $booking->branch_id !== (int) $locked) {
                abort(403);
            }
        }

        if ($detail->status === 'rejected' && !$includeCancelled) {
            abort(404);
        }

        $payload = $this->mapEvent($detail, $includeCancelled);
        if (!$payload) {
            abort(404);
        }

        $payload['sale_url'] = $booking->sale_id
            ? route('center_user.sales.show', ['id' => $booking->sale_id])
            : null;

        if ($request->boolean('html')) {
            return view('CenterUser.SubViews.Report.partials.booking_calendar_detail', [
                'detail' => $payload,
            ]);
        }

        return response()->json(['data' => $payload]);
    }

    /**
     * Same sale side-drawer payload as SalesDataTable show action.
     */
    public function salePanel(Request $request, $saleId, SalesDataTable $dataTable)
    {
        $this->authorizeCalendar();

        $branchId = $this->resolveBranchId($request);
        $includeCancelled = $request->boolean('include_cancelled');

        $saleQuery = Sale::query();
        if ($includeCancelled) {
            $saleQuery->withTrashed();
        }

        $sale = $saleQuery
            ->with([
                'worker' => fn ($q) => $q->withTrashed(),
                'client',
                'branch.translation',
                'saleItems',
                'bookings' => function ($q) {
                    $q->withTrashed()->with([
                        'details.service.translation',
                        'details.worker' => fn ($wq) => $wq->withTrashed(),
                    ]);
                },
                'buyProducts.details.product.translation',
                'buyProducts.sales_worker' => fn ($q) => $q->withTrashed(),
                'buyProducts.worker' => fn ($q) => $q->withTrashed(),
            ])
            ->findOrFail($saleId);

        if ($branchId !== null && (int) $sale->branch_id !== (int) $branchId) {
            abort(403);
        }

        if ((int) get_user_role() !== 1) {
            $locked = auth('center_user')->user()?->branch_id;
            if ($locked && (int) $sale->branch_id !== (int) $locked) {
                abort(403);
            }
        }

        return response()->json([
            'data' => $dataTable->buildPanelData($sale),
        ]);
    }

    private function authorizeCalendar(): void
    {
        if (!auth('center_user')->user()?->can(self::PERMISSION, 'center_api')) {
            abort(403);
        }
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

    private function resolveDate(?string $date): string
    {
        try {
            return $date
                ? Carbon::parse($date, config('app.timezone'))->toDateString()
                : Carbon::now(config('app.timezone'))->toDateString();
        } catch (\Throwable $e) {
            return Carbon::now(config('app.timezone'))->toDateString();
        }
    }

    private function normalizeWorkerIds($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (!is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * _date is a nullable string (typically Y-m-d from SalesService).
     * Match exact, DATE(), prefix, and booking_date fallback.
     */
    private function queryDetails(string $date, ?int $branchId, bool $includeCancelled, array $workerIdsFilter)
    {
        $query = BookingDetail::query()
            ->with([
                'booking' => function ($q) use ($includeCancelled) {
                    if ($includeCancelled) {
                        $q->withTrashed();
                    }
                    $q->with(['user', 'branch.translation', 'sale']);
                },
                'worker' => fn ($q) => $q->withTrashed(),
                'service.translation',
            ])
            ->whereHas('booking', function ($q) use ($branchId, $includeCancelled) {
                if ($includeCancelled) {
                    $q->withTrashed();
                } else {
                    $q->whereNull('deleted_at');
                }

                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }

                // Keep sale bookings; hide rows whose sale is soft-deleted (unless include_cancelled).
                $q->where(function ($inner) use ($includeCancelled) {
                    $inner->whereNull('sale_id');
                    if ($includeCancelled) {
                        $inner->orWhereHas('sale', fn ($s) => $s->withTrashed());
                    } else {
                        $inner->orWhereHas('sale');
                    }
                });
            })
            ->where(function ($q) use ($date) {
                // Match detail day (API + POS store Y-m-d on `_date`)
                $q->where('_date', $date)
                    ->orWhereRaw('TRIM(`_date`) = ?', [$date])
                    ->orWhere('_date', 'like', $date . '%')
                    ->orWhereRaw('DATE(`_date`) = ?', [$date])
                    // Fallback: empty detail date → booking header date
                    ->orWhere(function ($fallback) use ($date) {
                        $fallback->where(function ($d) {
                            $d->whereNull('_date')
                                ->orWhere('_date', '')
                                ->orWhere('_date', '0000-00-00');
                        })->whereHas('booking', function ($b) use ($date) {
                            $b->whereDate('booking_date', $date);
                        });
                    })
                    // Also surface rows when header booking_date is this day and
                    // detail `_date` is missing/mismatched but same calendar day after parse.
                    ->orWhere(function ($header) use ($date) {
                        $header->whereHas('booking', function ($b) use ($date) {
                            $b->whereDate('booking_date', $date);
                        })->where(function ($d) use ($date) {
                            $d->whereNull('_date')
                                ->orWhere('_date', '')
                                ->orWhere('_date', $date)
                                ->orWhereRaw('DATE(`_date`) = ?', [$date])
                                ->orWhereRaw('DATE(STR_TO_DATE(`_date`, "%Y-%m-%d")) = ?', [$date]);
                        });
                    });
            })
            ->whereNotNull('worker_id')
            ->where('worker_id', '>', 0)
            ->whereNotNull('from_time')
            ->whereNotNull('to_time')
            ->where('from_time', '!=', '')
            ->where('to_time', '!=', '');

        // Show pending + confirmed (API outside bookings are pending); hide rejected
        if (!$includeCancelled) {
            $query->where(function ($q) {
                $q->whereNull('status')
                    ->orWhere('status', '!=', 'rejected');
            });
        }

        if (!empty($workerIdsFilter)) {
            $query->whereIn('worker_id', $workerIdsFilter);
        }

        return $query->orderBy('from_time')->orderBy('id');
    }

    private function buildWorkerColumns(?int $branchId, Collection $details, array $workerIdsFilter): Collection
    {
        $activeQuery = Worker::query()->orderBy('name');
        if ($branchId) {
            $activeQuery->where('branch_id', $branchId);
        }
        $active = $activeQuery->get(['id', 'name', 'branch_id', 'deleted_at']);

        $eventWorkerIds = $details->pluck('worker_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $missingIds = $eventWorkerIds->diff($active->pluck('id')->map(fn ($id) => (int) $id));

        $historical = collect();
        if ($missingIds->isNotEmpty()) {
            $historical = Worker::withTrashed()
                ->whereIn('id', $missingIds->all())
                ->orderBy('name')
                ->get(['id', 'name', 'branch_id', 'deleted_at']);
        }

        $merged = $active->concat($historical)->unique('id')->sortBy(function (Worker $worker) {
            return mb_strtolower((string) $worker->name);
        })->values();

        if (!empty($workerIdsFilter)) {
            $merged = $merged->whereIn('id', $workerIdsFilter)->values();
        }

        return $merged->map(function (Worker $worker) {
            return [
                'id' => (int) $worker->id,
                'name' => (string) $worker->name,
                'image' => $worker->avatar_url,
                'initials' => $worker->initials,
                'is_archived' => $worker->trashed(),
                'branch_id' => $worker->branch_id ? (int) $worker->branch_id : null,
            ];
        });
    }

    private function resolveTimeWindow(?int $branchId, Collection $details): array
    {
        $open = self::DEFAULT_OPEN;
        $close = self::DEFAULT_CLOSE;

        if ($branchId) {
            $branch = Branch::query()->find($branchId);
            if ($branch) {
                $open = $this->normalizeTime($branch->open_time) ?: $open;
                $close = $this->normalizeTime($branch->close_time) ?: $close;
            }
        }

        $openMinutes = $this->timeToMinutes($open) ?? (8 * 60);
        $closeMinutes = $this->timeToMinutes($close) ?? (22 * 60);
        if ($closeMinutes <= $openMinutes) {
            $closeMinutes = $openMinutes + (14 * 60);
        }

        foreach ($details as $detail) {
            $from = $this->timeToMinutes($detail->from_time);
            $to = $this->timeToMinutes($detail->to_time);
            if ($from !== null) {
                $openMinutes = min($openMinutes, $from);
            }
            if ($to !== null) {
                $closeMinutes = max($closeMinutes, $to);
            } elseif ($from !== null) {
                $closeMinutes = max($closeMinutes, $from + 30);
            }
        }

        $openMinutes = max(0, $openMinutes - ($openMinutes % 30));
        $closeMinutes = min(24 * 60, (int) (ceil($closeMinutes / 30) * 30));
        if ($closeMinutes <= $openMinutes) {
            $closeMinutes = $openMinutes + 60;
        }

        return [
            'open' => $this->minutesToTime($openMinutes),
            'close' => $this->minutesToTime($closeMinutes),
            'open_minutes' => $openMinutes,
            'close_minutes' => $closeMinutes,
            'total_minutes' => $closeMinutes - $openMinutes,
        ];
    }

    private function mapEvent(BookingDetail $detail, bool $includeCancelled): ?array
    {
        $booking = $detail->booking;
        if (!$booking) {
            return null;
        }

        $isCancelled = $booking->trashed();
        $status = $isCancelled ? 'cancelled' : (string) ($detail->status ?: 'confirmed');

        if ($status === 'rejected' && !$includeCancelled) {
            return null;
        }

        $fromMinutes = $this->timeToMinutes($detail->from_time);
        $toMinutes = $this->timeToMinutes($detail->to_time);
        if ($fromMinutes === null) {
            return null;
        }
        // Invalid/equal end time: still show a 30-minute block so sale bookings appear.
        if ($toMinutes === null || $toMinutes <= $fromMinutes) {
            $toMinutes = $fromMinutes + 30;
        }

        $customerName = $booking->user_id && $booking->user
            ? (string) $booking->user->name
            : (string) ($booking->full_name ?: '—');

        $customerMobile = $booking->user_id && $booking->user
            ? (string) ($booking->user->full_phone ?: $booking->user->phone ?: '')
            : (string) ($booking->mobile ?: '');

        $bookingDate = $detail->_date
            ?: (optional($booking->booking_date)->toDateString() ?: (string) $booking->booking_date);

        if ($bookingDate) {
            try {
                $bookingDate = Carbon::parse($bookingDate)->toDateString();
            } catch (\Throwable $e) {
                // keep raw
            }
        }

        $serviceName = $detail->service?->name
            ?? $detail->service?->translation?->name
            ?? '-';

        $bookingSource = (string) ($detail->booking_source ?? 'inside_booking');
        $canUpdateStatus = !$isCancelled
            && $status === 'pending'
            && $bookingSource === 'outside_booking'
            && (bool) auth('center_user')->user()?->can('UPDATE_BOOKINGS', 'center_api');

        return [
            'id' => (int) $detail->id,
            'booking_detail_id' => (int) $detail->id,
            'booking_id' => (int) $detail->booking_id,
            'sale_id' => $booking->sale_id ? (int) $booking->sale_id : null,
            'branch_id' => $booking->branch_id ? (int) $booking->branch_id : null,
            'branch_name' => $booking->branch?->name ?? $booking->branch?->translation?->name ?? '',
            'worker_id' => (int) $detail->worker_id,
            'worker_name' => $detail->worker?->name ?? '-',
            'worker_archived' => $detail->worker ? $detail->worker->trashed() : false,
            'service_id' => $detail->service_id ? (int) $detail->service_id : null,
            'service_name' => $serviceName,
            'customer_name' => $customerName,
            'customer_mobile' => $customerMobile,
            'booking_date' => $bookingDate,
            'from_time' => $this->normalizeTime($detail->from_time),
            'to_time' => $this->normalizeTime($detail->to_time) ?: $this->minutesToTime($toMinutes),
            'from_minutes' => $fromMinutes,
            'to_minutes' => $toMinutes,
            'duration_minutes' => $toMinutes - $fromMinutes,
            'status' => $status,
            'notes' => (string) ($booking->notes ?? ''),
            'booking_source' => $bookingSource,
            'can_update_status' => $canUpdateStatus,
        ];
    }

    private function assignOverlapLanes(Collection $events): Collection
    {
        $sorted = $events->sortBy([
            ['from_minutes', 'asc'],
            ['to_minutes', 'asc'],
            ['id', 'asc'],
        ])->values();

        $laneEnds = [];
        $assigned = [];

        foreach ($sorted as $event) {
            $lane = 0;
            while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $event['from_minutes']) {
                $lane++;
            }
            $laneEnds[$lane] = $event['to_minutes'];
            $event['lane'] = $lane;
            $assigned[] = $event;
        }

        for ($i = 0; $i < count($assigned); $i++) {
            $clusterMax = $assigned[$i]['lane'] + 1;
            for ($j = 0; $j < count($assigned); $j++) {
                if ($i === $j) {
                    continue;
                }
                $a = $assigned[$i];
                $b = $assigned[$j];
                if ($a['from_minutes'] < $b['to_minutes'] && $b['from_minutes'] < $a['to_minutes']) {
                    $clusterMax = max($clusterMax, $b['lane'] + 1);
                }
            }
            $assigned[$i]['lane_count'] = $clusterMax;
        }

        return collect($assigned);
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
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

    private function timeToMinutes(?string $time): ?int
    {
        $normalized = $this->normalizeTime($time);
        if ($normalized === null) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $normalized));
        return ($h * 60) + $m;
    }

    private function minutesToTime(int $minutes): string
    {
        $minutes = max(0, min(24 * 60, $minutes));
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return sprintf('%02d:%02d', $h, $m);
    }
}
