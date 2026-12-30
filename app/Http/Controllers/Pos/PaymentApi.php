<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentManager;
use App\Services\OrderPresenter;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Support\Money;
use Illuminate\Http\Request;

class PaymentApi extends Controller
{
    public function __construct(private PaymentService $payments, private OrderService $orders, private PaymentManager $manager) {}

    public function methods()
    {
        return $this->ok(['methods' => $this->manager->enabledForTill()]);
    }

    public function charge(Request $r, Order $order)
    {
        $d = $r->validate(['provider' => 'required|string', 'amount' => 'nullable|numeric|min:0', 'fields' => 'nullable|array', 'etims_mode' => 'nullable|in:fiscal,non_fiscal']);
        if (isset($d['etims_mode']) && $order->isEditable()) { $order->forceFill(['etims_mode' => $d['etims_mode']])->save(); }
        $fields = $d['fields'] ?? [];
        if (isset($fields['tendered'])) {
            $fields['tendered_cents'] = Money::toCents($fields['tendered']);
        }
        $p = $this->payments->start($order, $d['provider'], Money::toCents($d['amount'] ?? 0), $fields, $r->user(), $r->header('Idempotency-Key'));

        return $this->ok(['payment' => $p->toLite(), 'order' => OrderPresenter::make($this->orders->fresh($order->id))]);
    }

    /** The till polls this every few seconds while a mobile or card payment is pending. */
    public function show(Payment $payment)
    {
        $p = $this->payments->check($payment);

        return $this->ok(['payment' => $p->toLite(), 'order' => $p->order_id ? OrderPresenter::make($this->orders->fresh($p->order_id)) : null]);
    }

    public function cancel(Request $r, Payment $payment)
    {
        $p = $this->payments->cancel($payment, $r->user());

        return $this->ok(['payment' => $p->toLite(), 'order' => $p->order_id ? OrderPresenter::make($this->orders->fresh($p->order_id)) : null]);
    }

    public function refund(Request $r, Payment $payment, RefundService $refunds)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'reason' => 'required|string|max:200']);
        $refund = $refunds->refund($payment, Money::toCents($d['amount']), $d['reason'], $r->user());

        return $this->ok(['refund_id' => $refund->id, 'method' => $refund->method, 'note' => $refund->method === 'manual' ? 'Pay the client back yourself (M-Pesa, card terminal or bank). It is recorded as a manual refund.' : 'Cash taken out of the till.']);
    }
}
