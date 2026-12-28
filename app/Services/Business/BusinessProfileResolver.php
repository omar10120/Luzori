<?php

namespace App\Services\Business;

use App\Models\Center;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class BusinessProfileResolver
{
    public function resolve(?Request $request = null): ?Center
    {
        $request ??= request();

        $center = $this->resolveActiveTenant($request);
        if ($center) {
            return $center;
        }

        return $this->resolveRequestedCenter($request);
    }

    public function businessType(?Request $request = null): string
    {
        $center = $this->resolve($request);
        $type = $center?->business_type ?: config('business_profiles.default', 'salon');

        if (!in_array($type, config('business_profiles.types', []), true)) {
            return config('business_profiles.default', 'salon');
        }

        return $type;
    }

    public function profile(?Request $request = null): array
    {
        $type = $this->businessType($request);

        return config('business_profiles.profiles.' . $type, config('business_profiles.profiles.salon', []));
    }

    private function resolveActiveTenant(Request $request): ?Center
    {
        $domain = $request->header('domain') ?: session('active_center_domain');
        if ($domain) {
            $center = Center::query()->where('domain', $domain)->first();
            if ($center) {
                return $center;
            }
        }

        $host = $request->getHost();
        if (in_array($host, ['127.0.0.1', 'localhost'], true)) {
            $center = Center::query()->where('domain', 'center_b4')->first();
            if ($center) {
                return $center;
            }
        }

        $parts = explode('.', $host);
        if (count($parts) > 2) {
            $subdomain = $parts[0] === 'www' ? ($parts[1] ?? null) : $parts[0];
            if ($subdomain && $subdomain !== 'dashboard') {
                $center = Center::query()->where('domain', $subdomain)->first();
                if ($center) {
                    return $center;
                }
            }
        }

        $database = Config::get('database.connections.mysql.database');
        $central = Config::get('database.connections.central.database') ?: env('DB_DATABASE');
        if ($database && $database !== $central) {
            return Center::query()->where('database', $database)->first();
        }

        return null;
    }

    private function resolveRequestedCenter(Request $request): ?Center
    {
        if (!$request->is('app_api/*') && !$request->is('center_api/centers/*')) {
            return null;
        }

        $centerId = $request->route('centerId')
            ?? $request->route('center_id')
            ?? $request->input('center_id')
            ?? $request->query('center_id');

        if ($centerId) {
            $center = Center::query()->find((int) $centerId);
            if ($center) {
                return $center;
            }
        }

        $routeId = $request->route('id');
        if ($routeId && $request->is('center_api/centers/*')) {
            return Center::query()->find((int) $routeId);
        }

        return null;
    }
}
