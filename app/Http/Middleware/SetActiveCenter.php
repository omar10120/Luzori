<?php

namespace App\Http\Middleware;

use App\Helpers\MyHelper;
use App\Services\CenterLookup;
use App\Services\TenantDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SetActiveCenter
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('center_api/centers')) {
            return $next($request);
        }
        if ($request->is('center_api/auth/register')) {
            return $next($request);
        }   
        if ($request->is('center_api/centers/*')) {
            return $next($request);
        }   
        if ($request->is('app_api/booking/store')) {
            return $next($request);
        }
        if ($request->is('app_api/buyproducts') || $request->is('app_api/buyproducts/*')) {
            return $next($request);
        }
        if ($request->is('app_api/info')) {
            return $next($request);
        }
        if ($request->is('center_api/global-categories')) {
            return $next($request);
        }
        if ($request->is('center_api/payment/*')) {
            return $next($request);
        }   
        if ($request->is('center_api/services')) {
            return $next($request);
        }
          if ($request->is('center_api/banners')) {
            return $next($request);
        }
      

        $domain = $request->header('domain');
        if ($domain) {
            $center = CenterLookup::byDomain($domain);
            if ($center) {
                if ($center->expire_date && now()->gt($center->expire_date)) {
                    return MyHelper::responseJSON(__('api.center_expired'), Response::HTTP_PAYMENT_REQUIRED);
                }
                TenantDatabase::switch($center->database);
                return $next($request);
            }
            
        }
        return MyHelper::responseJSON(__('api.domain_dont_exists'), Response::HTTP_BAD_REQUEST);
    }
}
