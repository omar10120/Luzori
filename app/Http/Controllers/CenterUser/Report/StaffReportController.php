<?php

namespace App\Http\Controllers\CenterUser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Vacation;
use App\Models\Worker;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use niklasravnsborg\LaravelPdf\Facades\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class StaffReportController extends Controller
{
    public function staff(Request $request)
    {
        $can = 'VIEW_STAFF_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $years = Booking::select(DB::raw('DISTINCT YEAR(booking_date) as year'))
            ->orderByDesc('year')
            ->get();

        $selected_year = $request->get('year') ?? optional($years->first())->year ?? now()->year;
        $selected_month = $request->get('month') ?? now()->month;

        $defaultFrom = Carbon::create((int) $selected_year, (int) $selected_month, 1)->startOfDay();
        $defaultTo = (clone $defaultFrom)->endOfMonth();

        $date_from = $request->filled('date_from')
            ? Carbon::parse($request->get('date_from'))->startOfDay()
            : $defaultFrom;
        $date_to = $request->filled('date_to')
            ? Carbon::parse($request->get('date_to'))->endOfDay()
            : $defaultTo;

        if ($date_from->gt($date_to)) {
            [$date_from, $date_to] = [$date_to->copy()->startOfDay(), $date_from->copy()->endOfDay()];
        }

        // Cap range to avoid huge reports (max 92 days ~ 3 months)
        if ($date_from->diffInDays($date_to) > 92) {
            $date_to = $date_from->copy()->addDays(92)->endOfDay();
        }

        $selected_date_from = $date_from->format('Y-m-d');
        $selected_date_to = $date_to->format('Y-m-d');

        $user = auth('center_user')->user();
        $userRole = get_user_role();

        if ($userRole == 1) {
            $branch_id_filter = !empty($request->get('branch_id')) ? (int) $request->get('branch_id') : null;
        } else {
            $branch_id_filter = $user->branch_id ? (int) $user->branch_id : null;
        }

        $selected_branch = $branch_id_filter;
        $template = '';

        $temp_branches = Branch::query();
        if ($userRole != 1) {
            $temp_branches->where('id', $user->branch_id);
        }
        $branches = $temp_branches->get();

        $vacationsWorkerDays = Vacation::get()->toArray();
        $vacationsWorkerIds = [];

        $temp_users = Worker::query();
        if ($branch_id_filter) {
            $temp_users->where('branch_id', $branch_id_filter);
        }

        $firstusers = (clone $temp_users)->skip(0)->take(16)->get();
        $firstusers_last_total = [];
        $firstusers_last_total_price = [];
        $firstusers_last_total_tips = [];
        $secondusers = (clone $temp_users)->skip(16)->take(33)->get();
        $secondusers_last_total = [];
        $secondusers_last_total_price = [];
        $secondusers_last_total_tips = [];
        $restusers = (clone $temp_users)->skip(49)->take(PHP_INT_MAX)->get();
        $restusers_last_total = [];
        $restusers_last_total_price = [];
        $restusers_last_total_tips = [];

        foreach ($firstusers as $value) {
            $firstusers_last_total[$value->id] = 0;
            $firstusers_last_total_price[$value->id] = 0;
            $firstusers_last_total_tips[$value->id] = 0;
        }
        foreach ($secondusers as $value) {
            $secondusers_last_total[$value->id] = 0;
            $secondusers_last_total_price[$value->id] = 0;
            $secondusers_last_total_tips[$value->id] = 0;
        }
        foreach ($restusers as $value) {
            $restusers_last_total[$value->id] = 0;
            $restusers_last_total_price[$value->id] = 0;
            $restusers_last_total_tips[$value->id] = 0;
        }

        $result = [];
        $memberShipCardsUsers = [];
        $discountUsers = [];

        $period = CarbonPeriod::create($date_from->copy()->startOfDay(), $date_to->copy()->startOfDay());
        foreach ($period as $day) {
            $date = $day->format('Y-m-d');
            $temp = [];
            foreach ($firstusers as $value) {
                $temp[$value->id] = 0;
            }
            foreach ($secondusers as $value) {
                $temp[$value->id] = 0;
            }
            foreach ($restusers as $value) {
                $temp[$value->id] = 0;
            }
            $result['price'][$date] = $temp;
            $result['tips'][$date] = $temp;
            $memberShipCardsUsers[$date] = $temp;
            $discountUsers[$date] = $temp;
            $vacationsWorkerIds[$date] = array_values(array_filter($vacationsWorkerDays, function ($e) use ($date) {
                return $e['day'] == $date;
            }));
            $temp = [];
            foreach ($vacationsWorkerIds[$date] as $item) {
                $temp[] = $item['worker_id'];
            }
            $vacationsWorkerIds[$date] = $temp;
        }

        if (isset($result['price']) && isset($result['tips'])) {
            $priceQuery = DB::table('bookings_details')
                ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
                ->whereNull('bookings.deleted_at')
                ->where('bookings_details.status', 'confirmed')
                ->whereBetween('bookings.booking_date', [$selected_date_from, $selected_date_to]);

            if ($branch_id_filter) {
                $priceQuery->where('bookings.branch_id', $branch_id_filter);
            }

            $priceRows = $priceQuery
                ->selectRaw('DATE(bookings.booking_date) as booking_day, bookings_details.worker_id, SUM(bookings_details.price) as total')
                ->groupBy(DB::raw('DATE(bookings.booking_date)'), 'bookings_details.worker_id')
                ->get();

            foreach ($priceRows as $row) {
                $booking_date_str = substr((string) $row->booking_day, 0, 10);
                if (!isset($result['price'][$booking_date_str][$row->worker_id])) {
                    continue;
                }
                $result['price'][$booking_date_str][$row->worker_id] += (float) $row->total;
            }

            $temp_sales_tips = Sale::query()
                ->whereBetween('created_at', [$date_from->copy()->startOfDay(), $date_to->copy()->endOfDay()])
                ->whereNotNull('worker_id')
                ->where('tip', '>', 0);

            if ($branch_id_filter) {
                $temp_sales_tips->where('branch_id', $branch_id_filter);
            }

            $tipRows = $temp_sales_tips
                ->selectRaw('DATE(created_at) as sale_day, worker_id, SUM(tip) as total')
                ->groupBy(DB::raw('DATE(created_at)'), 'worker_id')
                ->get();

            foreach ($tipRows as $sale) {
                $sale_date_str = substr((string) $sale->sale_day, 0, 10);
                if (!isset($result['tips'][$sale_date_str][$sale->worker_id])) {
                    continue;
                }
                $result['tips'][$sale_date_str][$sale->worker_id] += (float) $sale->total;
            }
        }

        if (!empty($result) && isset($result['price'])) {
            foreach ($result['price'] as $date => $workers_list) {
                foreach ($workers_list as $worker_id => $price) {
                    if (isset($memberShipCardsUsers[$date][$worker_id])) {
                        $result['price'][$date][$worker_id] -= $memberShipCardsUsers[$date][$worker_id];
                    }
                    if (isset($discountUsers[$date][$worker_id])) {
                        $result['price'][$date][$worker_id] -= $discountUsers[$date][$worker_id];
                    }
                }
            }
        }

        $template = (string) view('CenterUser.SubViews.Report.template.staff_report', compact(
            'result',
            'firstusers',
            'secondusers',
            'restusers',
            'firstusers_last_total',
            'firstusers_last_total_price',
            'firstusers_last_total_tips',
            'secondusers_last_total',
            'secondusers_last_total_price',
            'secondusers_last_total_tips',
            'restusers_last_total',
            'restusers_last_total_price',
            'restusers_last_total_tips',
            'vacationsWorkerIds'
        ));

        if (isset($request->is_pdf)) {
            $options = [
                'format' => 'A4',
                'orientation' => 'landscape',
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

                $pdf = Pdf::loadview('CenterUser.SubViews.Report.pdf.staff_report', compact(
                    'template',
                    'selected_date_from',
                    'selected_date_to'
                ), [], $options);

            return $pdf->stream('staff_report.pdf');
        }

        return view('CenterUser.SubViews.Report.staff_report', compact(
            'years',
            'template',
            'selected_year',
            'selected_month',
            'selected_date_from',
            'selected_date_to',
            'branches',
            'selected_branch',
            'request',
            'vacationsWorkerIds'
        ));
    }
}
