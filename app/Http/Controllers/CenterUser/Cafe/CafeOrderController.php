<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeOrder;
use App\Services\Cafe\CafeBranchScope;
use App\Services\Cafe\CafeOrderService;
use App\Services\Cafe\CafeRefundService;
use Illuminate\Http\Request;

class CafeOrderController extends CafeController
{
    public function __construct(
        private CafeOrderService $orders,
        private CafeRefundService $refunds
    ) {
    }

    public function index(Request $request)
    {
        $this->denyUnless('VIEW_CAFE_ORDERS');
        $query = CafeOrder::query()->with(['items', 'cashier', 'branch.translation'])->latest('id');
        $locked = app(CafeBranchScope::class)->lockedBranchId();
        if ($locked) {
            $query->where('branch_id', $locked);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        $orders = $query->paginate(30);
        $title = __('locale.cafe_orders');

        return view('CenterUser.SubViews.Cafe.orders', compact('orders', 'title'));
    }

    public function show(int $id)
    {
        $this->denyUnless('VIEW_CAFE_ORDERS');
        $order = CafeOrder::query()->with([
            'items.modifiers',
            'items.recipeSnapshots.product.translation',
            'payments',
            'refunds.items',
            'histories',
            'sale',
            'tickets.station',
        ])->findOrFail($id);
        app(CafeBranchScope::class)->assertBranch((int) $order->branch_id);
        $title = $order->order_number;

        return view('CenterUser.SubViews.Cafe.order_show', compact('order', 'title'));
    }

    public function cancel(Request $request, int $id)
    {
        $this->denyUnless('CANCEL_CAFE_ORDERS');
        try {
            $this->orders->cancel(CafeOrder::query()->findOrFail($id), $request->input('reason'));
            return back()->with('success', __('general.success'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(Request $request, int $id)
    {
        $this->denyUnless('REFUND_CAFE_ORDERS');
        try {
            $this->refunds->refund(CafeOrder::query()->findOrFail($id), $request->all());
            return back()->with('success', __('general.success'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approveRefund(int $id, int $refundId)
    {
        $this->denyUnless('REFUND_CAFE_ORDERS');
        $order = CafeOrder::query()->findOrFail($id);
        $refund = $order->refunds()->findOrFail($refundId);
        $this->refunds->approve($refund);

        return back()->with('success', __('general.success'));
    }
}
