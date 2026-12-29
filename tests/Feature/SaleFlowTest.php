<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleFlowTest extends TestCase
{
    use RefreshDatabase;

    private function setup_spa(): array
    {
        $this->seed(DatabaseSeeder::class);
        Settings::setMany(['tax_enabled' => true, 'tax_rate' => 16.0, 'tax_inclusive' => true, 'round_to_whole' => false, 'service_charge_enabled' => false, 'require_till_shift' => true, 'till_auto_open' => true]);
        $owner = Staff::where('role', 'owner')->first();
        $thera = Staff::create(['name' => 'T One', 'role' => 'therapist', 'is_therapist' => true, 'pay_type' => 'commission', 'service_commission_rate' => 30, 'active' => true]);
        $cat = ServiceCategory::create(['name' => 'Massage', 'kind' => 'service']);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Swedish', 'duration_min' => 60, 'price_cents' => 300000, 'active' => true]);

        return [$owner, $thera, $svc];
    }

    public function test_cash_sale_pays_commission_and_refund_reverses_it(): void
    {
        [$owner, $thera, $svc] = $this->setup_spa();
        $orders = app(OrderService::class);
        $order = $orders->open($owner);
        $order = $orders->addService($order, $svc, null, 1, $thera->id);
        $this->assertSame(300000, $order->total_cents);

        $p = app(PaymentService::class)->start($order, 'cash', 0, ['tendered_cents' => 350000], $owner);
        $this->assertSame('succeeded', $p->status);
        $this->assertSame(50000, (int) $p->change_cents);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        // 30% of the price without 16% tax: 300000 / 1.16 = 258621 -> 77586
        $c = Commission::where('order_id', $order->id)->where('kind', 'service')->first();
        $this->assertSame(77586, (int) $c->amount_cents);

        app(RefundService::class)->refund($p, 300000, 'Test refund', $owner, 'manual');
        $this->assertSame(0, (int) Commission::where('order_id', $order->id)->sum('amount_cents'));
    }

    public function test_loyalty_points_are_earned_and_can_be_spent(): void
    {
        [$owner, $thera, $svc] = $this->setup_spa();
        Settings::setMany(['loyalty_enabled' => true, 'loyalty_earn_per' => 10000, 'loyalty_earn_points' => 1, 'loyalty_redeem_value' => 100, 'loyalty_min_redeem' => 1]);
        $c = Customer::create(['name' => 'Amina', 'phone' => '0711']);
        $orders = app(OrderService::class);
        $o = $orders->open($owner, ['customer_id' => $c->id]);
        $o = $orders->addService($o, $svc, null, 1, $thera->id);
        app(PaymentService::class)->start($o, 'cash', 0, ['tendered_cents' => 300000], $owner);
        $c->refresh();
        $this->assertSame(30, (int) $c->points_balance);   // 3000 / 100 per point

        $o2 = $orders->open($owner, ['customer_id' => $c->id]);
        $o2 = $orders->addService($o2, $svc, null, 1, $thera->id);
        $p = app(PaymentService::class)->start($o2, 'loyalty', 0, ['points' => 30], $owner);
        $this->assertSame('succeeded', $p->status);
        $this->assertSame(3000, (int) $p->amount_cents);   // 30 points x 1.00
    }
}
