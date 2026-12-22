<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\GlobalProduct;
use App\Models\Service;
use App\Models\User;
use App\Services\DashboardCache;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function cp()
    {
        $data = DashboardCache::rememberAdmin(function () {
            $productsCount = GlobalProduct::query()->count();
            $servicesCount = Service::query()->count();
            $usersCount = User::query()->count();
            $centersCount = Center::query()->count();

            $from = Carbon::now()->subMonths(5)->startOfMonth();

            $usersByMonth = User::query()
                ->selectRaw('YEAR(created_at) as y, MONTH(created_at) as m, COUNT(*) as c')
                ->where('created_at', '>=', $from)
                ->groupByRaw('YEAR(created_at), MONTH(created_at)')
                ->get()
                ->keyBy(fn ($row) => $row->y.'-'.$row->m);

            $centersByMonth = Center::query()
                ->selectRaw('YEAR(created_at) as y, MONTH(created_at) as m, COUNT(*) as c')
                ->where('created_at', '>=', $from)
                ->groupByRaw('YEAR(created_at), MONTH(created_at)')
                ->get()
                ->keyBy(fn ($row) => $row->y.'-'.$row->m);

            $months = [];
            $usersTrend = [];
            $centersTrend = [];

            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $months[] = $month->translatedFormat('M');
                $key = $month->year.'-'.$month->month;
                $usersTrend[] = (int) ($usersByMonth[$key]->c ?? 0);
                $centersTrend[] = (int) ($centersByMonth[$key]->c ?? 0);
            }

            return [
                'productsCount' => $productsCount,
                'servicesCount' => $servicesCount,
                'usersCount' => $usersCount,
                'centersCount' => $centersCount,
                'chartMonths' => $months,
                'usersTrend' => $usersTrend,
                'centersTrend' => $centersTrend,
            ];
        });

        return view('Admin.SubViews.cp', $data);
    }
}
