<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeOrder;
use App\Models\CafeOrderItem;
use App\Models\CafeRefund;
use App\Services\Cafe\CafeBranchScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CafeReportController extends CafeController
{
    public function index(Request $request)
    {
        $this->denyUnless('VIEW_CAFE_REPORTS');
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $locked = app(CafeBranchScope::class)->lockedBranchId();
        $branchId = $locked ?: ($request->filled('branch_id') ? (int) $request->input('branch_id') : null);

        $orders = CafeOrder::query()
            ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $summary = [
            'orders' => (clone $orders)->count(),
            'paid_total' => (clone $orders)->where('payment_status', CafeOrder::PAYMENT_PAID)->sum('total'),
            'refunds' => CafeRefund::query()
                ->where('status', 'approved')
                ->whereHas('order', function ($q) use ($from, $to, $branchId) {
                    $q->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                        ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
                })
                ->sum('amount'),
        ];

        $topItems = CafeOrderItem::query()
            ->select('item_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as total'))
            ->whereHas('order', function ($q) use ($from, $to, $branchId) {
                $q->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                    ->where('payment_status', CafeOrder::PAYMENT_PAID)
                    ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
            })
            ->groupBy('item_name')
            ->orderByDesc('qty')
            ->limit(20)
            ->get();

        $title = __('locale.cafe_reports');

        return view('CenterUser.SubViews.Cafe.reports', compact('summary', 'topItems', 'from', 'to', 'title'));
    }
}
