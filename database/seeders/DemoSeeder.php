<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Room;
use App\Models\Section;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceConsumable;
use App\Models\ServiceVariant;
use App\Models\Staff;
use App\Models\StaffSchedule;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use Illuminate\Database\Seeder;

/** Sample spa: php artisan db:seed --class=DemoSeeder. Safe to run on an empty install; do not run it in production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $cat = [];
        foreach ([['Massage', '#00B8D9', 'service'], ['Facials', '#E84A8A', 'service'], ['Body treatments', '#2E9E48', 'service'], ['Hands and feet', '#7A5AF8', 'service'], ['Packages', '#F5B800', 'service'], ['Retail', '#FF7A45', 'retail']] as $i => [$n, $c, $k]) {
            $cat[$n] = ServiceCategory::firstOrCreate(['name' => $n], ['color' => $c, 'kind' => $k, 'sort' => $i, 'active' => true]);
        }
        $sec = [];
        foreach ([['Massage wing', 'massage', '#00B8D9'], ['Beauty', 'facial', '#E84A8A']] as $i => [$n, $k, $c]) {
            $sec[$n] = Section::firstOrCreate(['name' => $n], ['kind' => $k, 'color' => $c, 'sort' => $i, 'active' => true]);
        }
        $rooms = [];
        foreach ([['Room 1', 'massage', 'Massage wing'], ['Room 2', 'massage', 'Massage wing'], ['Room 3', 'massage', 'Massage wing'], ['Couples suite', 'couples', 'Massage wing'], ['Facial room', 'facial', 'Beauty'], ['Nail bar', 'nails', 'Beauty']] as $i => [$n, $t, $sn]) {
            $rooms[$n] = Room::firstOrCreate(['name' => $n], ['type' => $t, 'capacity' => $t === 'couples' ? 2 : 1, 'active' => true, 'section_id' => $sec[$sn]->id, 'sort' => $i]);
        }

        $svc = [];
        $defs = [
            ['Massage', 'Swedish massage', 60, 350000, 'massage', [['60 min', 60, 350000], ['90 min', 90, 500000]]],
            ['Massage', 'Deep tissue massage', 60, 420000, 'massage', [['60 min', 60, 420000], ['90 min', 90, 590000]]],
            ['Massage', 'Hot stone massage', 75, 480000, 'massage', []],
            ['Massage', 'Couples massage', 60, 800000, 'couples', []],
            ['Facials', 'Classic facial', 60, 380000, 'facial', []],
            ['Facials', 'Hydrating facial', 75, 450000, 'facial', []],
            ['Body treatments', 'Body scrub and wrap', 90, 550000, 'massage', []],
            ['Hands and feet', 'Manicure', 45, 150000, 'nails', []],
            ['Hands and feet', 'Pedicure', 60, 200000, 'nails', []],
            ['Packages', 'Spa day for one (massage + facial)', 150, 700000, null, []],
        ];
        foreach ($defs as $i => [$c, $n, $d, $p, $rt, $vars]) {
            $svc[$n] = Service::firstOrCreate(['name' => $n], ['category_id' => $cat[$c]->id, 'duration_min' => $d, 'buffer_min' => 10, 'price_cents' => $p, 'room_type' => $rt, 'section_id' => (in_array($c, ['Massage', 'Body treatments'], true) && $rt !== 'couples') ? $sec['Massage wing']->id : null, 'deposit_cents' => $p >= 500000 ? 100000 : 0, 'sort' => $i, 'online_bookable' => true, 'active' => true, 'description' => $n.' by our trained therapists.']);
            foreach ($vars as [$vn, $vd, $vp]) {
                ServiceVariant::firstOrCreate(['service_id' => $svc[$n]->id, 'name' => $vn], ['duration_min' => $vd, 'price_cents' => $vp, 'active' => true]);
            }
        }
        Service::firstOrCreate(['name' => 'Aromatherapy oil upgrade'], ['category_id' => $cat['Massage']->id, 'duration_min' => 0, 'buffer_min' => 0, 'price_cents' => 50000, 'is_addon' => true, 'online_bookable' => false, 'active' => true]);

        $team = [
            ['Wanjiru Kamau', '1111', 'Senior massage therapist', '#00B8D9', 'commission', 35],
            ['Achieng Odhiambo', '2222', 'Massage and body therapist', '#2E9E48', 'salary_commission', 20],
            ['Mercy Njeri', '3333', 'Facial specialist', '#E84A8A', 'commission', 30],
            ['Faith Wambui', '4444', 'Nail technician', '#7A5AF8', 'hourly', null],
        ];
        $staff = [];
        foreach ($team as [$n, $pin, $title, $col, $pay, $rate]) {
            $s = Staff::firstOrCreate(['name' => $n], ['role' => 'therapist', 'job_title' => $title, 'color' => $col, 'pay_type' => $pay, 'service_commission_rate' => $rate, 'base_salary_cents' => $pay === 'salary_commission' ? 2500000 : 0, 'hourly_rate_cents' => $pay === 'hourly' ? 25000 : 0, 'is_therapist' => true, 'bookable_online' => true, 'active' => true, 'product_commission_rate' => 8]);
            if (! $s->pin_index) { $s->setPin($pin); $s->save(); }
            $staff[$n] = $s;
            if (! $s->schedules()->exists()) {
                foreach ([1, 2, 3, 4, 5, 6] as $d) {
                    StaffSchedule::create(['staff_id' => $s->id, 'weekday' => $d, 'starts_at' => '09:00', 'ends_at' => $d === 6 ? '17:00' : '19:00']);
                }
            }
        }
        $reception = Staff::firstOrCreate(['name' => 'Grace Muthoni'], ['role' => 'receptionist', 'is_therapist' => false, 'pay_type' => 'salary', 'base_salary_cents' => 3000000, 'active' => true, 'color' => '#F5B800']);
        if (! $reception->pin_index) { $reception->setPin('5555'); $reception->save(); }
        $manager = Staff::firstOrCreate(['name' => 'Peter Otieno'], ['role' => 'manager', 'email' => 'manager@mensaspa.test', 'password' => 'ChangeMe-2026!', 'is_therapist' => false, 'pay_type' => 'salary', 'base_salary_cents' => 6000000, 'active' => true, 'color' => '#072D59']);
        if (! $manager->pin_index) { $manager->setPin('9999'); $manager->save(); }

        // who does what: facials to Mercy, nails to Faith, massage to the first two
        foreach (['Swedish massage', 'Deep tissue massage', 'Hot stone massage', 'Couples massage', 'Body scrub and wrap'] as $n) { $svc[$n]->staff()->syncWithoutDetaching([$staff['Wanjiru Kamau']->id, $staff['Achieng Odhiambo']->id]); }
        foreach (['Classic facial', 'Hydrating facial'] as $n) { $svc[$n]->staff()->syncWithoutDetaching([$staff['Mercy Njeri']->id]); }
        foreach (['Manicure', 'Pedicure'] as $n) { $svc[$n]->staff()->syncWithoutDetaching([$staff['Faith Wambui']->id]); }

        $sup = Supplier::firstOrCreate(['name' => 'Savannah Botanicals'], ['contact' => 'Sales desk', 'phone' => '0700000000', 'whatsapp' => '0700000000', 'payment_terms_days' => 14]);
        $inv = app(InventoryService::class);
        $prod = [];
        foreach ([
            ['Lavender massage oil', 'consumable', 'ml', 0, 90, 5000, 800, 300, 'MO-LAV'],
            ['Facial cleanser', 'consumable', 'ml', 0, 120, 2500, 400, 150, 'FC-CLN'],
            ['Bath towels', 'consumable', 'pc', 0, 40000, 60, 20, 10, 'LN-TWL'],
            ['Nail polish remover', 'consumable', 'ml', 0, 60, 1000, 200, 100, 'NL-REM'],
            ['Shea body butter 200ml', 'retail', 'pc', 220000, 120000, 20, 6, 10, 'RT-SHEA'],
            ['Aromatherapy candle', 'retail', 'pc', 150000, 70000, 15, 5, 10, 'RT-CAN'],
            ['Face serum 30ml', 'retail', 'pc', 380000, 190000, 12, 4, 6, 'RT-SER'],
        ] as [$n, $k, $u, $price, $cost, $qty, $re, $rq, $sku]) {
            $p = Product::firstOrCreate(['sku' => $sku], ['pack_size' => in_array($sku, ['MO-LAV', 'FC-CLN', 'NL-REM'], true) ? 500 : null, 'name' => $n, 'kind' => $k, 'unit' => $u, 'price_cents' => $price, 'cost_cents' => $cost, 'reorder_level' => $re, 'reorder_qty' => $rq, 'supplier_id' => $sup->id, 'category_id' => $k === 'retail' ? $cat['Retail']->id : null, 'active' => true, 'track_stock' => true]);
            if ($p->wasRecentlyCreated && $qty > 0) { $inv->move($p, $qty, 'opening', 'Opening stock', $cost); }
            $prod[$sku] = $p;
        }
        foreach (['Swedish massage', 'Deep tissue massage', 'Hot stone massage'] as $n) {
            ServiceConsumable::firstOrCreate(['service_id' => $svc[$n]->id, 'product_id' => $prod['MO-LAV']->id], ['qty' => 20, 'scale_by_duration' => true]);
            ServiceConsumable::firstOrCreate(['service_id' => $svc[$n]->id, 'product_id' => $prod['LN-TWL']->id], ['qty' => 2]);
        }
        foreach (['Classic facial', 'Hydrating facial'] as $n) { ServiceConsumable::firstOrCreate(['service_id' => $svc[$n]->id, 'product_id' => $prod['FC-CLN']->id], ['qty' => 10]); }

        foreach ([['Amina Hassan', '0711000001', 'amina@example.com', 'Prefers firm pressure. Allergic to almond oil.'], ['John Mwangi', '0722000002', null, null], ['Lucy Wairimu', '0733000003', 'lucy@example.com', 'Pregnant, second trimester: no deep tissue.']] as [$n, $ph, $em, $notes]) {
            Customer::firstOrCreate(['phone' => $ph], ['name' => $n, 'email' => $em, 'notes' => $notes, 'card_number' => LoyaltyService::newCardNumber(), 'marketing_opt_in' => true, 'whatsapp_opt_in' => true, 'source' => 'demo']);
        }
        if (! Customer::where('source', 'history')->exists() && ! app()->runningUnitTests()) {
            $this->call(DemoHistorySeeder::class);
        }
        $this->command?->info('Demo spa created. PINs: Wanjiru 1111, Achieng 2222, Mercy 3333, Faith 4444, Grace (reception) 5555, Peter (manager) 9999, owner 1234.');
    }
}
