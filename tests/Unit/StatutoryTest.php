<?php

namespace Tests\Unit;

use App\Services\StatutoryService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatutoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
    }

    public function test_paye_follows_the_bands_and_relief(): void
    {
        $s = new StatutoryService;
        // 100,000 gross: NSSF 6,000; SHIF 2,750; housing 1,500; taxable 89,750
        $r = $s->compute(10000000);
        $this->assertSame(600000, $r['nssf_cents']);
        $this->assertSame(275000, $r['shif_cents']);
        $this->assertSame(150000, $r['ahl_cents']);
        $this->assertSame(8975000, $r['taxable_cents']);
        // tax: 24,000 x 10% + 8,333 x 25% + (89,750 - 32,333) x 30% = 2,400 + 2,083.25 + 17,225.1 = 21,708.35 - relief 2,400
        $this->assertEqualsWithDelta(1930835, $r['paye_cents'], 2);
    }

    public function test_nssf_is_capped_and_shif_has_a_minimum(): void
    {
        $s = new StatutoryService;
        $this->assertSame((int) round(10800000 * 0.06), $s->compute(50000000)['nssf_cents']);
        $this->assertSame(30000, $s->compute(500000)['shif_cents']);   // 2.75% of 5,000 is below the 300 minimum
        $this->assertSame(0, $s->compute(0)['paye_cents']);
    }
}
