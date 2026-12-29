<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Services\DeviceService;
use App\Services\FeedbackService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SessionService;
use App\Support\Settings;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function spa(): array
    {
        $this->seed(DatabaseSeeder::class);
        Settings::setMany(['tax_enabled' => false, 'round_to_whole' => false]);
        $owner = Staff::where('role', 'owner')->first();
        $th = Staff::create(['name' => 'Thera', 'role' => 'therapist', 'is_therapist' => true, 'pay_type' => 'commission', 'active' => true]);
        $cat = ServiceCategory::create(['name' => 'Massage', 'kind' => 'service']);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Deep tissue', 'duration_min' => 60, 'price_cents' => 400000, 'active' => true, 'is_timed' => true, 'extension_step_min' => 30]);

        return [$owner, $th, $svc];
    }

    public function test_extra_time_is_billed_and_a_running_timer_blocks_payment(): void
    {
        [$owner, $th, $svc] = $this->spa();
        $orders = app(OrderService::class);
        $sessions = app(SessionService::class);
        $o = $orders->open($owner);
        $o = $orders->addService($o, $svc, null, 1, $th->id);
        $s = $sessions->start($o->items->first(), $th);
        $this->assertSame('running', $s->status);

        // a 30 minute step is priced in proportion: 400,000 x 30 / 60
        $s = $sessions->extend($s, 1, $th);
        $this->assertSame(30, (int) $s->extra_minutes);
        $o = $orders->fresh($o->id);
        $this->assertSame(600000, (int) $o->total_cents);
        $this->assertSame(2, $o->items->count());

        try {
            app(PaymentService::class)->start($o, 'cash', 0, ['tendered_cents' => 600000], $owner);
            $this->fail('A running timer should block payment.');
        } catch (\App\Exceptions\ApiException $e) {
            $this->assertSame('SESSION_RUNNING', $e->codeName);
        }
        $sessions->stopAll($o, $owner);
        $p = app(PaymentService::class)->start($o, 'cash', 0, ['tendered_cents' => 600000], $owner);
        $this->assertSame('succeeded', $p->status);
    }

    public function test_feedback_is_one_per_visit_and_ratings_are_kept_per_therapist(): void
    {
        [$owner, $th, $svc] = $this->spa();
        $orders = app(OrderService::class);
        $o = $orders->open($owner);
        $o = $orders->addService($o, $svc, null, 1, $th->id);
        app(PaymentService::class)->start($o, 'cash', 0, ['tendered_cents' => 400000], $owner);
        $o = $orders->fresh($o->id);
        $o->feedbackUrl();
        $fb = app(FeedbackService::class);
        $order = $fb->orderFor($o->fresh()->feedback_token);
        $line = $order->items->first();
        $f = $fb->submit($order, ['overall' => 5, 'comment' => 'Lovely', 'services' => [$line->id => 5], 'staff' => [$th->id => 4]]);
        $this->assertSame(2, $f->items()->count());
        $this->assertSame(4, (int) $f->items()->where('kind', 'staff')->value('rating'));
        $this->expectException(\App\Exceptions\ApiException::class);
        $fb->submit($fb->orderFor($o->fresh()->feedback_token), ['overall' => 3]);
    }

    public function test_a_device_kind_only_reaches_its_own_areas(): void
    {
        $this->assertTrue(DeviceService::allows('staff', 'staff/earnings'));
        $this->assertFalse(DeviceService::allows('staff', 'pos/sale'));
        $this->assertFalse(DeviceService::allows('staff', 'admin'));
        $this->assertTrue(DeviceService::allows('till', 'pos/sale'));
        $this->assertFalse(DeviceService::allows('till', 'admin/settings'));
        $this->assertTrue(DeviceService::allows('full', 'admin/settings'));
        $this->assertTrue(DeviceService::allows('display', 'display/leaderboard'));
        $this->assertFalse(DeviceService::allows('display', 'pos'));
    }
}
