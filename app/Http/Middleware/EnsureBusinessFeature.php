<?php

namespace App\Http\Middleware;

use App\Business\BusinessProfileResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessFeature
{
    public function __construct(private BusinessProfileResolver $profileResolver)
    {
    }

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $profile = $this->profileResolver->resolveCurrentCenter();

        abort_unless($profile->hasFeature($feature), 403);

        return $next($request);
    }
}
