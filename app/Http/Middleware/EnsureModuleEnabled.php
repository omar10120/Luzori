<?php

namespace App\Http\Middleware;

use App\Helpers\MyHelper;
use App\Services\Business\BusinessProfileResolver;
use App\Services\Business\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(
        private ModuleRegistry $modules,
        private BusinessProfileResolver $resolver
    ) {
    }

    public function handle(Request $request, Closure $next, string $module): Response
    {
        // App booking list without a center_id spans many tenants; keep read access.
        if ($request->is('app_api/booking/list') && !$request->filled('center_id') && !$request->query('center_id')) {
            return $next($request);
        }

        $center = $this->resolver->resolve($request);

        if (!$center) {
            return $this->deny($request);
        }

        if (!$this->modules->enabled($module, $request)) {
            return $this->deny($request);
        }

        return $next($request);
    }

    private function deny(Request $request): Response
    {
        $message = __('field.module_not_available');

        if ($request->expectsJson() || $request->is('center_api/*') || $request->is('app_api/*')) {
            return MyHelper::responseJSON($message, Response::HTTP_FORBIDDEN);
        }

        abort(403, $message);
    }
}
