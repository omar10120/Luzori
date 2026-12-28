<?php

namespace Tests\Feature;

use App\Services\Business\BusinessProfileResolver;
use App\Services\Business\ModuleRegistry;
use App\Services\SalesService;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SalonRegressionTest extends TestCase
{
    public function test_salon_checkout_entry_points_still_exist(): void
    {
        $this->assertTrue(method_exists(SalesService::class, 'processSale'));
        $this->assertTrue(Route::has('center_user.sales.cart'));
        $this->assertTrue(Route::has('center_user.sales.process-payment'));
        $this->assertTrue(Route::has('center_user.sales.print'));
        $this->assertTrue(Route::has('center_user.reports.bookings-calendar'));
    }

    public function test_salon_profile_keeps_booking_modules(): void
    {
        $modules = config('business_profiles.profiles.salon.modules');
        $this->assertContains('bookings', $modules);
        $this->assertContains('booking_calendar', $modules);
        $this->assertContains('services', $modules);
        $this->assertNotContains('cafe_pos', $modules);
    }

    public function test_coffee_profile_does_not_enable_salon_booking_modules(): void
    {
        $modules = config('business_profiles.profiles.coffee_shop.modules');
        $this->assertNotContains('bookings', $modules);
        $this->assertNotContains('booking_calendar', $modules);
        $this->assertContains('cafe_pos', $modules);
        $this->assertContains('sales', $modules);
    }

    public function test_module_registry_reads_profile_modules(): void
    {
        $registry = app(ModuleRegistry::class);
        $this->assertTrue(method_exists($registry, 'enabled'));
        $this->assertTrue(method_exists(BusinessProfileResolver::class, 'businessType'));
    }
}
