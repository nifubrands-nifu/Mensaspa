<?php

namespace App\Services;

use App\Models\AppointmentItem;
use App\Models\Appointment;
use App\Models\AttendanceSession;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\LoyaltyTransaction;
use App\Models\FeedbackItem;
use App\Models\Order;
use App\Models\OrderItemUsage;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Staff;
use App\Models\StockMovement;
use App\Models\TillShift;
use Carbon\Carbon;

/**
 * Every report returns the same shape: title, columns [key => label], money columns, rows, totals.
 * The report page and the CSV download both render from it, so they can never disagree.
 */
class ReportService
{
    public const LIST = [
        'sales' => ['Sales by day', 'reports.view'],
        'services' => ['Sales by service', 'reports.view'],
        'categories' => ['Sales by category', 'reports.view'],
        'staff' => ['Staff performance', 'reports.view'],
        'payments' => ['Payments by method', 'reports.view'],
        'commissions' => ['Commission per staff', 'commissions.view'],
        'appointments' => ['Appointments and utilisation', 'reports.view'],
        'clients' => ['Clients', 'reports.view'],
        'loyalty' => ['Loyalty programme', 'reports.view'],
        'inventory' => ['Inventory and reorder', 'reports.view'],
        'usage' => ['Stock movements', 'reports.view'],
        'yield' => ['Product yield per treatment', 'usage.view_all'],
        'usage_staff' => ['Product use by therapist', 'usage.view_all'],
        'service_margin' => ['Treatment cost and margin', 'usage.view_all'],
        'usage_log' => ['Product use, treatment by treatment', 'usage.view_all'],
        'shifts' => ['Till shifts', 'reports.view'],
        'attendance' => ['Staff hours', 'reports.view'],
        'ops_sections' => ['Section occupancy and activity', 'operations.view'],
        'ops_rooms' => ['Room utilisation', 'operations.view'],
        'ops_services' => ['Top services (booked and sold)', 'operations.view'],
        'ops_staff' => ['Most booked therapists', 'operations.view'],
        'feedback' => ['Customer feedback by therapist and service', 'feedback.view'],
        'expenses' => ['Expenses', 'reports.finance'],
        'payouts' => ['Staff payouts', 'reports.finance'],
        'statutory' => ['Statutory returns (PAYE, NSSF, SHIF, housing levy)', 'payroll.statutory'],
        'pnl' => ['Profit and loss', 'reports.finance'],
    ];

    private function r(string $title, array $columns, array $money, $rows, array $totals = [], array $notes = []): array
    {
        return ['title' => $title, 'columns' => $columns, 'money' => $money, 'rows' => collect($rows)->values()->all(), 'totals' => $totals, 'notes' => $notes];
    }

    private function paidOrders(Carbon $from, Carbon $to)
    {
        return Order::where('status', 'paid')->whereBetween('closed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    public function run(string $key, Carbon $from, Carbon $to): array
    {
        return match ($key) {
            'sales' => $this->sales($from, $to),
            'services' => $this->services($from, $to),
            'categories' => $this->categories($from, $to),
            'staff' => $this->staffPerformance($from, $to),
            'payments' => $this->payments($from, $to),
            'commissions' => $this->commissions($from, $to),
            'appointments' => $this->appointments($from, $to),
            'clients' => $this->clients($from, $to),
            'loyalty' => $this->loyalty($from, $to),
            'inventory' => $this->inventory(),
            'usage' => $this->usage($from, $to),
            'yield' => $this->yield($from, $to),
            'usage_staff' => $this->usageStaff($from, $to),
            'service_margin' => $this->serviceMargin($from, $to),
            'usage_log' => $this->usageLog($from, $to),
            'shifts' => $this->shifts($from, $to),
            'attendance' => $this->attendance($from, $to),
            'expenses' => $this->expenses($from, $to),
            'ops_sections' => $this->r('Section occupancy and activity', ['name' => 'Section', 'rooms' => 'Rooms', 'bookings' => 'Bookings', 'treatments' => 'Treatments', 'booked_min' => 'Booked minutes', 'used_min' => 'Timed minutes', 'booked_pct' => 'Booked %', 'used_pct' => 'Used %', 'revenue' => 'Revenue', 'top_service' => 'Top service'], ['revenue'], collect(app(OperationsService::class)->sections($from, $to))->map(fn ($x) => $x + ['booked_pct' => $x['booked_pct'].'%', 'used_pct' => $x['used_pct'].'%'])),
            'ops_rooms' => $this->r('Room utilisation', ['name' => 'Room', 'section' => 'Section', 'bookings' => 'Bookings', 'booked_min' => 'Booked minutes', 'used_min' => 'Timed minutes', 'booked_pct' => 'Booked %', 'used_pct' => 'Used %'], [], collect(app(OperationsService::class)->rooms($from, $to))->map(fn ($x) => $x + ['booked_pct' => $x['booked_pct'].'%', 'used_pct' => $x['used_pct'].'%'])),
            'ops_services' => $this->r('Top services', ['name' => 'Service', 'section' => 'Section', 'booked' => 'Times booked', 'sold' => 'Times sold', 'minutes' => 'Booked minutes', 'revenue' => 'Revenue'], ['revenue'], app(OperationsService::class)->services($from, $to)),
            'ops_staff' => $this->r('Most booked therapists', ['name' => 'Therapist', 'bookings' => 'Bookings', 'booked_min' => 'Booked minutes', 'avail_min' => 'Available minutes', 'util' => 'Diary full %', 'noshows' => 'No-shows', 'rating' => 'Rating'], [], app(OperationsService::class)->staff($from, $to)),
            'feedback' => $this->feedbackReport($from, $to),
            'payouts' => $this->payouts($from, $to),
            'statutory' => $this->statutory($from, $to),
            'pnl' => $this->pnl($from, $to),
            default => abort(404),
        };
    }

    public function sales(Carbon $from, Carbon $to): array
    {
        $rows = $this->paidOrders($from, $to)->get()->groupBy(fn ($o) => $o->closed_at->format('Y-m-d'))->map(function ($g, $day) {
            return [
                'day' => $day, 'orders' => $g->count(), 'gross' => (int) $g->sum('subtotal_cents'), 'discounts' => (int) $g->sum('discount_cents'),
                'service_charge' => (int) $g->sum('service_charge_cents'), 'tax' => (int) $g->sum('tax_cents'), 'total' => (int) $g->sum('total_cents'),
                'tips' => (int) $g->sum('tip_cents'), 'avg' => (int) round($g->avg('total_cents')),
            ];
        })->sortKeys();
        $refunds = (int) Refund::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount_cents');
        $t = ['day' => 'Total', 'orders' => $rows->sum('orders'), 'gross' => $rows->sum('gross'), 'discounts' => $rows->sum('discounts'), 'service_charge' => $rows->sum('service_charge'),
            'tax' => $rows->sum('tax'), 'total' => $rows->sum('total'), 'tips' => $rows->sum('tips'), 'avg' => $rows->sum('orders') ? (int) round($rows->sum('total') / $rows->sum('orders')) : 0];

        return $this->r('Sales by day', ['day' => 'Day', 'orders' => 'Sales', 'gross' => 'Gross', 'discounts' => 'Discounts', 'service_charge' => 'Service charge', 'tax' => 'Tax', 'total' => 'Total', 'tips' => 'Tips', 'avg' => 'Average sale'],
            ['gross', 'discounts', 'service_charge', 'tax', 'total', 'tips', 'avg'], $rows, $t, ['Refunds paid out in this period: '.money($refunds).' (not deducted above).']);
    }

    private function lines(Carbon $from, Carbon $to)
    {
        $ids = $this->paidOrders($from, $to)->pluck('id');

        return OrderItem::with('service.category', 'product.category')->whereIn('order_id', $ids)->get();
    }

    public function services(Carbon $from, Carbon $to): array
    {
        $rows = $this->lines($from, $to)->groupBy(fn ($i) => $i->type.':'.($i->service_id ?? $i->product_id))->map(function ($g) {
            $f = $g->first();

            return ['name' => $f->name, 'type' => ucfirst($f->type), 'category' => $f->service?->category?->name ?? $f->product?->category?->name ?? '-', 'qty' => (int) $g->sum('qty'), 'revenue' => (int) $g->sum('line_cents'), 'discounts' => (int) $g->sum('discount_cents')];
        })->sortByDesc('revenue');

        return $this->r('Sales by service and product', ['name' => 'Item', 'type' => 'Type', 'category' => 'Category', 'qty' => 'Qty', 'revenue' => 'Revenue', 'discounts' => 'Line discounts'],
            ['revenue', 'discounts'], $rows, ['name' => 'Total', 'qty' => $rows->sum('qty'), 'revenue' => $rows->sum('revenue'), 'discounts' => $rows->sum('discounts')]);
    }

    public function categories(Carbon $from, Carbon $to): array
    {
        $rows = $this->lines($from, $to)->groupBy(fn ($i) => $i->service?->category?->name ?? $i->product?->category?->name ?? 'Other')->map(fn ($g, $k) => ['category' => $k, 'qty' => (int) $g->sum('qty'), 'revenue' => (int) $g->sum('line_cents')])->sortByDesc('revenue');
        $tot = max(1, $rows->sum('revenue'));
        $rows = $rows->map(fn ($r) => $r + ['share' => round($r['revenue'] * 100 / $tot, 1).'%']);

        return $this->r('Sales by category', ['category' => 'Category', 'qty' => 'Qty', 'revenue' => 'Revenue', 'share' => 'Share'], ['revenue'], $rows, ['category' => 'Total', 'qty' => $rows->sum('qty'), 'revenue' => $rows->sum('revenue')]);
    }

    public function staffPerformance(Carbon $from, Carbon $to): array
    {
        $lines = $this->lines($from, $to)->filter(fn ($i) => $i->staff_id);
        $orders = $this->paidOrders($from, $to)->get();
        $tips = Commission::where('kind', 'tip')->whereBetween('earned_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->groupBy('staff_id')->map(fn ($g) => (int) $g->sum('amount_cents'));
        $comm = Commission::whereIn('kind', ['service', 'product'])->whereBetween('earned_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->groupBy('staff_id')->map(fn ($g) => (int) $g->sum('amount_cents'));
        $names = Staff::withTrashed()->pluck('name', 'id');
        $rows = $lines->groupBy('staff_id')->map(function ($g, $sid) use ($names, $tips, $comm) {
            $svc = $g->where('type', 'service');
            $prod = $g->where('type', 'product');

            return ['staff' => $names[$sid] ?? '#'.$sid, 'treatments' => (int) $svc->sum('qty'), 'service_rev' => (int) $svc->sum('line_cents'), 'retail_rev' => (int) $prod->sum('line_cents'),
                'avg_service' => $svc->sum('qty') ? (int) round($svc->sum('line_cents') / $svc->sum('qty')) : 0, 'commission' => (int) ($comm[$sid] ?? 0), 'tips' => (int) ($tips[$sid] ?? 0)];
        })->sortByDesc('service_rev');

        return $this->r('Staff performance', ['staff' => 'Staff', 'treatments' => 'Treatments', 'service_rev' => 'Service revenue', 'retail_rev' => 'Retail revenue', 'avg_service' => 'Average treatment', 'commission' => 'Commission', 'tips' => 'Tips'],
            ['service_rev', 'retail_rev', 'avg_service', 'commission', 'tips'], $rows, ['staff' => 'Total', 'treatments' => $rows->sum('treatments'), 'service_rev' => $rows->sum('service_rev'), 'retail_rev' => $rows->sum('retail_rev'), 'commission' => $rows->sum('commission'), 'tips' => $rows->sum('tips')],
            [$orders->count().' paid sales in the period.']);
    }

    public function payments(Carbon $from, Carbon $to): array
    {
        $pay = Payment::where('status', 'succeeded')->where('kind', 'sale')->whereBetween('completed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
        $ref = Refund::with('payment')->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->groupBy(fn ($r) => $r->payment?->provider);
        $rows = $pay->groupBy('provider')->map(function ($g, $p) use ($ref) {
            $r = (int) ($ref[$p] ?? collect())->sum('amount_cents');

            return ['method' => ucfirst($p), 'count' => $g->count(), 'amount' => (int) $g->sum('amount_cents'), 'refunds' => $r, 'net' => (int) $g->sum('amount_cents') - $r];
        })->sortByDesc('amount');
        $failed = Payment::where('status', 'failed')->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count();
        $deposits = (int) Payment::where('status', 'succeeded')->where('kind', 'deposit')->whereBetween('completed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount_cents');

        return $this->r('Payments by method', ['method' => 'Method', 'count' => 'Payments', 'amount' => 'Received', 'refunds' => 'Refunded', 'net' => 'Net'], ['amount', 'refunds', 'net'], $rows,
            ['method' => 'Total', 'count' => $rows->sum('count'), 'amount' => $rows->sum('amount'), 'refunds' => $rows->sum('refunds'), 'net' => $rows->sum('net')],
            [$failed.' failed payment attempts. Booking deposits received in the period: '.money($deposits).' (included above once the visit is paid).']);
    }

    public function commissions(Carbon $from, Carbon $to): array
    {
        $c = Commission::whereBetween('earned_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
        $names = Staff::withTrashed()->pluck('name', 'id');
        $rows = $c->groupBy('staff_id')->map(function ($g, $sid) use ($names) {
            $k = fn ($kind) => (int) $g->where('kind', $kind)->sum('amount_cents');

            return ['staff' => $names[$sid] ?? '#'.$sid, 'service' => $k('service'), 'product' => $k('product'), 'service_charge' => $k('service_charge'), 'tips' => $k('tip'),
                'total' => (int) $g->sum('amount_cents'), 'pending' => (int) $g->where('status', 'pending')->sum('amount_cents'), 'paid' => (int) $g->where('status', 'paid')->sum('amount_cents')];
        })->sortByDesc('total');

        return $this->r('Commission per staff', ['staff' => 'Staff', 'service' => 'Service commission', 'product' => 'Product commission', 'service_charge' => 'Service charge share', 'tips' => 'Tips', 'total' => 'Total earned', 'pending' => 'Not yet paid', 'paid' => 'Paid out'],
            ['service', 'product', 'service_charge', 'tips', 'total', 'pending', 'paid'], $rows,
            ['staff' => 'Total'] + collect(['service', 'product', 'service_charge', 'tips', 'total', 'pending', 'paid'])->mapWithKeys(fn ($k) => [$k => $rows->sum($k)])->all(), ['Refunds appear as negative amounts, so a refunded sale earns nothing.']);
    }

    public function appointments(Carbon $from, Carbon $to): array
    {
        $items = AppointmentItem::with('appointment', 'staff')->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
        $av = app(AvailabilityService::class);
        $rows = Staff::therapists()->orderBy('name')->get()->map(function (Staff $s) use ($items, $from, $to, $av) {
            $mine = $items->where('staff_id', $s->id)->filter(fn ($i) => in_array($i->appointment->status, ['pending', 'booked', 'confirmed', 'checked_in', 'in_service', 'completed'], true));
            $booked = (int) $mine->sum('duration_min');
            $avail = 0;
            for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
                foreach ($av->windows($s, $d->copy()) as [$ws, $we]) {
                    $avail += (int) $ws->diffInMinutes($we);
                }
            }

            return ['staff' => $s->name, 'bookings' => $mine->count(), 'booked_hours' => round($booked / 60, 1), 'available_hours' => round($avail / 60, 1), 'utilisation' => $avail ? round($booked * 100 / $avail, 1).'%' : '-'];
        });
        $appts = Appointment::whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
        $status = $appts->groupBy('status')->map->count();
        $done = max(1, ($status['completed'] ?? 0) + ($status['no_show'] ?? 0));
        $notes = ['Bookings: '.$appts->count().' ('.$status->map(fn ($n, $k) => "$k $n")->implode(', ').').',
            'No-show rate: '.round(($status['no_show'] ?? 0) * 100 / $done, 1).'%. Online bookings: '.$appts->where('source', 'online')->count().'.'];

        return $this->r('Appointments and utilisation', ['staff' => 'Therapist', 'bookings' => 'Treatments booked', 'booked_hours' => 'Booked hours', 'available_hours' => 'Available hours', 'utilisation' => 'Utilisation'], [], $rows, [], $notes);
    }

    public function clients(Carbon $from, Carbon $to): array
    {
        $orders = $this->paidOrders($from, $to)->whereNotNull('customer_id')->get()->groupBy('customer_id');
        $names = Customer::withTrashed()->pluck('name', 'id');
        $rows = $orders->map(fn ($g, $cid) => ['client' => $names[$cid] ?? '#'.$cid, 'visits' => $g->count(), 'spend' => (int) $g->sum('total_cents'), 'last' => $g->max('closed_at')?->format('Y-m-d')])->sortByDesc('spend')->take(100);
        $new = Customer::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count();

        return $this->r('Clients: top spenders', ['client' => 'Client', 'visits' => 'Visits', 'spend' => 'Spend', 'last' => 'Last visit'], ['spend'], $rows, ['client' => 'Total', 'visits' => $rows->sum('visits'), 'spend' => $rows->sum('spend')], [$new.' new clients added in the period.']);
    }

    public function loyalty(Carbon $from, Carbon $to): array
    {
        $tx = LoyaltyTransaction::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
        $rows = $tx->groupBy('type')->map(fn ($g, $t) => ['type' => ucfirst($t), 'count' => $g->count(), 'points' => (int) $g->sum('points'), 'value' => (int) $g->sum('points') * app(LoyaltyService::class)->pointValueCents()]);
        $liability = (int) Customer::sum('points_balance');

        return $this->r('Loyalty programme', ['type' => 'Movement', 'count' => 'Entries', 'points' => 'Points', 'value' => 'Value'], ['value'], $rows, [], [
            'Points in circulation: '.number_format($liability).' (worth '.money($liability * app(LoyaltyService::class)->pointValueCents()).' if all were redeemed).',
            'Members: '.Customer::count().'. By tier: '.Customer::with('tier')->get()->groupBy(fn ($c) => $c->tier?->name ?? 'No tier')->map->count()->map(fn ($n, $k) => "$k $n")->implode(', ').'.',
        ]);
    }

    public function inventory(): array
    {
        $rows = Product::with('supplier')->where('active', true)->orderBy('name')->get()->map(fn (Product $p) => [
            'name' => $p->name, 'kind' => ucfirst($p->kind), 'stock' => $p->stock_qty.' '.$p->unit, 'reorder' => $p->reorder_level.' '.$p->unit,
            'cost' => (int) $p->cost_cents, 'value' => (int) round($p->stock_qty * $p->cost_cents), 'supplier' => $p->supplier?->name ?? '-', 'status' => $p->isLow() ? 'REORDER' : 'OK',
        ]);

        return $this->r('Inventory and reorder', ['name' => 'Product', 'kind' => 'Kind', 'stock' => 'In stock', 'reorder' => 'Reorder at', 'cost' => 'Unit cost', 'value' => 'Stock value', 'supplier' => 'Supplier', 'status' => 'Status'],
            ['cost', 'value'], $rows, ['name' => 'Total', 'value' => $rows->sum('value')]);
    }

    public function usage(Carbon $from, Carbon $to): array
    {
        $rows = StockMovement::with('product', 'staff')->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->latest('id')->limit(1000)->get()->map(fn ($m) => [
            'when' => $m->created_at->format('Y-m-d H:i'), 'product' => $m->product?->name, 'type' => ucfirst($m->type), 'qty' => $m->qty, 'balance' => $m->balance_after, 'note' => $m->note, 'by' => $m->staff?->name ?? '-',
        ]);

        return $this->r('Stock movements', ['when' => 'When', 'product' => 'Product', 'type' => 'Type', 'qty' => 'Qty', 'balance' => 'Balance after', 'note' => 'Note', 'by' => 'By'], [], $rows);
    }

    private function usages(Carbon $from, Carbon $to)
    {
        return OrderItemUsage::with(['product', 'staff', 'item'])->whereIn('order_id', $this->paidOrders($from, $to)->pluck('id'))->get();
    }

    /** How far a bottle goes: actual use per treatment against the recipe, treatments per pack, and how many treatments the stock on the shelf will cover. */
    public function yield(Carbon $from, Carbon $to): array
    {
        $rows = $this->usages($from, $to)->groupBy('product_id')->map(function ($g) {
            $p = $g->first()->product;
            $n = max(1, $g->pluck('order_item_id')->unique()->count());
            $used = (float) $g->sum('actual_qty');
            $std = (float) $g->sum('standard_qty');
            $avg = $used / $n;
            $cost = (int) round($g->sum(fn ($u) => $u->actual_qty * $u->unit_cost_cents));

            return [
                'product' => $p?->name, 'unit' => $p?->unit, 'treatments' => $n, 'used' => round($used, 2), 'standard' => round($std, 2), 'variance' => $std > 0 ? round(($used - $std) * 100 / $std, 1).'%' : '-',
                'avg' => round($avg, 2), 'std_avg' => round($std / $n, 2), 'per_pack' => $p?->pack_size && $avg > 0 ? round($p->pack_size / $avg, 1) : '-', 'cost' => $cost,
                'stock' => $p ? round($p->stock_qty, 2) : 0, 'left' => $p && $avg > 0 ? (int) floor(max(0, $p->stock_qty) / $avg) : '-',
            ];
        })->sortByDesc('cost');

        return $this->r('Product yield per treatment', ['product' => 'Product', 'unit' => 'Unit', 'treatments' => 'Treatments', 'used' => 'Used', 'standard' => 'Should have used', 'variance' => 'Over / under', 'avg' => 'Used per treatment', 'std_avg' => 'Usual per treatment',
            'per_pack' => 'Treatments per pack', 'cost' => 'Product cost', 'stock' => 'In stock', 'left' => 'Treatments left in stock'], ['cost'], $rows, ['product' => 'Total', 'cost' => $rows->sum('cost')],
            ['Yield compares what therapists recorded as used with each service\'s standard recipe. A positive variance means more was used than the recipe says. "Treatments per pack" needs the pack size filled in on the product.']);
    }

    /** Who uses how much, per product, against the standard and against the rest of the team. */
    public function usageStaff(Carbon $from, Carbon $to): array
    {
        $u = $this->usages($from, $to);
        $team = $u->groupBy('product_id')->map(fn ($g) => $g->sum('actual_qty') / max(1, $g->pluck('order_item_id')->unique()->count()));
        $limit = (float) setting('usage_variance_alert_percent', 20);
        $rows = $u->groupBy(fn ($x) => $x->staff_id.'|'.$x->product_id)->map(function ($g) use ($team, $limit) {
            $f = $g->first();
            $n = max(1, $g->pluck('order_item_id')->unique()->count());
            $used = (float) $g->sum('actual_qty');
            $std = (float) $g->sum('standard_qty');
            $var = $std > 0 ? ($used - $std) * 100 / $std : null;
            $teamAvg = (float) ($team[$f->product_id] ?? 0);
            $vs = $teamAvg > 0 ? (($used / $n) - $teamAvg) * 100 / $teamAvg : null;

            return [
                'staff' => $f->staff?->name ?? '-', 'product' => $f->product?->name, 'treatments' => $n, 'used' => round($used, 2), 'standard' => round($std, 2), 'variance' => $var === null ? '-' : round($var, 1).'%',
                'avg' => round($used / $n, 2), 'vs_team' => $vs === null ? '-' : ($vs >= 0 ? '+' : '').round($vs, 1).'%', 'cost' => (int) round($g->sum(fn ($x) => $x->actual_qty * $x->unit_cost_cents)),
                'flag' => ($var !== null && abs($var) > $limit) ? ($var > 0 ? 'HIGH' : 'LOW') : '', 'sort' => abs($var ?? 0),
            ];
        })->sortByDesc('sort')->map(fn ($r) => collect($r)->except('sort')->all());

        return $this->r('Product use by therapist', ['staff' => 'Therapist', 'product' => 'Product', 'treatments' => 'Treatments', 'used' => 'Used', 'standard' => 'Should have used', 'variance' => 'Over / under', 'avg' => 'Per treatment', 'vs_team' => 'Against team average', 'cost' => 'Cost', 'flag' => 'Flag'], ['cost'], $rows, [],
            ['HIGH / LOW marks use more than '.$limit.'% away from the recipe. A pattern across many treatments is worth a conversation; one odd treatment usually is not. Extras the therapist added count as use without a standard.']);
    }

    /** What each treatment earns after the products it consumed and the commission it paid. */
    public function serviceMargin(Carbon $from, Carbon $to): array
    {
        $ids = $this->paidOrders($from, $to)->pluck('id');
        $items = OrderItem::where('type', 'service')->whereIn('order_id', $ids)->get();
        $use = OrderItemUsage::whereIn('order_item_id', $items->pluck('id'))->get()->groupBy('order_item_id');
        $comm = Commission::where('kind', 'service')->whereIn('order_item_id', $items->pluck('id'))->get()->groupBy('order_item_id');
        $rate = setting('tax_enabled') && setting('tax_inclusive') ? (float) setting('tax_rate') : 0.0;
        $rows = $items->groupBy('service_id')->map(function ($g) use ($use, $comm, $rate) {
            $rev = (int) $g->sum(fn ($i) => $i->tax_exempt || $rate <= 0 ? $i->line_cents : round($i->line_cents / (1 + $rate / 100)));
            $prod = (int) round($g->sum(fn ($i) => ($use[$i->id] ?? collect())->sum(fn ($u) => $u->actual_qty * $u->unit_cost_cents)));
            $com = (int) $g->sum(fn ($i) => ($comm[$i->id] ?? collect())->sum('amount_cents'));
            $n = (int) $g->sum('qty');
            $m = $rev - $prod - $com;

            return ['service' => $g->first()->name, 'sold' => $n, 'revenue' => $rev, 'product_cost' => $prod, 'product_each' => $n ? intdiv($prod, $n) : 0, 'commission' => $com, 'margin' => $m, 'margin_pct' => $rev > 0 ? round($m * 100 / $rev, 1).'%' : '-'];
        })->sortByDesc('margin');

        return $this->r('Treatment cost and margin', ['service' => 'Treatment', 'sold' => 'Sold', 'revenue' => 'Revenue (no tax)', 'product_cost' => 'Product cost', 'product_each' => 'Product cost each', 'commission' => 'Commission', 'margin' => 'Margin', 'margin_pct' => 'Margin %'],
            ['revenue', 'product_cost', 'product_each', 'commission', 'margin'], $rows, ['service' => 'Total', 'sold' => $rows->sum('sold'), 'revenue' => $rows->sum('revenue'), 'product_cost' => $rows->sum('product_cost'), 'commission' => $rows->sum('commission'), 'margin' => $rows->sum('margin')]);
    }

    public function usageLog(Carbon $from, Carbon $to): array
    {
        $rows = $this->usages($from, $to)->sortByDesc('id')->take(1500)->map(fn ($u) => [
            'when' => $u->created_at->format('Y-m-d H:i'), 'service' => $u->item?->name, 'staff' => $u->staff?->name, 'product' => $u->product?->name, 'standard' => (float) $u->standard_qty, 'actual' => (float) $u->actual_qty,
            'diff' => round($u->actual_qty - $u->standard_qty, 3), 'extra' => $u->extra ? 'extra' : '', 'note' => $u->note,
        ]);

        return $this->r('Product use, treatment by treatment', ['when' => 'When', 'service' => 'Treatment', 'staff' => 'Therapist', 'product' => 'Product', 'standard' => 'Usual', 'actual' => 'Used', 'diff' => 'Difference', 'extra' => 'Extra', 'note' => 'Reason'], [], $rows);
    }

    public function shifts(Carbon $from, Carbon $to): array
    {
        $rows = TillShift::with('staff')->whereBetween('opened_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->latest('id')->get()->map(fn (TillShift $s) => [
            'cashier' => $s->staff?->name, 'opened' => $s->opened_at->format('Y-m-d H:i'), 'closed' => $s->closed_at?->format('Y-m-d H:i') ?? 'OPEN', 'float' => (int) $s->opening_float_cents,
            'expected' => (int) ($s->expected_cash_cents ?? app(ShiftService::class)->summary($s)['expected_cash_cents']), 'counted' => $s->counted_cash_cents, 'variance' => $s->variance_cents, 'note' => $s->note,
        ]);

        return $this->r('Till shifts', ['cashier' => 'Cashier', 'opened' => 'Opened', 'closed' => 'Closed', 'float' => 'Float', 'expected' => 'Expected cash', 'counted' => 'Counted', 'variance' => 'Variance', 'note' => 'Note'],
            ['float', 'expected', 'counted', 'variance'], $rows, ['cashier' => 'Total variance', 'variance' => $rows->sum(fn ($r) => (int) $r['variance'])]);
    }

    public function attendance(Carbon $from, Carbon $to): array
    {
        $svc = app(AttendanceService::class);
        $rows = Staff::where('active', true)->orderBy('name')->get()->map(function (Staff $s) use ($svc, $from, $to) {
            $m = $svc->minutesBetween($s->id, $from->copy()->startOfDay(), $to->copy()->endOfDay());
            $days = AttendanceSession::where('staff_id', $s->id)->whereBetween('clock_in_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->groupBy(fn ($a) => $a->clock_in_at->format('Y-m-d'))->count();

            return ['staff' => $s->name, 'days' => $days, 'hours' => round($m / 60, 2)];
        })->filter(fn ($r) => $r['hours'] > 0 || $r['days'] > 0);

        return $this->r('Staff hours', ['staff' => 'Staff', 'days' => 'Days worked', 'hours' => 'Hours'], [], $rows, ['staff' => 'Total', 'days' => $rows->sum('days'), 'hours' => round($rows->sum('hours'), 2)]);
    }

    public function expenses(Carbon $from, Carbon $to): array
    {
        $ex = Expense::with('category')->where('status', 'approved')->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();
        $rows = $ex->groupBy(fn ($e) => $e->category?->name ?? 'Other')->map(fn ($g, $k) => ['category' => $k, 'count' => $g->count(), 'amount' => (int) $g->sum('amount_cents')])->sortByDesc('amount');

        return $this->r('Expenses by category', ['category' => 'Category', 'count' => 'Entries', 'amount' => 'Amount'], ['amount'], $rows, ['category' => 'Total', 'count' => $rows->sum('count'), 'amount' => $rows->sum('amount')],
            [Expense::where('status', 'pending')->count().' expenses are waiting for approval and are not counted.']);
    }

    public function payouts(Carbon $from, Carbon $to): array
    {
        $rows = Payout::with('staff')->where('status', 'paid')->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->map(fn (Payout $p) => [
            'ref' => $p->ref, 'staff' => $p->staff?->name, 'period' => $p->period_start->format('d M').' - '.$p->period_end->format('d M'), 'salary' => (int) ($p->base_cents + $p->hourly_cents), 'commission' => (int) $p->commission_cents,
            'tips' => (int) ($p->tips_cents + $p->service_charge_cents), 'adjust' => (int) ($p->bonus_cents - $p->deduction_cents), 'net' => (int) $p->net_cents, 'paid' => $p->paid_at?->format('Y-m-d'), 'method' => $p->method,
        ]);

        return $this->r('Staff payouts', ['ref' => 'Ref', 'staff' => 'Staff', 'period' => 'Period', 'salary' => 'Salary / hourly', 'commission' => 'Commission', 'tips' => 'Tips and service charge', 'adjust' => 'Bonus less deductions', 'net' => 'Net paid', 'paid' => 'Paid on', 'method' => 'Method'],
            ['salary', 'commission', 'tips', 'adjust', 'net'], $rows, ['ref' => 'Total'] + collect(['salary', 'commission', 'tips', 'adjust', 'net'])->mapWithKeys(fn ($k) => [$k => $rows->sum($k)])->all());
    }

    public function statutory(Carbon $from, Carbon $to): array
    {
        $rows = Payout::with('staff')->where('statutory_applied', true)->whereIn('status', ['approved', 'paid'])->whereBetween('period_end', [$from->toDateString(), $to->toDateString()])->get()->map(fn (Payout $p) => [
            'pin' => $p->staff?->kra_pin, 'name' => $p->staff?->name, 'id' => $p->staff?->national_id, 'nssf_no' => $p->staff?->nssf_no, 'shif_no' => $p->staff?->shif_no, 'period' => $p->period_start->format('M Y'),
            'gross' => (int) $p->gross_cents, 'nssf' => (int) $p->nssf_cents, 'shif' => (int) $p->shif_cents, 'ahl' => (int) $p->ahl_cents, 'taxable' => (int) $p->taxable_cents, 'relief' => (int) $p->relief_cents,
            'paye' => (int) $p->paye_cents, 'er_nssf' => (int) $p->employer_nssf_cents, 'er_ahl' => (int) $p->employer_ahl_cents, 'nita' => (int) $p->nita_cents,
        ]);
        $m = ['gross', 'nssf', 'shif', 'ahl', 'taxable', 'relief', 'paye', 'er_nssf', 'er_ahl', 'nita'];

        return $this->r('Statutory returns', ['pin' => 'KRA PIN', 'name' => 'Employee', 'id' => 'National ID', 'nssf_no' => 'NSSF no.', 'shif_no' => 'SHA no.', 'period' => 'Month', 'gross' => 'Gross', 'nssf' => 'NSSF', 'shif' => 'SHIF', 'ahl' => 'Housing levy',
            'taxable' => 'Taxable pay', 'relief' => 'Relief', 'paye' => 'PAYE', 'er_nssf' => 'Employer NSSF', 'er_ahl' => 'Employer housing', 'nita' => 'NITA'], $m, $rows, ['name' => 'Total'] + collect($m)->mapWithKeys(fn ($k) => [$k => $rows->sum($k)])->all(),
            ['Employees missing a KRA PIN, NSSF or SHA number: '.$rows->filter(fn ($r) => ! $r['pin'] || ! $r['nssf_no'] || ! $r['shif_no'])->count().'. Fix them under Staff before filing. Check every rate with your accountant.']);
    }

    public function feedbackReport(Carbon $from, Carbon $to): array
    {
        $items = FeedbackItem::with(['staff', 'service'])->whereHas('feedback', fn ($q) => $q->whereBetween('submitted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))->get();
        $rows = collect();
        foreach ($items->where('kind', 'staff')->groupBy('staff_id') as $g) {
            $rows->push(['kind' => 'Therapist', 'name' => $g->first()->staff?->name, 'n' => $g->count(), 'avg' => round($g->avg('rating'), 2), 'low' => $g->where('rating', '<=', (int) setting('feedback_low_rating', 3))->count()]);
        }
        foreach ($items->where('kind', 'service')->groupBy('service_id') as $g) {
            $rows->push(['kind' => 'Service', 'name' => $g->first()->service?->name, 'n' => $g->count(), 'avg' => round($g->avg('rating'), 2), 'low' => $g->where('rating', '<=', (int) setting('feedback_low_rating', 3))->count()]);
        }

        return $this->r('Customer feedback', ['kind' => 'Type', 'name' => 'Name', 'n' => 'Ratings', 'avg' => 'Average (of 5)', 'low' => 'Low ratings'], [], $rows->sortByDesc('avg'));
    }

    public function pnl(Carbon $from, Carbon $to): array
    {
        $orders = $this->paidOrders($from, $to)->get();
        $sales = (int) $orders->sum('total_cents') - (int) $orders->sum('tax_cents') - (int) $orders->sum('service_charge_cents');
        if (! setting('tax_inclusive')) {
            $sales = (int) $orders->sum('total_cents') - (int) $orders->sum('tax_cents') - (int) $orders->sum('service_charge_cents');
        }
        $sc = (int) $orders->sum('service_charge_cents');
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $comm = Commission::whereBetween('earned_at', $range);
        $commission = (int) (clone $comm)->whereIn('kind', ['service', 'product'])->sum('amount_cents');
        $scShare = (int) (clone $comm)->where('kind', 'service_charge')->sum('amount_cents');
        $wages = (int) Payout::where('status', 'paid')->whereBetween('paid_at', $range)->selectRaw('COALESCE(SUM(base_cents + hourly_cents),0) as t')->value('t');
        $exp = (int) Expense::where('status', 'approved')->whereBetween('date', [$from->toDateString(), $to->toDateString()])->sum('amount_cents');
        $cogs = (int) StockMovement::where('type', 'sale')->whereBetween('created_at', $range)->get()->sum(fn ($m) => abs($m->qty) * $m->unit_cost_cents);
        $usage = (int) StockMovement::where('type', 'usage')->whereBetween('created_at', $range)->get()->sum(fn ($m) => abs($m->qty) * $m->unit_cost_cents);
        $net = $sales + ($sc - $scShare) - $commission - $wages - $exp - $cogs - $usage;
        $rows = [
            ['line' => 'Sales (after discounts, without tax and service charge)', 'amount' => $sales],
            ['line' => 'Service charge kept by the business', 'amount' => $sc - $scShare],
            ['line' => 'Staff commission', 'amount' => -$commission],
            ['line' => 'Salaries and hourly wages paid', 'amount' => -$wages],
            ['line' => 'Cost of retail goods sold', 'amount' => -$cogs],
            ['line' => 'Treatment consumables used', 'amount' => -$usage],
            ['line' => 'Operating expenses (approved)', 'amount' => -$exp],
            ['line' => 'PROFIT BEFORE TAX AND OWNER DRAWINGS', 'amount' => $net],
        ];

        return $this->r('Profit and loss', ['line' => 'Line', 'amount' => 'Amount'], ['amount'], $rows, [], [
            'Tips are not income: they pass to staff. Wages are counted when paid; commission when earned, so a month with unpaid payroll can look better than it is.',
            'Cost of goods and consumables use each item\'s cost at the time of movement.',
        ]);
    }

    /** Dashboard numbers for a day or a month. */
    public function kpis(Carbon $from, Carbon $to): array
    {
        $orders = $this->paidOrders($from, $to)->get();
        $appts = Appointment::whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();

        return [
            'sales_cents' => (int) $orders->sum('total_cents'),
            'orders' => $orders->count(),
            'avg_cents' => $orders->count() ? (int) round($orders->avg('total_cents')) : 0,
            'tips_cents' => (int) $orders->sum('tip_cents'),
            'appointments' => $appts->whereNotIn('status', ['cancelled'])->count(),
            'no_shows' => $appts->where('status', 'no_show')->count(),
            'online' => $appts->where('source', 'online')->count(),
            'new_clients' => Customer::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count(),
        ];
    }
}
