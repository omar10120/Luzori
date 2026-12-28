<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeEventOutbox;
use App\Models\CafeKitchenStation;
use App\Models\CafeUnit;
use App\Models\CafeUnitConversion;
use App\Models\Setting;
use App\Services\Cafe\CafeOutboxDispatcher;
use Illuminate\Http\Request;

class CafeSettingsController extends CafeController
{
    public function index()
    {
        $this->denyUnless('MANAGE_CAFE_SETTINGS');
        $stations = CafeKitchenStation::query()->orderBy('display_order')->get();
        $units = CafeUnit::query()->orderBy('code')->get();
        $conversions = CafeUnitConversion::query()->orderBy('from_unit')->get();
        $failedOutbox = CafeEventOutbox::query()->where('status', CafeEventOutbox::STATUS_FAILED)->latest('id')->limit(50)->get();
        $refundApproval = Setting::query()->where('key', 'cafe_refund_requires_approval')->value('value');
        $title = __('locale.cafe_settings');

        return view('CenterUser.SubViews.Cafe.settings', compact(
            'stations',
            'units',
            'conversions',
            'failedOutbox',
            'refundApproval',
            'title'
        ));
    }

    public function save(Request $request)
    {
        $this->denyUnless('MANAGE_CAFE_SETTINGS');
        Setting::query()->updateOrCreate(
            ['key' => 'cafe_refund_requires_approval'],
            ['value' => $request->boolean('cafe_refund_requires_approval') ? '1' : '0']
        );

        if ($request->filled('station_id')) {
            CafeKitchenStation::query()->whereKey((int) $request->input('station_id'))->update([
                'name' => $request->input('station_name'),
                'name_ar' => $request->input('station_name_ar'),
                'is_active' => $request->boolean('station_active'),
            ]);
        }

        return back()->with('success', __('general.success'));
    }

    public function retryOutbox(int $id, CafeOutboxDispatcher $dispatcher)
    {
        $this->denyUnless('MANAGE_CAFE_SETTINGS');
        $dispatcher->retry($id);

        return back()->with('success', __('general.success'));
    }
}
