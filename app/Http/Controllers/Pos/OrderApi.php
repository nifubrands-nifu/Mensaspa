<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Services\OrderPresenter;
use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Http\Request;

class OrderApi extends Controller
{
    public function __construct(private OrderService $orders) {}

    private function out(Order $o)
    {
        return $this->ok(['order' => OrderPresenter::make($o)]);
    }

    public function index()
    {
        $list = Order::with('customer', 'assignee')->whereIn('status', ['open', 'held'])->latest('id')->limit(100)->get()->map(fn ($o) => [
            'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'label' => $o->label ?: ($o->customer?->name ?? 'Walk-in'),
            'total_cents' => (int) $o->total_cents, 'items' => $o->items()->count(), 'opened' => $o->opened_at->format('H:i'), 'therapist' => $o->assignee?->name,
            'mine' => $o->staff_id === auth()->id(),
        ]);

        return $this->ok(['orders' => $list]);
    }

    public function store(Request $r)
    {
        $o = $this->orders->open($r->user(), [
            'customer_id' => $r->input('customer_id'), 'assignee_id' => $r->input('assignee_id'), 'label' => $r->input('label'),
        ]);

        return $this->out($this->orders->fresh($o->id));
    }

    public function show(Order $order)
    {
        return $this->out($this->orders->fresh($order->id));
    }

    public function fromAppointment(Appointment $appointment, Request $r)
    {
        return $this->out($this->orders->fromAppointment($appointment, $r->user()));
    }

    public function addItem(Request $r, Order $order)
    {
        $d = $r->validate(['type' => 'required|in:service,product', 'id' => 'required|integer', 'variant_id' => 'nullable|integer', 'qty' => 'nullable|integer|min:1|max:99', 'staff_id' => 'nullable|integer']);
        $o = $d['type'] === 'service'
            ? $this->orders->addService($order, Service::findOrFail($d['id']), $d['variant_id'] ?? null, $d['qty'] ?? 1, $d['staff_id'] ?? null)
            : $this->orders->addProduct($order, Product::findOrFail($d['id']), $d['qty'] ?? 1, $d['staff_id'] ?? null);

        return $this->out($o);
    }

    public function updateItem(Request $r, Order $order, int $item)
    {
        $c = $r->only(['qty', 'staff_id', 'note', 'discount_type', 'discount_value']);
        if ($r->has('unit_price')) {
            $c['unit_price_cents'] = Money::toCents($r->input('unit_price'));
        }

        return $this->out($this->orders->updateItem($order, $item, $c, $r->user()));
    }

    public function removeItem(Request $r, Order $order, int $item)
    {
        return $this->out($this->orders->removeItem($order, $item, $r->user()));
    }

    /** The therapist records what the treatment used. */
    public function usage(Request $r, Order $order, int $item)
    {
        if (! $r->user()->hasPerm('usage.record') && ! $r->user()->hasPerm('pos.sell')) {
            throw new ApiException('You may not record product use.', 'PERMISSION', 403);
        }
        $d = $r->validate(['rows' => 'required|array', 'rows.*.product_id' => 'required|integer', 'rows.*.qty' => 'required|numeric|min:0', 'rows.*.note' => 'nullable|string|max:200', 'confirm' => 'nullable|boolean']);
        $line = $order->items()->whereKey($item)->firstOrFail();
        app(\App\Services\UsageService::class)->record($order, $line, $d['rows'], $r->user(), $r->boolean('confirm'));

        return $this->out($this->orders->fresh($order->id));
    }

    public function customer(Request $r, Order $order)
    {
        $c = $r->filled('customer_id') ? Customer::findOrFail($r->input('customer_id')) : null;

        return $this->out($this->orders->setCustomer($order, $c));
    }

    public function assignee(Request $r, Order $order)
    {
        return $this->out($this->orders->setAssignee($order, $r->input('staff_id') ?: null, $r->boolean('apply_to_lines')));
    }

    public function discount(Request $r, Order $order)
    {
        $d = $r->validate(['type' => 'nullable|in:percent,fixed', 'value' => 'nullable|numeric|min:0', 'reason' => 'nullable|string|max:120']);
        if (($d['type'] ?? null) && empty($d['reason'])) {
            throw new ApiException('Say why the discount is given.', 'REASON');
        }

        return $this->out($this->orders->setDiscount($order, $d['type'] ?? null, isset($d['value']) ? (float) $d['value'] : null, $d['reason'] ?? null, $r->user()));
    }

    public function serviceCharge(Request $r, Order $order)
    {
        return $this->out($this->orders->setServiceCharge($order, $r->boolean('on')));
    }

    public function tip(Request $r, Order $order)
    {
        $cents = $r->has('percent')
            ? \App\Support\Money::pct((int) $order->total_cents, (float) $r->input('percent'))
            : Money::toCents($r->input('amount', 0));

        return $this->out($this->orders->setTip($order, $cents, $r->input('staff_id') ?: null));
    }

    public function notes(Request $r, Order $order)
    {
        return $this->out($this->orders->setNotes($order, $r->input('notes'), $r->input('label')));
    }

    public function hold(Order $order)
    {
        return $this->out($this->orders->hold($order));
    }

    public function resume(Order $order)
    {
        return $this->out($this->orders->resume($order));
    }

    public function void(Request $r, Order $order)
    {
        if (! $r->user()->hasPerm('pos.void') && $order->staff_id !== $r->user()->id) {
            throw new ApiException('Only the person who opened a ticket, or a manager, can void it.', 'PERMISSION', 403);
        }
        $reason = trim((string) $r->input('reason', ''));
        if ($reason === '' && $order->items()->exists()) {
            throw new ApiException('A reason is needed to void a ticket with items.', 'REASON');
        }

        return $this->out($this->orders->void($order, $reason ?: 'Empty ticket', $r->user()));
    }

    public function closeFree(Request $r, Order $order)
    {
        return $this->out($this->orders->closeFree($order, $r->user()));
    }
}
