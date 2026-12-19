<?php

namespace App\Http\Controllers\CenterUser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Vacation;
use App\Models\Worker;
use App\Models\Sale;
use App\Models\SaleTip;
use App\Models\ReportSetting;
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

        $temp_report = Booking::whereBetween('booking_date', [$selected_date_from, $selected_date_to])
            ->whereHas('details', function ($query) {
                $query->where('status', 'confirmed');
            })
            ->with(['details' => function ($query) {
                $query->where('status', 'confirmed');
            }]);

        if ($branch_id_filter) {
            $temp_report->where('branch_id', $branch_id_filter);
        }
        $report = $temp_report->get();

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
            if (!$report->isEmpty()) {
                foreach ($report as $value) {
                    $booking_date_str = $value->booking_date->format('Y-m-d');
                    if (isset($result['price'][$booking_date_str]) && isset($result['tips'][$booking_date_str])) {
                        if (!$value->details->isEmpty()) {
                            foreach ($value->details as $detail) {
                                if (!isset($result['price'][$booking_date_str][$detail->worker_id]) && !isset($result['tips'][$booking_date_str][$detail->worker_id])) {
                                    continue;
                                }
                                $result['price'][$booking_date_str][$detail->worker_id] += $detail->price;
                            }
                        }
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | NEW (post-patch): tips come from sale_tips
            |--------------------------------------------------------------------------
            | One row per worker. Bucket by the SALE's creation date (same as the
            | old logic used sales.created_at), so tip history lines up with the
            | day the sale was rung up.
            */
            $temp_sale_tips_new = SaleTip::query()
            ->join('sales', 'sales.id', '=', 'sale_tips.sale_id')
            ->whereNull('sales.deleted_at')          // ✅ ignore deleted sales
            ->whereBetween('sales.created_at', [$date_from->copy()->startOfDay(), $date_to->copy()->endOfDay()])
            ->where('sale_tips.tip', '>', 0);

            if ($branch_id_filter) {
                $temp_sale_tips_new->where('sales.branch_id', $branch_id_filter);
            }

            foreach ($temp_sale_tips_new->get([
                'sale_tips.worker_id',
                'sale_tips.tip',
                'sales.created_at as sale_created_at',
            ]) as $saleTip) {
                $sale_date_str = Carbon::parse($saleTip->sale_created_at)->format('Y-m-d');
                if (!isset($result['tips'][$sale_date_str][$saleTip->worker_id])) {
                    continue;
                }
                $result['tips'][$sale_date_str][$saleTip->worker_id] += (float) $saleTip->tip;
            }

            /*
            |--------------------------------------------------------------------------
            | LEGACY (pre-patch): tips still stored on sales.worker_id + sales.tip
            |--------------------------------------------------------------------------
            | Kept so historical records that predate the sale_tips table still
            | appear in the report. whereNotExists prevents double-counting on any
            | sale that has BOTH a legacy sales.worker_id AND sale_tips rows.
            */
            $temp_sales_tips_legacy = Sale::query()
                ->whereBetween('created_at', [$date_from->copy()->startOfDay(), $date_to->copy()->endOfDay()])
                ->whereNotNull('worker_id')
                ->where('tip', '>', 0)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('sale_tips')
                        ->whereColumn('sale_tips.sale_id', 'sales.id');
                });

            if ($branch_id_filter) {
                $temp_sales_tips_legacy->where('branch_id', $branch_id_filter);
            }

            foreach ($temp_sales_tips_legacy->get(['worker_id', 'tip', 'created_at']) as $sale) {
                $sale_date_str = Carbon::parse($sale->created_at)->format('Y-m-d');
                if (!isset($result['tips'][$sale_date_str][$sale->worker_id])) {
                    continue;
                }
                $result['tips'][$sale_date_str][$sale->worker_id] += (float) $sale->tip;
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
        $reportSettings = ReportSetting::firstOrCreate([]);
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
            'vacationsWorkerIds',
            'reportSettings' 
        ));

        if (isset($request->is_pdf)) {
            $options = [
                'orientation' => 'landscape',
                'format' => 'A3', // or use [420, 297] for custom mm size
                'margin_top' => 5,
                'margin_bottom' => 5,
                'margin_left' => 5,
                'margin_right' => 5,
                'dpi' => 120,
                'default_font' => 'Poppins', // or your preferred font
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
                'isRemoteEnabled' => true,
                'tempDir' => storage_path('app/pdf-temp'),
            ];
                // $pdf = Pdf::loadHTML($template)->setPaper('a3', 'landscape')->setOptions($options);
                $pdf = Pdf::loadHTML($template, [], $options);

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