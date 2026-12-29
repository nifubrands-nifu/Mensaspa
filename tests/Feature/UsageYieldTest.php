<?php

namespace Tests\Feature;

use App\Models\OrderItemUsage;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceConsumable;
use App\Models\Staff;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\UsageService;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsageYieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_recorded_use_comes_off_stock_and_is_kept_per_therapist(): void
    {
        $this->seed(DatabaseSeeder::class);
        Settings::setMany(['tax_enabled' => false, 'round_to_whole' => false]);
        $owner = Staff::where('role', 'owner')->first();
        $th = Staff::create(['name' => 'T', 'role' => 'therapist', 'is_therapist' => true, 'pay_type' => 'commission', 'active' => true]);
        $cat = ServiceCategory::create(['name' => 'Massage', 'kind' => 'service']);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Swedish', 'duration_min' => 60, 'price_cents' => 300000, 'active' => true]);
        $oil = Product::create(['name' => 'Oil', 'kind' => 'consumable', 'unit' => 'ml', 'cost_cents' => 100, 'stock_qty' => 1000, 'track_stock' => true, 'active' => true]);
        ServiceConsumable::create(['service_id' => $svc->id, 'product_id' => $oil->id, 'qty' => 20]);

        $orders = app(OrderService::class);
        $o = $orders->open($owner);
        $o = $orders->addService($o, $svc, null, 1, $th->id);
        $line = $o->items->first();
        $this->assertSame(20.0, (float) OrderItemUsage::where('order_item_id', $line->id)->value('standard_qty'));

        // the therapist used 30 ml (50% more than usual): a reason is required
        try {
            app(UsageService::class)->record($o, $line, [['product_id' => $oil->id, 'qty' => 30]], $owner, true);
            $this->fail('A big difference should need a reason.');
        } catch (\App\Exceptions\ApiException $e) {
            $this->assertSame('USAGE_REASON', $e->codeName);
        }
        app(UsageService::class)->record($o, $line, [['product_id' => $oil->id, 'qty' => 30, 'note' => 'Long hair, extra oil']], $owner, true);

        app(PaymentService::class)->start($o, 'cash', 0, ['tendered_cents' => 300000], $owner);
        $this->assertEquals(970.0, (float) $oil->fresh()->stock_qty);
        $u = OrderItemUsage::first();
        $this->assertSame($th->id, $u->staff_id);
        $this->assertNotNull($u->posted_at);
    }
}
