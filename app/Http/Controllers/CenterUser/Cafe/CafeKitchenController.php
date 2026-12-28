<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeKitchenStation;
use App\Services\Cafe\CafeKitchenService;
use App\Services\Cafe\CafeOutboxDispatcher;
use Illuminate\Http\Request;

class CafeKitchenController extends CafeController
{
    public function __construct(
        private CafeKitchenService $kitchen,
        private CafeOutboxDispatcher $outbox
    ) {
    }

    public function index(Request $request)
    {
        $this->denyUnless('ACCESS_CAFE_KITCHEN');
        $branchId = $this->branchId($request);
        $this->outbox->dispatchPending(30, $branchId);
        $stations = CafeKitchenStation::query()->where('is_active', true)->orderBy('display_order')->get();
        $stationId = $request->filled('station_id') ? (int) $request->input('station_id') : null;
        $tickets = $this->kitchen->board($stationId, $branchId);
        $title = __('locale.cafe_kitchen');

        return view('CenterUser.SubViews.Cafe.kitchen', compact('stations', 'tickets', 'stationId', 'branchId', 'title'));
    }

    public function start(int $id)
    {
        $this->denyUnless('UPDATE_CAFE_KITCHEN');
        $this->kitchen->startTicket($id);

        return back()->with('success', __('general.success'));
    }

    public function ready(int $id)
    {
        $this->denyUnless('UPDATE_CAFE_KITCHEN');
        $this->kitchen->markTicketReady($id);

        return back()->with('success', __('general.success'));
    }

    public function complete(int $orderId)
    {
        $this->denyUnless('UPDATE_CAFE_KITCHEN');
        $this->kitchen->completeOrder($orderId);

        return back()->with('success', __('general.success'));
    }

    public function remake(int $itemId)
    {
        $this->denyUnless('UPDATE_CAFE_KITCHEN');
        $this->kitchen->remakeItem($itemId);

        return back()->with('success', __('general.success'));
    }
}
