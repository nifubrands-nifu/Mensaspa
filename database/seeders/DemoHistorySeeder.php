<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Message;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use App\Models\StockTake;
use App\Models\Supplier;
use App\Services\AppointmentService;
use App\Services\AttendanceService;
use App\Services\FeedbackService;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PayrollService;
use App\Services\PurchasingService;
use App\Services\SessionService;
use App\Services\ShiftService;
use App\Services\UsageService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * 45 days of a busy spa: attendance with a few late mornings, till shifts that nearly balance, bookings (some online, some missed or cancelled),
 * timed treatments with real product use (one therapist uses more oil than the recipe), tips, discounts, retail, loyalty, feedback,
 * expenses, two purchase orders, a stock count and last month's payouts. Everything goes through the real services, with the clock set to the day being played.
 */
class DemoHistorySeeder extends Seeder
{
    private array $therapists = [];
    private Staff $reception;
    private Staff $manager;
    private Staff $owner;
    private array $quality = ['Wanjiru Kamau' => 4.8, 'Achieng Odhiambo' => 4.2, 'Mercy Njeri' => 4.6, 'Faith Wambui' => 4.4];
    private array $usageFactor = ['Wanjiru Kamau' => 1.02, 'Achieng Odhiambo' => 1.32, 'Mercy Njeri' => 0.93, 'Faith Wambui' => 1.0];   // Achieng pours generously

    public function run(): void
    {
        config(['mail.default' => 'array']);
        mt_srand(2026);
        $days = 45;
        $start = today()->subDays($days);

        Settings::setMany(['statutory_enabled' => true, 'feedback_enabled' => true, 'service_charge_enabled' => false, 'round_to_whole' => true, 'usage_variance_alert_percent' => 20, 'loyalty_enabled' => true]);
        foreach (['Peter Otieno', 'Grace Muthoni'] as $n) {
            Staff::where('name', $n)->update(['statutory_enabled' => true, 'kra_pin' => 'A00'.random_int(1000000, 9999999).'Z', 'national_id' => (string) random_int(20000000, 39999999), 'nssf_no' => (string) random_int(10000000, 99999999), 'shif_no' => 'SHA'.random_int(100000, 999999)]);
        }
        Staff::where('name', 'Achieng Odhiambo')->update(['statutory_enabled' => true, 'kra_pin' => 'A00'.random_int(1000000, 9999999).'Z', 'national_id' => (string) random_int(20000000, 39999999), 'nssf_no' => (string) random_int(10000000, 99999999), 'shif_no' => 'SHA'.random_int(100000, 999999), 'payout_method' => 'mpesa', 'payout_account' => '0722111222']);
        foreach (array_keys($this->quality) as $n) {
            $this->therapists[$n] = Staff::where('name', $n)->firstOrFail();
        }
        Staff::where('name', 'Wanjiru Kamau')->update(['payout_method' => 'mpesa', 'payout_account' => '0733222111']);
        $this->reception = Staff::where('name', 'Grace Muthoni')->firstOrFail();
        $this->manager = Staff::where('name', 'Peter Otieno')->firstOrFail();
        $this->owner = Staff::where('role', 'owner')->firstOrFail();

        $customers = $this->makeCustomers($start);
        $inv = app(InventoryService::class);
        Carbon::setTestNow($start->copy()->setTime(7, 0));
        foreach (Product::all() as $p) {
            $extra = match ($p->sku) { 'MO-LAV' => 9000, 'FC-CLN' => 2500, 'LN-TWL' => 400, 'NL-REM' => 1800, default => 14 };
            $inv->move($p, $extra, 'opening', 'Stock when history begins', (int) $p->cost_cents);
        }

        $purchased = [];
        for ($d = 0; $d < $days; $d++) {
            $day = $start->copy()->addDays($d);
            Carbon::setTestNow($day->copy()->setTime(7, 30));
            if ($day->dayOfWeek === 0) {
                continue;   // closed on Sundays
            }
            $this->attendance($day);
            $shift = app(ShiftService::class)->open($this->reception, 500000);
            $this->bookAndServe($day, $customers, $shift);
            $this->walkIns($day, $customers, $shift);
            $this->housekeeping($day, $d, $purchased);
            Carbon::setTestNow($day->copy()->setTime(20, 15));
            $sum = app(ShiftService::class)->summary($shift->fresh());
            $off = random_int(0, 9) === 0 ? -random_int(2, 8) * 5000 : 0;
            app(ShiftService::class)->close($shift->fresh(), $sum['expected_cash_cents'] + $off, $off ? 'Change given short, counted twice' : null, $this->reception);
            foreach ($this->therapists + [$this->reception->name => $this->reception] as $s) {
                if (app(AttendanceService::class)->active($s)) {
                    Carbon::setTestNow($day->copy()->setTime(19, random_int(0, 40)));
                    app(AttendanceService::class)->clockOut($s);
                }
            }
        }

        $this->payouts($start);
        $this->upcoming($customers);
        Carbon::setTestNow();
        $this->command?->info('45 days of history created.');
    }

    private function makeCustomers(Carbon $start): array
    {
        $first = ['Amina', 'John', 'Lucy', 'Brian', 'Njeri', 'Otieno', 'Wambui', 'Kevin', 'Faith', 'Mercy', 'David', 'Sarah', 'Peter', 'Janet', 'Hassan', 'Zainab', 'Moses', 'Linet', 'Ann', 'Samuel', 'Esther', 'Victor', 'Naomi', 'Daniel', 'Cynthia', 'Ibrahim', 'Joy', 'Collins', 'Diana', 'Felix'];
        $last = ['Mwangi', 'Kamau', 'Odhiambo', 'Wanjiru', 'Hassan', 'Ochieng', 'Mutua', 'Kiptoo', 'Achieng', 'Njoroge', 'Barasa', 'Chebet', 'Omondi', 'Mbugua', 'Wafula'];
        $out = Customer::all()->all();
        for ($i = 0; $i < 70; $i++) {
            $name = $first[array_rand($first)].' '.$last[array_rand($last)];
            $c = Customer::create([
                'name' => $name, 'phone' => '07'.random_int(10, 29).str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT), 'email' => random_int(0, 2) ? Str::slug($name, '.').random_int(1, 99).'@example.com' : null,
                'birthday' => random_int(0, 3) ? Carbon::create(random_int(1975, 2004), random_int(1, 12), random_int(1, 28)) : null, 'card_number' => LoyaltyService::newCardNumber(), 'marketing_opt_in' => random_int(0, 9) < 7,
                'whatsapp_opt_in' => random_int(0, 9) < 6, 'source' => 'history', 'created_at' => $start->copy()->addDays(random_int(0, 40)), 'updated_at' => now(),
            ]);
            $out[] = $c;
        }

        return $out;
    }

    private function attendance(Carbon $day): void
    {
        $att = app(AttendanceService::class);
        foreach ($this->therapists + [$this->reception->name => $this->reception] as $s) {
            if (random_int(0, 24) === 0) {
                continue;   // day off
            }
            $late = random_int(0, 12) === 0 ? random_int(12, 35) : random_int(-6, 3);
            Carbon::setTestNow($day->copy()->setTime(9, 0)->addMinutes($late));
            $a = $att->clockIn($s, 'phone');
            $a->update(['break_minutes' => random_int(25, 45)]);
        }
        Carbon::setTestNow($day->copy()->setTime(7, 30));
    }

    private function pickService(string $staffName): Service
    {
        $pool = Service::where('active', true)->where('is_addon', false)->whereHas('staff', fn ($q) => $q->where('staff.name', $staffName))->get();

        return $pool->random();
    }

    private function bookAndServe(Carbon $day, array $customers, $shift): void
    {
        $svc = app(AppointmentService::class);
        $n = $day->dayOfWeek === 6 ? random_int(14, 22) : random_int(9, 18);
        $weights = ['Wanjiru Kamau' => 5, 'Achieng Odhiambo' => 3, 'Mercy Njeri' => 3, 'Faith Wambui' => 2];
        $plan = [];
        for ($i = 0; $i < $n; $i++) {
            $name = collect($weights)->flatMap(fn ($w, $k) => array_fill(0, $w, $k))->random();
            $s = $this->pickService($name);
            $c = random_int(0, 9) < 4 ? $customers[array_rand(array_slice($customers, 0, 25))] : $customers[array_rand($customers)];
            $starts = $day->copy()->setTime(9, 0)->addMinutes(30 * random_int(0, 17));
            try {
                Carbon::setTestNow($day->copy()->setTime(7, 30));
                $a = $svc->create(['customer_id' => $c->id, 'starts_at' => $starts, 'items' => [['service_id' => $s->id, 'staff_id' => $this->therapists[$name]->id]], 'notes' => null], $this->reception, 'pos');
            } catch (\Throwable) {
                continue;   // that slot was taken: a busy diary
            }
            if (random_int(0, 9) < 3) {
                $a->update(['source' => 'online']);
                foreach ([['booking_confirmed', 'delivered'], ['booking_reminder', 'delivered']] as [$ev, $st]) {
                    Message::create(['channel' => $c->whatsapp_opt_in ? 'whatsapp' : 'sms', 'direction' => 'out', 'contact' => '254'.substr(preg_replace('/\D/', '', $c->phone), -9), 'contact_name' => $c->name, 'customer_id' => $c->id, 'appointment_id' => $a->id, 'event' => $ev, 'body' => 'Booking '.$a->ref.' '.$a->starts_at->format('D j M H:i'), 'status' => $st, 'cost_cents' => $c->whatsapp_opt_in ? 0 : 80, 'sent_at' => $day->copy()->setTime(7, 31), 'delivered_at' => $day->copy()->setTime(7, 32), 'created_at' => $day->copy()->setTime(7, 31), 'updated_at' => $day->copy()->setTime(7, 31)]);
                }
            }
            $plan[] = [$a, $name];
        }
        usort($plan, fn ($x, $y) => $x[0]->starts_at <=> $y[0]->starts_at);
        foreach ($plan as [$a, $name]) {
            $a = $a->fresh('items');
            $roll = random_int(1, 100);
            if ($roll <= 6) {
                Carbon::setTestNow($a->starts_at->copy()->addMinutes(20));
                $svc->setStatus($a, 'no_show', $this->reception);
                continue;
            }
            if ($roll <= 11) {
                Carbon::setTestNow($a->starts_at->copy()->subHours(random_int(3, 20)));
                $svc->setStatus($a, 'cancelled', $this->reception, 'Client could not make it');
                continue;
            }
            $this->serve($a, $name, $shift);
        }
    }

    private function serve(Appointment $a, string $name, $shift): void
    {
        $orders = app(OrderService::class);
        $sessions = app(SessionService::class);
        $th = $this->therapists[$name];
        Carbon::setTestNow($a->starts_at->copy()->addMinutes(random_int(-3, 9)));
        $order = $orders->fromAppointment($a, $this->reception);
        $line = $order->items->first();
        $s = $sessions->start($line, $th);
        $planned = (int) $line->duration_min;
        if (random_int(0, 9) === 0) {
            Carbon::setTestNow($s->started_at->copy()->addMinutes(max(5, $planned - 10)));
            try {
                $sessions->extend($s->fresh(), 1, $th, true);
                $planned += (int) ($line->service?->extension_step_min ?? 15);
            } catch (\Throwable) {
            }
        }
        Carbon::setTestNow($s->started_at->copy()->addMinutes($planned + random_int(-4, 9)));
        $sessions->stop($s->fresh(), $th);

        // what was really used
        $order = $orders->fresh($order->id);
        $line = $order->items->firstWhere('id', $line->id);
        $rows = $line->usages->map(fn ($u) => ['product_id' => $u->product_id, 'qty' => round($u->standard_qty * ($this->usageFactor[$name] ?? 1) * (random_int(92, 108) / 100), 2), 'note' => 'Client preference and skin type'])->all();
        if ($rows) {
            app(UsageService::class)->record($order, $line, $rows, $th, true);
        }
        if (random_int(0, 99) < 22) {
            $p = Product::sellable()->where('stock_qty', '>', 2)->inRandomOrder()->first();
            $p && $orders->addProduct($order, $p, 1, $th->id);
        }
        if (random_int(0, 99) < 9) {
            $orders->setDiscount($orders->fresh($order->id), 'percent', 8.0, 'Loyalty promotion', $this->reception);
        }
        if (random_int(0, 99) < 22) {
            $o = $orders->fresh($order->id);
            $orders->setTip($o, (int) round($o->total_cents * random_int(5, 12) / 100 / 100) * 100, null);
        }
        $this->pay($orders->fresh($order->id), $shift);
        $this->feedback($orders->fresh($order->id), $name);
    }

    private function walkIns(Carbon $day, array $customers, $shift): void
    {
        $orders = app(OrderService::class);
        $sessions = app(SessionService::class);
        for ($i = 0, $n = random_int(2, 6); $i < $n; $i++) {
            $name = array_rand($this->therapists);
            $th = $this->therapists[$name];
            $svc = $this->pickService($name);
            Carbon::setTestNow($day->copy()->setTime(9, 0)->addMinutes(random_int(0, 600)));
            try {
                $o = $orders->open($this->reception, ['customer_id' => random_int(0, 1) ? $customers[array_rand($customers)]->id : null, 'assignee_id' => $th->id]);
                $o = $orders->addService($o, $svc, null, 1, $th->id);
                $line = $o->items->first();
                $s = $sessions->start($line, $th);
                Carbon::setTestNow(now()->addMinutes((int) $line->duration_min + random_int(-3, 6)));
                $sessions->stop($s->fresh(), $th);
                $o = $orders->fresh($o->id);
                $line = $o->items->first();
                $rows = $line->usages->map(fn ($u) => ['product_id' => $u->product_id, 'qty' => round($u->standard_qty * ($this->usageFactor[$name] ?? 1) * (random_int(94, 106) / 100), 2), 'note' => 'Walk-in'])->all();
                $rows && app(UsageService::class)->record($o, $line, $rows, $th, true);
                $this->pay($orders->fresh($o->id), $shift);
                $this->feedback($orders->fresh($o->id), $name);
            } catch (\Throwable) {
                continue;
            }
        }
    }

    /** Cash and card go through the real payment service; M-Pesa is recorded as the callback would have, because there is no Safaricom here. */
    private function pay(Order $o, $shift): void
    {
        $pay = app(PaymentService::class);
        $orders = app(OrderService::class);
        $r = random_int(1, 100);
        $o = Order::find($o->id);
        if ($o->dueCents() <= 0) {
            $orders->closeFree($o, $this->reception);

            return;
        }
        if ($r <= 5 && $o->customer && $o->customer->points_balance >= 50) {
            $pay->start($o, 'loyalty', 0, ['points' => min($o->customer->points_balance, 200)], $this->reception);
            $o = Order::find($o->id);
        }
        if ($o->status === 'paid' || $o->dueCents() <= 0) {
            return;
        }
        if ($r <= 45) {
            $pay->start($o, 'cash', 0, ['tendered_cents' => (int) (ceil($o->dueCents() / 50000) * 50000)], $this->reception);
        } elseif ($r <= 80) {
            $due = $o->dueCents();
            Payment::create(['order_id' => $o->id, 'shift_id' => $shift->id, 'staff_id' => $this->reception->id, 'kind' => 'sale', 'provider' => 'mpesa', 'amount_cents' => $due, 'status' => 'succeeded', 'merchant_ref' => 'D'.strtoupper(Str::random(10)),
                'reference' => 'ws_CO_'.Str::random(12), 'receipt' => 'S'.strtoupper(Str::random(9)), 'phone' => '2547'.random_int(10000000, 29999999), 'message' => 'Paid by M-Pesa', 'completed_at' => now()]);
            $orders->afterPayment($o);
        } else {
            $pay->start($o, 'card', 0, ['approval' => (string) random_int(100000, 999999)], $this->reception);
        }
    }

    private function feedback(Order $o, string $name): void
    {
        if ($o->status !== 'paid' || random_int(0, 99) >= 55) {
            return;
        }
        $q = $this->quality[$name] ?? 4.4;
        $rate = fn () => max(1, min(5, (int) round($q + (random_int(-14, 6) / 10))));
        $overall = $rate();
        $comments = [5 => ['Absolutely wonderful, so relaxing.', 'Best massage I have had in Nairobi.', 'Perfect pressure and a lovely room.'], 4 => ['Very good, would come again.', 'Nice treatment, a little cold at the start.'], 3 => ['It was fine but we waited a while.', 'Good therapist, room was noisy.'], 2 => ['Felt rushed and the pressure was too light.'], 1 => ['Not what I booked, disappointed.']];
        $svcRatings = [];
        $staffRatings = [];
        foreach ($o->items->where('type', 'service') as $it) {
            $svcRatings[$it->id] = $rate();
            if ($it->staff_id) {
                $staffRatings[$it->staff_id] = $rate();
            }
        }
        $o->feedbackUrl();
        $t = $o->fresh();
        Carbon::setTestNow(($t->closed_at ?? now())->copy()->addHours(random_int(1, 20)));
        try {
            app(FeedbackService::class)->submit(app(FeedbackService::class)->orderFor($t->feedback_token), ['overall' => $overall, 'comment' => $comments[$overall][array_rand($comments[$overall])], 'services' => $svcRatings, 'staff' => $staffRatings, 'allow_contact' => $overall <= 3], '10.0.0.'.random_int(1, 200));
        } catch (\Throwable) {
        }
    }

    /** Rent, cleaning, utilities, marketing, two restocks, a stock count. */
    private function housekeeping(Carbon $day, int $d, array &$purchased): void
    {
        Carbon::setTestNow($day->copy()->setTime(18, 0));
        $cat = fn (string $n) => ExpenseCategory::where('name', 'like', $n.'%')->first()?->id ?? ExpenseCategory::first()->id;
        $add = fn (string $c, string $what, int $cents, string $method = 'bank') => Expense::create(['date' => $day->toDateString(), 'category_id' => $cat($c), 'description' => $what, 'payee' => $what, 'amount_cents' => $cents, 'method' => $method, 'status' => 'approved', 'created_by' => $this->manager->id, 'approved_by' => $this->owner->id, 'approved_at' => now()]);
        if ($day->day === 1) {
            $add('Rent', 'Monthly rent', 12000000);
            $add('Licences', 'Business permit and insurance', 1800000);
        }
        if ($day->day === 5) {
            $add('Utilities', 'Power, water and internet', 2450000, 'mpesa');
        }
        if ($day->dayOfWeek === 2) {
            $add('Cleaning', 'Weekly deep clean', 350000, 'cash');
        }
        if ($day->dayOfWeek === 4 && $d % 14 < 7) {
            $add('Marketing', 'Instagram and flyers', 450000, 'mpesa');
        }
        $po = app(PurchasingService::class);
        $sup = Supplier::first();
        if (in_array($d, [8, 29], true) && $sup) {
            $oil = Product::where('sku', 'MO-LAV')->first();
            $tow = Product::where('sku', 'LN-TWL')->first();
            $cl = Product::where('sku', 'FC-CLN')->first();
            $order = $po->save(null, ['supplier_id' => $sup->id, 'ordered_on' => $day->toDateString(), 'expected_on' => $day->copy()->addDays(2)->toDateString()], [
                ['product_id' => $oil->id, 'qty' => 6000, 'unit_cost' => 1.0, 'tax_rate' => 16], ['product_id' => $tow->id, 'qty' => 120, 'unit_cost' => 350, 'tax_rate' => 16], ['product_id' => $cl->id, 'qty' => 2000, 'unit_cost' => 1.1, 'tax_rate' => 16],
            ], $this->manager);
            $order = $po->submit($order, $this->owner);
            $po->send($order, $this->owner);
            $purchased[$d + 2] = $order->id;
        }
        if (isset($purchased[$d]) && ($order = \App\Models\PurchaseOrder::with('items')->find($purchased[$d]))) {
            Carbon::setTestNow($day->copy()->setTime(10, 30));
            $grn = $po->receive($order, $order->supplier_id, $order->items->map(fn ($i) => ['po_item_id' => $i->id, 'qty' => $i->qty, 'unit_cost' => $i->unit_cost_cents / 100 * (random_int(98, 104) / 100)])->all(), ['invoice_no' => 'INV-'.random_int(1000, 9999), 'received_on' => $day->toDateString(), 'create_bill' => true], $this->manager);
            $bill = \App\Models\SupplierBill::where('goods_receipt_id', $grn->id)->first();
            if ($bill && $d < 40) {
                Carbon::setTestNow($day->copy()->addDays(10)->min(now())->setTime(11, 0));
                try {
                    $po->payBill($bill, $bill->amount_cents, 'bank', 'TRF'.random_int(10000, 99999), $this->owner);
                } catch (\Throwable) {
                }
            }
        }
        if ($d === 30) {
            $take = StockTake::create(['name' => 'Monthly count', 'scope' => 'consumable', 'status' => 'posted', 'started_by' => $this->manager->id, 'posted_by' => $this->manager->id, 'posted_at' => now()]);
            foreach (Product::where('track_stock', true)->whereIn('kind', ['consumable', 'both'])->get() as $p) {
                $counted = round(max(0, $p->stock_qty * (random_int(96, 101) / 100)), 3);
                $take->items()->create(['product_id' => $p->id, 'expected_qty' => $p->stock_qty, 'counted_qty' => $counted, 'unit_cost_cents' => (int) $p->cost_cents]);
                app(InventoryService::class)->count($p, $counted, 'Stock take: Monthly count');
            }
        }
    }

    /** Last calendar month: prepared by the manager, approved by the owner, paid. */
    private function payouts(Carbon $start): void
    {
        $from = now()->subMonthNoOverflow()->startOfMonth();
        $to = now()->subMonthNoOverflow()->endOfMonth();
        if ($from->lt($start->copy()->startOfMonth())) {
            return;
        }
        $pay = app(PayrollService::class);
        foreach (Staff::where('active', true)->where('role', '!=', 'owner')->get() as $s) {
            try {
                Carbon::setTestNow(now()->startOfMonth()->setTime(9, 0));
                $p = $pay->create($s, $from, $to, $this->manager);
                $p = $pay->approve($p, $this->owner);
                Carbon::setTestNow(now()->startOfMonth()->addDay()->setTime(10, 0));
                $pay->markPaid($p, $s->payout_method ?: 'bank', 'SEED'.random_int(100000, 999999), $this->owner);
            } catch (\Throwable) {
            }
        }
    }

    /** A few bookings still to come, so the book and the live board are not empty. */
    private function upcoming(array $customers): void
    {
        Carbon::setTestNow();   // back to the real clock
        $svc = app(AppointmentService::class);
        foreach ([0, 0, 1, 1, 1, 2] as $k => $plus) {
            $name = array_rand($this->therapists);
            $s = $this->pickService($name);
            try {
                $svc->create(['customer_id' => $customers[array_rand($customers)]->id, 'starts_at' => today()->addDays($plus)->setTime(10 + $k, 0)->max(now()->addHour()), 'items' => [['service_id' => $s->id, 'staff_id' => $this->therapists[$name]->id]]], $this->reception, 'pos');
            } catch (\Throwable) {
            }
        }
    }
}
