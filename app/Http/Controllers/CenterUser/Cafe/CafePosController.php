<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeOrder;
use App\Models\PaymentMethod;
use App\Services\Cafe\CafeMenuService;
use App\Services\Cafe\CafeOrderService;
use Illuminate\Http\Request;

class CafePosController extends CafeController
{
    public function __construct(
        private CafeMenuService $menu,
        private CafeOrderService $orders
    ) {
    }

    public function index(Request $request)
    {
        $this->denyUnless('ACCESS_CAFE_POS');
        $branchId = $this->branchId($request);
        $catalog = $this->menu->catalogForBranch($branchId);
        $paymentMethods = PaymentMethod::query()->where('status', 1)->orderBy('id')->get();
        $draft = CafeOrder::query()
            ->with(['items.modifiers'])
            ->where('cashier_id', auth('center_user')->id())
            ->where('branch_id', $branchId)
            ->whereIn('status', [CafeOrder::STATUS_DRAFT, CafeOrder::STATUS_RESERVED, CafeOrder::STATUS_PAYMENT_PENDING])
            ->latest('id')
            ->first();
        $title = __('locale.cafe_pos');

        return view('CenterUser.SubViews.Cafe.pos', compact('catalog', 'paymentMethods', 'draft', 'branchId', 'title'));
    }

    public function start(Request $request)
    {
        $this->denyUnless('CREATE_CAFE_ORDERS');
        $order = $this->orders->createDraft($request->only(['branch_id', 'customer_id', 'order_type', 'notes']));

        return response()->json(['success' => true, 'order' => $order]);
    }

    public function addLine(Request $request, int $id)
    {
        $this->denyUnless('CREATE_CAFE_ORDERS');
        try {
            $order = CafeOrder::query()->findOrFail($id);
            $order = $this->orders->addLine($order, $request->validate([
                'menu_item_id' => 'required|integer',
                'variant_id' => 'nullable|integer',
                'quantity' => 'nullable|integer|min:1',
                'modifier_ids' => 'nullable|array',
                'discount' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string',
            ]));

            return response()->json(['success' => true, 'order' => $order]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function removeLine(int $id, int $lineId)
    {
        $this->denyUnless('CREATE_CAFE_ORDERS');
        $order = $this->orders->removeLine(CafeOrder::query()->findOrFail($id), $lineId);

        return response()->json(['success' => true, 'order' => $order]);
    }

    public function pay(Request $request, int $id)
    {
        $this->denyUnless('ACCESS_CAFE_POS');
        $data = $request->validate([
            'tenders' => 'required|array|min:1',
            'tenders.*.payment_method_id' => 'nullable|integer',
            'tenders.*.method_name' => 'nullable|string',
            'tenders.*.amount' => 'required|numeric|min:0.01',
            'tenders.*.idempotency_key' => 'nullable|string',
            'idempotency_key' => 'required|string',
            'confirmation_reference' => 'nullable|string',
        ]);

        try {
            $order = CafeOrder::query()->findOrFail($id);
            $order = $this->orders->startPayment($order, $data['tenders']);
            $order = $this->orders->confirmPayment($order, $data['idempotency_key'], $data['confirmation_reference'] ?? null);

            return response()->json([
                'success' => true,
                'order' => $order,
                'receipt_url' => $order->sale_id ? route('center_user.sales.print', ['id' => $order->sale_id, 'auto' => 1]) : null,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
