<?php

namespace App\Services\Business;

use App\Models\Center;
use App\Services\CenterLookup;
use Illuminate\Http\Request;

class LocalCenterResolver
{
    public function resolve(?Request $request = null): ?Center
    {
        $request ??= request();

        $sessionDomain = session('active_center_domain');
        if (is_string($sessionDomain) && $sessionDomain !== '') {
            $center = CenterLookup::byDomain($sessionDomain);
            if ($center) {
                return $center;
            }
        }

        $envDomain = env('LOCAL_CENTER_DOMAIN');
        if (is_string($envDomain) && $envDomain !== '') {
            $center = CenterLookup::byDomain($envDomain);
            if ($center) {
                return $center;
            }
        }

        $user = auth('center_user')->user();
        if ($user) {
            $database = config('database.connections.mysql.database');
            $central = config('database.connections.central.database') ?: env('DB_DATABASE');
            if ($database && $database !== $central) {
                $center = Center::query()->where('database', $database)->first();
                if ($center) {
                    return $center;
                }
            }
        }

        $headerDomain = $request->header('domain');
        if (is_string($headerDomain) && $headerDomain !== '') {
            return CenterLookup::byDomain($headerDomain);
        }

        return null;
    }
}
