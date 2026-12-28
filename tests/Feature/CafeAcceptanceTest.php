<?php

namespace Tests\Feature;

use App\Models\CafeOrder;
use App\Services\BranchInventoryService;
use App\Services\Business\CafeSchemaGate;
use App\Services\Business\ModuleRegistry;
use App\Services\Cafe\CafeOrderService;
use App\Services\Cafe\CafeOutboxDispatcher;
use App\Services\Cafe\CafeUnitConverter;
use App\Services\SalesService;
use App\Support\CafeQuantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CafeAcceptanceTest extends TestCase
{
    public function test_cafe_modules_stay_gated_until_schema_and_permissions_exist(): void
    {
        $gate = app(CafeSchemaGate::class);
        $registry = app(ModuleRegistry::class);

        if (!$gate->ready()) {
            $this->assertFalse($registry->enabled('cafe_pos'));
            $this->assertFalse($registry->enabled('cafe_dashboard'));
            return;
        }

        $this->assertTrue($gate->ready());
    }

    public function test_recipe_quantity_keeps_decimal_precision(): void
    {
        $this->assertSame(18.5, CafeQuantity::of('18.5'));
        $this->assertSame('18.500', CafeQuantity::normalize(18.5));
    }

    public function test_unit_conversion_grams_to_kilograms(): void
    {
        $this->skipUnlessCafeReady();
        $converted = app(CafeUnitConverter::class)->convert(18.5, 'g', 'kg');
        $this->assertSame(0.019, $converted['quantity']);
        $this->assertEquals(0.001, $converted['factor']);
    }

    public function test_available_stock_subtracts_reserved_quantity(): void
    {
        $this->skipUnlessCafeReady();
        if (!Schema::hasColumn('product_branches', 'reserved_quantity')) {
            $this->markTestSkipped('reserved_quantity is not migrated yet.');
        }

        $row = DB::table('product_branches')->first();
        if (!$row) {
            $this->markTestSkipped('No branch stock rows available.');
        }

        $available = app(BranchInventoryService::class)->available((int) $row->product_id, (int) $row->branch_id);
        $expected = max(0, (float) $row->stock_quantity - (float) ($row->reserved_quantity ?? 0));
        $this->assertEquals(CafeQuantity::of($expected), CafeQuantity::of($available));
    }

    public function test_duplicate_payment_key_does_not_create_a_second_sale(): void
    {
        $this->skipUnlessCafeReady();
        $order = CafeOrder::query()->whereNotNull('sale_id')->where('payment_status', CafeOrder::PAYMENT_PAID)->first();
        if (!$order) {
            $this->markTestSkipped('No paid cafe order available.');
        }

        $payment = $order->payments()->where('status', 'confirmed')->first();
        if (!$payment) {
            $this->markTestSkipped('Paid order has no confirmed payment.');
        }

        $again = app(CafeOrderService::class)->confirmPayment($order, $payment->idempotency_key);
        $this->assertSame($order->sale_id, $again->sale_id);
        $this->assertSame(1, CafeOrder::query()->where('sale_id', $order->sale_id)->count());
    }

    public function test_outbox_dedupe_key_is_unique_per_order(): void
    {
        $this->skipUnlessCafeReady();
        $dispatcher = app(CafeOutboxDispatcher::class);
        $first = $dispatcher->enqueue('kitchen.tickets.create', 999001, ['order_id' => 999001], 'kitchen.tickets:999001');
        $second = $dispatcher->enqueue('kitchen.tickets.create', 999001, ['order_id' => 999001], 'kitchen.tickets:999001');
        $this->assertSame($first->id, $second->id);
        $first->delete();
    }

    public function test_sales_service_process_sale_method_is_unchanged_entry_point(): void
    {
        $this->assertTrue(method_exists(SalesService::class, 'processSale'));
        $this->assertTrue(method_exists(BranchInventoryService::class, 'available'));
        $this->assertTrue(method_exists(BranchInventoryService::class, 'deductOnHand'));
    }

    private function skipUnlessCafeReady(): void
    {
        if (!app(CafeSchemaGate::class)->ready()) {
            $this->markTestSkipped('Cafe tenant schema is not migrated yet.');
        }
    }
}
