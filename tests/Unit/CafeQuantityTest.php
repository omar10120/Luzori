<?php

namespace Tests\Unit;

use App\Services\Cafe\CafeOrderStateMachine;
use App\Support\CafeQuantity;
use PHPUnit\Framework\TestCase;

class CafeQuantityTest extends TestCase
{
    public function test_recipe_precision_keeps_three_decimals(): void
    {
        $this->assertSame(18.5, CafeQuantity::of(18.5));
        $this->assertSame('18.500', CafeQuantity::normalize(18.5));
        $this->assertSame(0.019, CafeQuantity::convert(18.5, 0.001));
        $this->assertNotSame(18.0, CafeQuantity::of(18.5));
        $this->assertNotSame(19.0, CafeQuantity::of(18.5));
    }

    public function test_half_up_rounding_happens_after_conversion(): void
    {
        $this->assertSame(1.235, CafeQuantity::of(1.2346));
        $this->assertSame(1.234, CafeQuantity::of(1.2344));
    }

    public function test_state_machine_allows_happy_path_only(): void
    {
        $this->assertContains('reserved', CafeOrderStateMachine::TRANSITIONS['draft']);
        $this->assertContains('paid', CafeOrderStateMachine::TRANSITIONS['payment_pending']);
        $this->assertNotContains('completed', CafeOrderStateMachine::TRANSITIONS['draft']);
    }
}
