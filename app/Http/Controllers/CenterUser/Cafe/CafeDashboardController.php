<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeOrder;
use App\Models\CafePreparationTicket;
use Illuminate\Http\Request;

class CafeDashboardController extends CafeController
{
    public function index(Request $request)
    {
        $this->denyUnless('VIEW_CAFE_DASHBOARD');
        $branchId = $this->safeBranchId($request);
        $today = now()->toDateString();

        $orders = CafeOrder::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $stats = [
            'today_orders' => (clone $orders)->whereDate('created_at', $today)->count(),
            'today_sales' => (clone $orders)->whereDate('created_at', $today)->where('payment_status', CafeOrder::PAYMENT_PAID)->sum('total'),
            'open_orders' => (clone $orders)->whereIn('status', [
                CafeOrder::STATUS_SUBMITTED,
                CafeOrder::STATUS_PREPARING,
                CafeOrder::STATUS_READY,
            ])->count(),
            'kitchen_tickets' => CafePreparationTicket::query()
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->count(),
        ];

        $latest = (clone $orders)->with('items')->latest('id')->limit(8)->get();
        $title = __('locale.cafe_dashboard');

        return view('CenterUser.SubViews.Cafe.dashboard', compact('stats', 'latest', 'title', 'branchId'));
    }

    private function safeBranchId(Request $request): ?int
    {
        try {
            return $this->branchId($request);
        } catch (\Throwable $e) {
            return app(\App\Services\Cafe\CafeBranchScope::class)->lockedBranchId();
        }
    }
}
