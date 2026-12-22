<?php

namespace Tests\Unit;

use App\Http\Middleware\ClearCach;
use App\Services\CenterLookup;
use App\Services\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CachePerformanceTest extends TestCase
{
    public function test_clear_cache_middleware_keeps_existing_cache(): void
    {
        Cache::put('performance-keep', 'alive', 60);

        $response = (new ClearCach())->handle(
            Request::create('/'),
            fn () => response('ok')
        );

        $this->assertSame('ok', $response->getContent());
        $this->assertSame('alive', Cache::get('performance-keep'));
    }

    public function test_center_lookup_returns_null_for_empty_domain(): void
    {
        $this->assertNull(CenterLookup::byDomain(null));
        $this->assertNull(CenterLookup::byDomain(''));
        $this->assertNull(CenterLookup::byDatabase(''));
    }

    public function test_dashboard_cache_version_bumps_for_tenant(): void
    {
        config(['database.connections.mysql.database' => 'tenant_perf_test']);

        $first = DashboardCache::tenantKey('full');
        DashboardCache::bumpTenant('tenant_perf_test');
        $second = DashboardCache::tenantKey('full');

        $this->assertNotSame($first, $second);
    }
}
