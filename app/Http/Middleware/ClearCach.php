<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ClearCach
{
    /**
     * Intentionally a no-op.
     * Clearing the application cache on every request disabled Laravel caching
     * and caused severe slowdown under load.
     */
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }
}
