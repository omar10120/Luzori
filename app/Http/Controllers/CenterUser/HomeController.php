<?php

namespace App\Http\Controllers\CenterUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Worker;
use App\Models\UserWallet;
use App\Models\Service;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Product;
use Carbon\Carbon;
use App\Datatables\CenterUser\ServiceDataTable;
use Illuminate\Support\Facades\DB;
use App\Services\DashboardCache;

class HomeController extends Controller
{
    public function cp(Request $request)
    {
        if ($this->isCoffeeShop()) {
            return redirect()->route('center_user.cafe.dashboard');
        }

        $salesPeriod = $this->salesPeriod($request);

        return view('CenterUser.SubViews.cp', compact('salesPeriod'));
    }

    public function dashboardStats(Request $request)
    {
        if ($this->isCoffeeShop()) {
            abort(403, __('field.module_not_available'));
        }

        $salesPeriod = $this->salesPeriod($request);
        $currency = trim(get_currency());

        if ($request->query('only') === 'sales') {
            $latestSales = DashboardCache::remember(
                'sales:'.$salesPeriod.':'.app()->getLocale().':'.now()->toDateString(),
                fn () => $this->getLatestSales($salesPeriod)
            );

            return response()->json([
                'sales_period' => $salesPeriod,
                'latest_sales' => $this->presentLatestSales($latestSales, $currency),
                'currency' => $currency,
            ]);
        }

        $payload = DashboardCache::remember(
            'full:'.$salesPeriod.':'.app()->getLocale().':'.now()->toDateString(),
            function () use ($salesPeriod) {
                $today = now()->format('Y-m-d');
                $thisMonth = now()->format('Y-m');
                $statistics = $this->getStatistics($today, $thisMonth);

                return [
                    'statistics' => $statistics,
                    'popular_services' => $this->getPopularServices($thisMonth),
                    'revenue_trends' => $this->getRevenueTrends(now()->year, now()->month),
                    'earnings_per_week' => $this->getEarningsPerWeek(),
                    'latest_sales' => $this->getLatestSales($salesPeriod),
                    'rating_stats' => $this->getRatingStats($statistics),
                ];
            }
        );

        $statistics = $payload['statistics'];

        return response()->json([
            'statistics' => [
                'today_bookings_count' => number_format($statistics['today_bookings_count']),
                'customers_count' => number_format($statistics['customers_count']),
                'services_count' => number_format($statistics['services_count']),
                'today_revenue' => number_format($statistics['today_revenue'], 0).' '.$currency,
            ],
            'popular_services' => $payload['popular_services'],
            'revenue_trends' => $payload['revenue_trends'],
            'earnings_per_week' => $payload['earnings_per_week'],
            'latest_sales' => $this->presentLatestSales($payload['latest_sales'], $currency),
            'rating_stats' => $this->getRatingStats($statistics),
            'currency' => $currency,
            'sales_period' => $salesPeriod,
        ]);
    }

    private function monthBounds(string $thisMonth): array
    {
        $month = Carbon::parse($thisMonth.'-01');

        return [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ];
    }

    private function salesPeriod(Request $request): string
    {
        return in_array($request->input('period'), ['day', 'week', 'month'], true)
            ? $request->input('period')
            : 'day';
    }

    private function presentLatestSales(array $rows, string $currency): array
    {
        return array_map(function (array $sale) use ($currency) {
            $sale['total_display'] = number_format($sale['total'], 2).' '.$currency;
            $sale['payment_label'] = ucfirst(str_replace('_', ' ', (string) $sale['payment_type']));
            $sale['status_label'] = ucfirst((string) $sale['status']);
            $sale['status_class'] = ($sale['status'] ?? '') === 'pending' ? 'pending' : 'confirmed';

            return $sale;
        }, $rows);
    }
    
    private function getStatistics($today, $thisMonth)
    {
        return [
            // Main Statistics
            'services_count' => $this->getServicesCount(),
            'customers_count' => $this->getCustomersCount(),
            'today_bookings_count' => $this->getTodayBookingsCount($today),
            'today_revenue' => $this->getTodayRevenue($today),
            
            // Additional Statistics
            'active_coupons_count' => $this->getActiveCouponsCount(),
            'active_workers_count' => $this->getActiveWorkersCount(),
            'available_products_count' => $this->getAvailableProductsCount(),
            
            // Top Performers
            'best_service' => $this->getBestService($thisMonth),
            'best_worker' => $this->getBestWorker($thisMonth),
            'best_customer' => $this->getBestCustomer($thisMonth),
        ];
    }
    
    private function getServicesCount()
    {
        return Service::count();
    }
    
    private function getCustomersCount()
    {
        return User::count();
    }
    
    private function getTodayBookingsCount($today)
    {
        return Booking::whereBetween('booking_date', [$today.' 00:00:00', $today.' 23:59:59'])->count();
    }
    
    private function getTodayRevenue($today)
    {
        $byDay = $this->revenueByDay($today, $today);

        return $byDay[$today] ?? 0;
    }
    
    private function getActiveCouponsCount()
    {
        $totalCoupons = wallet::count();
        $activeCoupons = wallet::where('used', 1)->count();
        
        if ($totalCoupons > 0) {
            return round(($activeCoupons / $totalCoupons) * 100);
        }
        
        return 0;
    }
    
    private function getActiveWorkersCount()
    {
        return Worker::count();
    }
    
    private function getAvailableProductsCount()
    {
        return Product::count();
    }
    
    private function getBestService($thisMonth)
    {
        [$start, $end] = $this->monthBounds($thisMonth);
        $top = DB::table('bookings_details')
            ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
            ->whereNull('bookings.deleted_at')
            ->whereBetween('bookings.booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('bookings_details.service_id, COUNT(*) as total')
            ->groupBy('bookings_details.service_id')
            ->orderByDesc('total')
            ->first();

        if ($top && $top->service_id) {
            $service = Service::find($top->service_id);

            return [
                'name' => $service ? $service->name : 'Unknown',
                'count' => (int) $top->total,
            ];
        }

        return ['name' => 'No Data', 'count' => 0];
    }
    
    private function getBestWorker($thisMonth)
    {
        [$start, $end] = $this->monthBounds($thisMonth);
        $top = DB::table('bookings_details')
            ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
            ->whereNull('bookings.deleted_at')
            ->whereBetween('bookings.booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('bookings_details.worker_id, COUNT(*) as total')
            ->groupBy('bookings_details.worker_id')
            ->orderByDesc('total')
            ->first();

        if ($top && $top->worker_id) {
            $worker = Worker::find($top->worker_id);

            return [
                'name' => $worker ? $worker->name : 'Unknown',
                'count' => (int) $top->total,
            ];
        }

        return ['name' => 'No Data', 'count' => 0];
    }
    


    private function getBestCustomer($thisMonth)
    {
        [$start, $end] = $this->monthBounds($thisMonth);
        $bestCustomer = Booking::whereBetween('booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as booking_count')
            ->groupBy('user_id')
            ->orderBy('booking_count', 'desc')
            ->first();
            
        if ($bestCustomer && $bestCustomer->user_id) {
            $user = User::find($bestCustomer->user_id);
            if ($user) {
                $fullName = trim($user->first_name . ' ' . $user->last_name);
                return [
                    'name' => $fullName ?: 'Unknown User',
                    'count' => $bestCustomer->booking_count
                ];
            } else {
                // User ID exists but user not found (might be soft deleted)
                return [
                    'name' => 'User #' . $bestCustomer->user_id . ' (Deleted)',
                    'count' => $bestCustomer->booking_count
                ];
            }
        }
        
        // If no registered users, check for walk-in customers
        $walkInCustomer = Booking::whereBetween('booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->whereNull('user_id')
            ->whereNotNull('full_name')
            ->selectRaw('full_name, COUNT(*) as booking_count')
            ->groupBy('full_name')
            ->orderBy('booking_count', 'desc')
            ->first();
            
        if ($walkInCustomer) {
            return [
                'name' => $walkInCustomer->full_name,
                'count' => $walkInCustomer->booking_count
            ];
        }
        
        return ['name' => 'No Data', 'count' => 0];
    }

    private function getPopularServices($thisMonth)
    {
        [$start, $end] = $this->monthBounds($thisMonth);
        $rows = DB::table('bookings_details')
            ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
            ->whereNull('bookings.deleted_at')
            ->where('bookings_details.status', 'confirmed')
            ->whereBetween('bookings.booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('bookings_details.service_id, COUNT(*) as total')
            ->groupBy('bookings_details.service_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return $rows->map(function ($row) {
            $service = Service::find($row->service_id);

            return [
                'name' => $service ? ($service->name ?? 'Unknown') : 'Unknown',
                'count' => (int) $row->total,
            ];
        })->values()->toArray();
    }

    private function getRevenueTrends($year, $month)
    {
        $days = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = sprintf('%04d-%02d-%02d', $year, $month, $days);
        $byDay = $this->revenueByDay($start, $end);
        $data = [];

        for ($i = 1; $i <= $days; $i++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $i);
            $data[] = [
                'day' => $i,
                'revenue' => $byDay[$date] ?? 0,
            ];
        }

        return $data;
    }

    private function getEarningsPerWeek()
    {
        $startOfWeek = now()->startOfWeek()->format('Y-m-d');
        $endOfWeek = now()->endOfWeek()->format('Y-m-d');

        $totals = DB::table('bookings_details')
            ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
            ->whereNull('bookings.deleted_at')
            ->where('bookings_details.status', 'confirmed')
            ->whereBetween('bookings.booking_date', [$startOfWeek, $endOfWeek])
            ->selectRaw("SUM(CASE WHEN bookings_details.booking_source = 'outside_booking' THEN bookings_details.price ELSE 0 END) as outside_total, SUM(CASE WHEN bookings_details.booking_source = 'outside_booking' THEN 0 ELSE bookings_details.price END) as inside_total")
            ->first();

        $inside = (float) ($totals->inside_total ?? 0);
        $outside = (float) ($totals->outside_total ?? 0);

        $all = $inside + $outside;

        return [
            'inside' => $inside,
            'outside' => $outside,
            'all' => $all,
            'inside_pct' => $all > 0 ? round(($inside / $all) * 100) : 0,
            'outside_pct' => $all > 0 ? round(($outside / $all) * 100) : 0,
        ];
    }

    private function revenueByDay(string $start, string $end): array
    {
        $totals = [];

        foreach (['bookings' => $this->bookingRevenueByDay($start, $end), 'products' => $this->productRevenueByDay($start, $end), 'wallets' => $this->walletRevenueByDay($start, $end)] as $rows) {
            foreach ($rows as $day => $amount) {
                $key = substr((string) $day, 0, 10);
                $totals[$key] = ($totals[$key] ?? 0) + (float) $amount;
            }
        }

        return $totals;
    }

    private function revenuePartsForDay(string $day): array
    {
        return [
            'bookings' => $this->firstAmount($this->bookingRevenueByDay($day, $day)),
            'products' => $this->firstAmount($this->productRevenueByDay($day, $day)),
            'wallets' => $this->firstAmount($this->walletRevenueByDay($day, $day)),
        ];
    }

    private function firstAmount(array $rows): float
    {
        return (float) (array_values($rows)[0] ?? 0);
    }

    private function bookingRevenueByDay(string $start, string $end): array
    {
        $rows = DB::table('bookings_details')
            ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
            ->whereNull('bookings.deleted_at')
            ->whereBetween('bookings.booking_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('DATE(bookings.booking_date) as day, SUM(bookings_details.price) as total')
            ->groupBy(DB::raw('DATE(bookings.booking_date)'))
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[substr((string) $row->day, 0, 10)] = (float) $row->total;
        }

        return $totals;
    }

    private function productRevenueByDay(string $start, string $end): array
    {
        $rows = DB::table('buy_products_details')
            ->join('buy_products', 'buy_products.id', '=', 'buy_products_details.buy_product_id')
            ->join('workers', 'workers.id', '=', 'buy_products.worker_id')
            ->whereNull('buy_products.deleted_at')
            ->whereBetween('buy_products.created_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw("DATE(buy_products.created_at) as day, SUM(CASE WHEN buy_products.discount IS NOT NULL AND buy_products.discount != '' AND buy_products.discount != 0 THEN buy_products_details.price - ((buy_products_details.price * buy_products.discount) / 100) ELSE buy_products_details.price END) as total")
            ->groupBy(DB::raw('DATE(buy_products.created_at)'))
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[substr((string) $row->day, 0, 10)] = (float) $row->total;
        }

        return $totals;
    }

    private function walletRevenueByDay(string $start, string $end): array
    {
        $rows = DB::table('users_wallets')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('DATE(created_at) as day, SUM(invoiced_amount) as total')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[substr((string) $row->day, 0, 10)] = (float) $row->total;
        }

        return $totals;
    }

    private function getLatestSales($period = 'day')
    {
        $query = Booking::with(['details.service', 'details.worker', 'user'])
            ->whereHas('details', function ($q) {
                $q->where('status', 'confirmed');
            })
            ->orderByDesc('booking_date')
            ->orderByDesc('id');

        if ($period === 'day') {
            $query->whereDate('booking_date', now()->format('Y-m-d'));
        } elseif ($period === 'week') {
            $query->whereBetween('booking_date', [now()->startOfWeek(), now()->endOfWeek()]);
        } else {
            [$monthStart, $monthEnd] = $this->monthBounds(now()->format('Y-m'));
            $query->whereBetween('booking_date', [$monthStart.' 00:00:00', $monthEnd.' 23:59:59']);
        }

        $rows = [];

        foreach ($query->limit(12)->get() as $booking) {
            foreach ($booking->details->where('status', 'confirmed') as $detail) {
                if (count($rows) >= 8) {
                    break 2;
                }

                $customerName = $booking->user
                    ? trim($booking->user->first_name . ' ' . $booking->user->last_name)
                    : ($booking->full_name ?: 'Walk-in');

                $rows[] = [
                    'service_name' => $detail->service?->name ?? 'N/A',
                    'service_image' => $detail->service?->image ?? asset('assets/img/bg-logo.png'),
                    'customer_name' => $customerName,
                    'customer_email' => $booking->user?->email ?? '',
                    'phone' => $booking->user
                        ? trim(($booking->user->country_code ?? '') . ($booking->user->phone ?? ''))
                        : ($booking->mobile ?? '-'),
                    'worker' => $detail->worker?->name ?? 'N/A',
                    'payment_type' => $booking->payment_type ?: 'wallet',
                    'total' => $detail->price,
                    'status' => $detail->status ?? 'confirmed',
                ];
            }
        }

        return $rows;
    }

    private function getRatingStats($statistics)
    {
        $service = (int) ($statistics['best_service']['count'] ?? 0);
        $worker = (int) ($statistics['best_worker']['count'] ?? 0);
        $customer = (int) ($statistics['best_customer']['count'] ?? 0);
        $max = max($service, $worker, $customer, 1);

        return [
            [
                'label' => $statistics['best_service']['name'] ?? __('field.best_service'),
                'subtitle' => __('field.best_service'),
                'value' => $service,
                'pct' => min(100, round(($service / $max) * 100)),
                'color' => '#f4a5a0',
            ],
            [
                'label' => $statistics['best_worker']['name'] ?? __('field.best_worker'),
                'subtitle' => __('field.best_worker'),
                'value' => $worker,
                'pct' => min(100, round(($worker / $max) * 100)),
                'color' => '#f0a060',
            ],
            [
                'label' => $statistics['best_customer']['name'] ?? __('field.best_customer'),
                'subtitle' => __('field.best_customer'),
                'value' => $customer,
                'pct' => min(100, round(($customer / $max) * 100)),
                'color' => '#0a4a44',
            ],
        ];
    }
    
    public function getDetails($type)
    {
        if ($this->isCoffeeShop()) {
            abort(403, __('field.module_not_available'));
        }

        switch ($type) {
            case 'services':
                return $this->getServicesDetails();
            case 'customers':
                return $this->getCustomersDetails();
            case 'bookings':
                return $this->getBookingsDetails();
            case 'revenue':
                return $this->getRevenueDetails();
            case 'coupons':
                return $this->getActiveCouponsDetails();
            case 'workers':
                return $this->getActiveWorkersDetails();
            case 'products':
                return $this->getAvailableProductsDetails();
            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Unknown type'
                ]);
        }
    }
    
    public function getServicesDetails()
    {
        $services = Service::with(['translation'])->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.image') . '</th>';
        $html .= '<th>' . __('field.name') . '</th>';
        $html .= '<th>' . __('field.rooms_no') . '</th>';
        $html .= '<th>' . __('field.free_book') . '</th>';
        $html .= '<th>' . __('field.price') . '</th>';
        $html .= '<th>' . __('field.sort_order') . '</th>';
        $html .= '<th>' . __('field.is_top') . '</th>';
        $html .= '<th>' . __('field.created_at') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($services as $index => $service) {
            $html .= '<tr>';
            $html .= '<td>' . ($services->firstItem() + $index) . '</td>';
            $html .= '<td><img src="' . $service->image . '" style="width:50px;height:50px;" class="rounded"></td>';
            $html .= '<td>' . ($service->translation ? $service->translation->name : $service->name) . '</td>';
            $html .= '<td>' . $service->rooms_no . '</td>';
            $html .= '<td>' . $service->free_book . '</td>';
            $html .= '<td>' . $service->price . ' ' . trim(get_currency()) . '</td>';
            $html .= '<td>' . $service->sort_order . '</td>';
            $html .= '<td>' . ($service->is_top ? __('general.yes') : __('general.no')) . '</td>';
            $html .= '<td>' . \Carbon\Carbon::parse($service->created_at)->format('Y-m-d H:i') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $services->firstItem() . ' ' . __('general.to') . ' ' . $services->lastItem() . ' ' . __('general.of') . ' ' . $services->total() . ' ' . __('field.services');
        $html .= '</div>';
        $html .= '<nav aria-label="Services pagination">';
        $html .= $services->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getCustomersDetails()
    {
        // $customers = User::where('role_id', 3)->paginate(10);
        $customers = User::orderBy('created_at', 'desc')->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.name') . '</th>';
        $html .= '<th>' . __('field.email') . '</th>';
        $html .= '<th>' . __('field.phone') . '</th>';
        $html .= '<th>' . __('field.status') . '</th>';
        $html .= '<th>' . __('field.created_at') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($customers as $index => $customer) {

            $html .= '<tr>';
            $html .= '<td>' . ($customers->firstItem() + $index) . '</td>';
            $html .= '<td>' . ($customer->first_name . ' ' . $customer->last_name) . '</td>';
            $html .= '<td>' . $customer->email . '</td>';
            $html .= '<td>' . ($customer->country_code . $customer->phone) . '</td>';
            $html .= '<td>';
            $html .= '<span class="badge bg-' . ($customer->deleted_at ? 'danger' : 'success') . '">';
            $html .= $customer->deleted_at ? __('general.inactive') : __('general.active');
            $html .= '</span>';
            $html .= '</td>';
            $html .= '<td>' . \Carbon\Carbon::parse($customer->created_at)->format('Y-m-d H:i') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        // Log::info($customers);
        // Log::info($customers->firstItem());
        // Log::info($customers->lastItem());
        // Log::info($customers->total());
        // Log::info($customers->links('pagination::bootstrap-4'));
        // Log::info($customers->links('pagination::bootstrap-4'));
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $customers->firstItem() . ' ' . __('general.to') . ' ' . $customers->lastItem() . ' ' . __('general.of') . ' ' . $customers->total() . ' ' . __('field.customers');
        $html .= '</div>';
        $html .= '<nav aria-label="Customers pagination">';
        $html .= $customers->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getBookingsDetails()
    {
        $today = now()->format('Y-m-d');
        $bookings = Booking::whereBetween('booking_date', [$today.' 00:00:00', $today.' 23:59:59'])
            ->with(['details.service.translation', 'details.worker', 'user'])
            ->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.customer') . '</th>';
        $html .= '<th>' . __('field.service') . '</th>';
        $html .= '<th>' . __('field.worker') . '</th>';
        $html .= '<th>' . __('field.time') . '</th>';
        $html .= '<th>' . __('field.price') . '</th>';
        $html .= '<th>' . __('field.status') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($bookings as $index => $booking) {
            foreach ($booking->details as $detailIndex => $detail) {
                // Better customer name logic
                $customerName = 'N/A';
                if ($booking->user_id) {
                    if ($booking->user) {
                        $customerName = trim($booking->user->first_name . ' ' . $booking->user->last_name);
                    } else {
                        // User ID exists but user not found (might be soft deleted)
                        $customerName = 'User #' . $booking->user_id . ' (Deleted)';
                    }
                } else {
                    // No user_id, use full_name from booking
                    $customerName = $booking->full_name ?: 'Walk-in Customer';
                }
                
                $html .= '<tr>';
                $html .= '<td>' . ($bookings->firstItem() + $index) . '</td>';
                $html .= '<td>' . $customerName . '</td>';
                $html .= '<td>' . ($detail->service && $detail->service->translation ? $detail->service->translation->name : 'N/A') . '</td>';
                $html .= '<td>' . ($detail->worker ? $detail->worker->name : 'N/A') . '</td>';
                $html .= '<td>' . \Carbon\Carbon::parse($booking->booking_date)->format('H:i') . '</td>';
                $html .= '<td>' . $detail->price . ' ' . trim(get_currency()) . '</td>';
                $html .= '<td>';
                $html .= '<span class="badge bg-' . ($booking->deleted_at ? 'danger' : 'success') . '">';
                $html .= $booking->deleted_at ? __('general.cancelled') : __('general.active');
                $html .= '</span>';
                $html .= '</td>';
                $html .= '</tr>';
            }
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $bookings->firstItem() . ' ' . __('general.to') . ' ' . $bookings->lastItem() . ' ' . __('general.of') . ' ' . $bookings->total() . ' ' . __('field.bookings');
        $html .= '</div>';
        $html .= '<nav aria-label="Bookings pagination">';
        $html .= $bookings->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getRevenueDetails()
    {
        $today = now()->format('Y-m-d');
        $parts = $this->revenuePartsForDay($today);
        $bookingRevenue = $parts['bookings'];
        $productRevenue = $parts['products'];
        $walletRevenue = $parts['wallets'];
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>' . __('field.revenue_source') . '</th>';
        $html .= '<th>' . __('field.amount') . '</th>';
        $html .= '<th>' . __('field.percentage') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        $totalRevenue = $bookingRevenue + $productRevenue + $walletRevenue;
        
        $sources = [
            ['name' => __('field.bookings'), 'amount' => $bookingRevenue],
            ['name' => __('field.products'), 'amount' => $productRevenue],
            ['name' => __('field.wallets'), 'amount' => $walletRevenue]
        ];
        
        foreach ($sources as $index => $source) {
            $percentage = $totalRevenue > 0 ? round(($source['amount'] / $totalRevenue) * 100, 2) : 0;
            $html .= '<tr>';
            $html .= '<td>' . $source['name'] . '</td>';
            $html .= '<td>' . number_format($source['amount'], 0) . ' ' . trim(get_currency()) . '</td>';
            $html .= '<td>' . $percentage . '%</td>';
            $html .= '</tr>';
        }
        
        $html .= '<tr class="table-success fw-bold">';
        $html .= '<td>' . __('field.total_revenue') . '</td>';
        $html .= '<td>' . number_format($totalRevenue, 0) . ' ' . trim(get_currency()) . '</td>';
        $html .= '<td>100%</td>';
        $html .= '</tr>';
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getActiveCouponsDetails()
    {
        $coupons = UserWallet::with(['user', 'wallet'])->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.customer') . '</th>';
        $html .= '<th>' . __('field.amount') . '</th>';
        $html .= '<th>' . __('field.wallet_type') . '</th>';
        $html .= '<th>' . __('field.status') . '</th>';
        $html .= '<th>' . __('field.created_at') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($coupons as $index => $coupon) {
            $html .= '<tr>';
            $html .= '<td>' . ($coupons->firstItem() + $index) . '</td>';
            $html .= '<td>' . ($coupon->user ? $coupon->user->first_name . ' ' . $coupon->user->last_name : 'N/A') . '</td>';
            $html .= '<td>' . number_format($coupon->amount, 0) . ' ' . trim(get_currency()) . '</td>';
            $html .= '<td>' . ($coupon->wallet_type ?? 'N/A') . '</td>';
            $html .= '<td>';
            $html .= '<span class="badge bg-' . ($coupon->deleted_at ? 'danger' : 'success') . '">';
            $html .= $coupon->deleted_at ? __('general.inactive') : __('general.active');
            $html .= '</span>';
            $html .= '</td>';
            $html .= '<td>' . \Carbon\Carbon::parse($coupon->created_at)->format('Y-m-d H:i') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $coupons->firstItem() . ' ' . __('general.to') . ' ' . $coupons->lastItem() . ' ' . __('general.of') . ' ' . $coupons->total() . ' ' . __('field.coupons');
        $html .= '</div>';
        $html .= '<nav aria-label="Coupons pagination">';
        $html .= $coupons->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getActiveWorkersDetails()
    {
        $workers = Worker::with(['branch'])->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.name') . '</th>';
        $html .= '<th>' . __('field.email') . '</th>';
        $html .= '<th>' . __('field.phone') . '</th>';
        $html .= '<th>' . __('field.branch') . '</th>';
        $html .= '<th>' . __('field.status') . '</th>';
        $html .= '<th>' . __('field.created_at') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($workers as $index => $worker) {
            $html .= '<tr>';
            $html .= '<td>' . ($workers->firstItem() + $index) . '</td>';
            $html .= '<td>' . $worker->name . '</td>';
            $html .= '<td>' . $worker->email . '</td>';
            $html .= '<td>' . ($worker->country_code . $worker->phone) . '</td>';
            $html .= '<td>' . ($worker->branch ? $worker->branch->name : 'N/A') . '</td>';
            $html .= '<td>';
            $html .= '<span class="badge bg-' . ($worker->deleted_at ? 'danger' : 'success') . '">';
            $html .= $worker->deleted_at ? __('general.inactive') : __('general.active');
            $html .= '</span>';
            $html .= '</td>';
            $html .= '<td>' . \Carbon\Carbon::parse($worker->created_at)->format('Y-m-d H:i') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $workers->firstItem() . ' ' . __('general.to') . ' ' . $workers->lastItem() . ' ' . __('general.of') . ' ' . $workers->total() . ' ' . __('field.workers');
        $html .= '</div>';
        $html .= '<nav aria-label="Workers pagination">';
        $html .= $workers->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
    
    public function getAvailableProductsDetails()
    {
        $products = Product::with(['translation'])->paginate(10);
        
        $html = '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-hover">';
        $html .= '<thead class="table-light">';
        $html .= '<tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('field.image') . '</th>';
        $html .= '<th>' . __('field.name') . '</th>';
        $html .= '<th>' . __('field.price') . '</th>';
        $html .= '<th>' . __('field.quantity') . '</th>';
        $html .= '<th>' . __('field.status') . '</th>';
        $html .= '<th>' . __('field.created_at') . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($products as $index => $product) {
            $html .= '<tr>';
            $html .= '<td>' . ($products->firstItem() + $index) . '</td>';
            $html .= '<td><img src="' . $product->image . '" style="width:50px;height:50px;" class="rounded"></td>';
            $html .= '<td>' . ($product->translation ? $product->translation->name : $product->name) . '</td>';
            $html .= '<td>' . $product->price . ' ' . trim(get_currency()) . '</td>';
            $html .= '<td>' . $product->quantity . '</td>';
            $html .= '<td>';
            $html .= '<span class="badge bg-' . ($product->deleted_at ? 'danger' : 'success') . '">';
            $html .= $product->deleted_at ? __('general.inactive') : __('general.active');
            $html .= '</span>';
            $html .= '</td>';
            $html .= '<td>' . \Carbon\Carbon::parse($product->created_at)->format('Y-m-d H:i') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Add pagination
        $html .= '<div class="d-flex justify-content-between align-items-center mt-3">';
        $html .= '<div class="text-muted">';
        $html .= __('general.showing') . ' ' . $products->firstItem() . ' ' . __('general.to') . ' ' . $products->lastItem() . ' ' . __('general.of') . ' ' . $products->total() . ' ' . __('field.products');
        $html .= '</div>';
        $html .= '<nav aria-label="Products pagination">';
        $html .= $products->links('pagination::bootstrap-4');
        $html .= '</nav>';
        $html .= '</div>';
        
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }

    private function isCoffeeShop(): bool
    {
        return app(\App\Services\Business\BusinessProfileResolver::class)->businessType() === 'coffee_shop';
    }
}
