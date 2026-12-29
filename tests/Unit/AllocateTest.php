<?php

namespace Tests\Unit;

use App\Services\TotalsService;
use PHPUnit\Framework\TestCase;

class AllocateTest extends TestCase
{
    public function test_parts_always_add_up_to_the_amount(): void
    {
        $t = new TotalsService;
        foreach ([[100, [1, 1, 1]], [1, [5, 5]], [999, [333, 333, 334]], [7, [0, 3, 4]], [10, [0, 0, 0]]] as [$amount, $weights]) {
            $parts = $t->allocate($amount, $weights);
            $this->assertSame(array_sum($weights) > 0 ? $amount : 0, array_sum($parts), json_encode([$amount, $weights]));
        }
    }

    public function test_zero_weight_gets_nothing(): void
    {
        $this->assertSame([0, 50, 0], (new TotalsService)->allocate(50, [0, 10, 0]));
    }

    public function test_discount_never_exceeds_the_base(): void
    {
        $t = new TotalsService;
        $this->assertSame(1000, $t->discountOf(1000, 'fixed', 99999 / 100 * 100));
        $this->assertSame(500, $t->discountOf(1000, 'percent', 50));
        $this->assertSame(0, $t->discountOf(1000, null, 50));
        $this->assertSame(1000, $t->discountOf(1000, 'percent', 400));
    }
}
