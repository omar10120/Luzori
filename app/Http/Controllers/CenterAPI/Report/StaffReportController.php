<?php

namespace App\Http\Controllers\CenterAPI\Report;

use App\Helpers\MyHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reports\StaffReport\StaffReportResource;
use Illuminate\Http\Request;
use App\Models\Vacation;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StaffReportController extends Controller
{
    public function staff(Request $request)
    {
        $selected_branch = $request->branch_id;
        $vacationsWorkerDays = Vacation::get()->toArray();
        $vacationsWorkerIds = [];
        $result = [];
        $memberShipCardsUsers = [];
        $discountUsers = [];

        if (!empty($request->year)) {
            $temp_users = Worker::query();
            if (get_user_role() != 1) {
                $temp_users->where('branch_id', auth('center_api')->user()->branch_id);
            }
            if (!empty($selected_branch)) {
                $temp_users->where('branch_id', $selected_branch);
            }

            $firstusers = $temp_users->skip(0)->take(16)->get();
            $secondusers = $temp_users->skip(16)->take(33)->get();
            $restusers = $temp_users->skip(33)->get();

            $days = cal_days_in_month(CAL_GREGORIAN, $request->month, $request->year);
            for ($i = 1; $i <= $days; $i++) {
                $month = ($request->month <= 9) ? "0" . $request->month : $request->month;
                $day = ($i <= 9) ? "0" . $i : $i;
                $date = $request->year . "-" . $month . "-" . $day;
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
                    return $e["day"] == $date;
                }));
                $temp = [];
                foreach ($vacationsWorkerIds[$date] as $item) {
                    $temp[] = $item["worker_id"];
                }
                $vacationsWorkerIds[$date] = $temp;
            }

            if (isset($result['price']) && isset($result['tips'])) {
                $monthStart = Carbon::create((int) $request->year, (int) $request->month, 1)->startOfMonth()->toDateString();
                $monthEnd = Carbon::create((int) $request->year, (int) $request->month, 1)->endOfMonth()->toDateString();

                $agg = DB::table('bookings_details')
                    ->join('bookings', 'bookings.id', '=', 'bookings_details.booking_id')
                    ->whereNull('bookings.deleted_at')
                    ->whereBetween('bookings.booking_date', [$monthStart.' 00:00:00', $monthEnd.' 23:59:59']);

                if (!empty($request->branch_id)) {
                    $agg->where('bookings.branch_id', $request->branch_id);
                }

                $rows = $agg
                    ->selectRaw('DATE(bookings.booking_date) as booking_day, bookings_details.worker_id, SUM(bookings_details.price) as price_total, SUM(bookings_details.tip) as tip_total')
                    ->groupBy(DB::raw('DATE(bookings.booking_date)'), 'bookings_details.worker_id')
                    ->get();

                foreach ($rows as $row) {
                    $booking_date_str = substr((string) $row->booking_day, 0, 10);
                    if (!isset($result['price'][$booking_date_str][$row->worker_id]) && !isset($result['tips'][$booking_date_str][$row->worker_id])) {
                        continue;
                    }
                    $result['price'][$booking_date_str][$row->worker_id] += (float) $row->price_total;
                    $result['tips'][$booking_date_str][$row->worker_id] += (float) $row->tip_total;
                }
            }

            if (!empty($result)) {
                foreach ($result as $date => $workers_list) {
                    foreach ($workers_list as $worker_id => $price) {
                        if (isset($memberShipCardsUsers[$date][$worker_id])) {
                            $result[$date][$worker_id] -= $memberShipCardsUsers[$date][$worker_id];
                        }
                        if (isset($discountUsers[$date][$worker_id])) {
                            $result[$date][$worker_id] -= $discountUsers[$date][$worker_id];
                        }
                    }
                }
            }
        }

        $data = [
            'result' => $result,
            'firstusers' => $firstusers,
            'secondusers' => $secondusers,
            'restusers' => $restusers,
            'vacationsWorkerIds' => $vacationsWorkerIds
        ];

        $data = StaffReportResource::make($data);
        return MyHelper::responseJSON(__('api.doneSuccessfully'), Response::HTTP_OK, $data);
    }
}
