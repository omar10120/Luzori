<?php

namespace App\Http\Controllers\CenterUser;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\Center;
use App\Models\CenterUser;
use App\Models\DeviceSession;
use App\Models\TrustedDevice;
use App\Services\CenterLookup;
use App\Services\TrustedDeviceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class TrustedDeviceController extends Controller
{
    public function __construct(private TrustedDeviceService $devices)
    {
    }

    public function index()
    {
        $center = $this->currentCenter();
        abort_unless($center && ($center->trusted_devices_enabled ?? false), 404);

        $devices = TrustedDevice::query()
            ->where('center_id', $center->id)
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get();

        $pendingOtps = \App\Models\DeviceOtpCode::query()
            ->where('center_id', $center->id)
            ->whereNull('used_at')
            ->where('expires_at', '>=', now())
            ->orderByDesc('id')
            ->get()
            ->unique(fn ($row) => $row->device_uuid . ':' . $row->user_id)
            ->values();

        $sessions = DeviceSession::query()
            ->with('device')
            ->where('center_id', $center->id)
            ->where('is_active', true)
            ->orderByDesc('started_at')
            ->get();

        $logs = AuthLog::query()
            ->where('center_id', $center->id)
            ->whereIn('action', ['login_success', 'login_failed'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $devicesByUuid = $devices->keyBy('device_uuid');
        $userNames = $this->userNames(
            $devices->pluck('user_id')
                ->merge($pendingOtps->pluck('user_id'))
                ->merge($sessions->pluck('user_id'))
                ->merge($logs->pluck('user_id'))
                ->unique()
                ->filter()
                ->all()
        );

        $title = __('field.trusted_devices');
        $menu = __('locale.mainsettings');
        $menu_link = route('center_user.mainsettings.index');

        return view('CenterUser.SubViews.TrustedDevice.index', compact(
            'center',
            'devices',
            'pendingOtps',
            'userNames',
            'sessions',
            'logs',
            'devicesByUuid',
            'title',
            'menu',
            'menu_link'
        ));
    }

    public function destroy($id)
    {
        $center = $this->currentCenter();
        abort_unless($center && ($center->trusted_devices_enabled ?? false), 404);

        $device = TrustedDevice::query()
            ->where('center_id', $center->id)
            ->where('id', $id)
            ->firstOrFail();

        $this->devices->deleteDevice($device, 'Deleted from center settings');

        return back()->with('success', __('admin.operation_done_successfully'));
    }

    public function block($id)
    {
        $center = $this->currentCenter();
        abort_unless($center && ($center->trusted_devices_enabled ?? false), 404);

        $device = TrustedDevice::query()
            ->where('center_id', $center->id)
            ->where('id', $id)
            ->firstOrFail();

        $this->devices->blockDevice($device, 'Blocked from center settings');

        return back()->with('success', __('admin.operation_done_successfully'));
    }

    public function unblock($id)
    {
        $center = $this->currentCenter();
        abort_unless($center && ($center->trusted_devices_enabled ?? false), 404);

        $device = TrustedDevice::query()
            ->where('center_id', $center->id)
            ->where('id', $id)
            ->firstOrFail();

        $this->devices->unblockDevice($device);

        return back()->with('success', __('admin.operation_done_successfully'));
    }

    public function resolveLocation(Request $request)
    {
        $center = $this->currentCenter();
        abort_unless($center && ($center->trusted_devices_enabled ?? false), 404);

        $lat = $request->input('latitude');
        $lng = $request->input('longitude');
        if (is_numeric($lat) && is_numeric($lng)) {
            return response()->json([
                'success' => true,
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
            ]);
        }

        $ip = (string) $request->input('ip', '');
        $geo = $this->devices->resolveGeoFromIp($ip !== '' ? $ip : null);

        if ($geo['latitude'] === null || $geo['longitude'] === null) {
            return response()->json([
                'success' => false,
                'message' => __('field.no_location'),
            ], 404);
        }

        return response()->json([
            'success' => true,
            'latitude' => $geo['latitude'],
            'longitude' => $geo['longitude'],
        ]);
    }

    private function currentCenter(): ?Center
    {
        $domain = session('active_center_domain');
        if ($domain) {
            return CenterLookup::byDomain($domain);
        }

        $dbName = Config::get('database.connections.mysql.database');

        return CenterLookup::byDatabase($dbName);
    }

    private function userNames(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        return CenterUser::withTrashed()
            ->whereIn('id', $ids)
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(fn ($user) => [$user->id => ($user->name ?: $user->email)])
            ->all();
    }
}
