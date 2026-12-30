<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\Staff;
use App\Payments\PaymentManager;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Payments\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Takes payments for sales and booking deposits. The till never talks to a provider directly: it asks here, and here asks the provider.
 * A payment is created before the provider is called, so a crash can never lose track of money that may have moved.
 */
class PaymentService
{
    public function __construct(private PaymentManager $manager, private ShiftService $shifts, private OrderService $orders) {}

    public function event(?Payment $p, string $event, array $payload = []): void
    {
        PaymentEvent::create(['payment_id' => $p?->id, 'event' => $event, 'payload' => $payload ?: null]);
    }

    /** Start a payment on an order. Returns the payment (maybe still pending). */
    public function start(Order $order, string $code, int $amountCents, array $fields, Staff $by, ?string $idemKey = null): Payment
    {
        if ($idemKey && ($dup = Payment::where('idempotency_key', $idemKey)->first())) {
            return $dup;   // a retry replays the first result instead of charging twice
        }
        $order = Order::with('customer.tier')->findOrFail($order->id);
        if (! in_array($order->status, ['open', 'held'], true)) {
            throw new ApiException('This sale is '.$order->status.'.', 'ORDER_LOCKED', 409);
        }
        if (! $by->hasPerm('pos.sell')) {
            throw new ApiException('You may not take payments.', 'PERMISSION', 403);
        }
        if (! $order->items()->exists()) {
            throw new ApiException('Add a service or product first.', 'EMPTY');
        }
        if ($running = \App\Models\TreatmentSession::where('order_id', $order->id)->where('status', 'running')->count()) {
            throw new ApiException($running.' treatment timer(s) are still running. Stop them first.', 'SESSION_RUNNING', 422, ['running' => $running]);
        }
        if ($names = app(UsageService::class)->unconfirmed($order)) {
            throw new ApiException('Confirm the products used for: '.implode(', ', $names).'.', 'USAGE_UNCONFIRMED', 422, ['lines' => $names]);
        }
        $due = $order->dueCents() - (int) Payment::where('order_id', $order->id)->where('status', 'pending')->sum('amount_cents');
        if ($due <= 0) {
            throw new ApiException('Nothing left to pay.', 'NOTHING_DUE');
        }

        $class = $this->manager->class($code);
        $row = $this->manager->row($code);
        if (! $class || ! $row || ! $row->enabled) {
            throw new ApiException('That payment method is not switched on.', 'METHOD_OFF');
        }
        $tender = $class::tender();
        $amountCents = $code === 'loyalty' ? $due : min($amountCents > 0 ? $amountCents : $due, $due);

        $tendered = null;
        $change = 0;
        if ($code === 'cash') {
            $tendered = (int) ($fields['tendered_cents'] ?? 0) ?: $amountCents;
            if ($tendered < $amountCents) {
                throw new ApiException('The cash handed over is less than the amount.', 'TENDERED');
            }
            $change = $tendered - $amountCents;
        }
        if (! empty($tender['whole_amount']) && $amountCents % 100 !== 0) {
            throw new ApiException($class::label().' takes whole amounts only. Pay '.money(intdiv($amountCents, 100) * 100).' or round up.', 'WHOLE_AMOUNT');
        }
        if (! empty($tender['needs_customer']) && ! $order->customer) {
            throw new ApiException('Add the client to the ticket first.', 'NEEDS_CLIENT');
        }

        $shift = $this->shifts->forPayment($by);

        $payment = Payment::create([
            'order_id' => $order->id, 'shift_id' => $shift?->id, 'staff_id' => $by->id, 'kind' => 'sale', 'provider' => $code,
            'amount_cents' => $amountCents, 'tendered_cents' => $tendered, 'change_cents' => $change, 'status' => 'pending',
            'merchant_ref' => strtoupper(Str::random(4)).'-'.$order->id.'-'.now()->format('His').strtoupper(Str::random(3)),
            'phone' => isset($fields['phone']) ? (string) $fields['phone'] : null, 'idempotency_key' => $idemKey,
        ]);
        $this->event($payment, 'created', ['provider' => $code, 'amount_cents' => $amountCents]);

        $this->dispatch($payment, $order, $fields, $order->customer, $due);

        return $payment->fresh();
    }

    /** Booking deposit, taken online or at the desk before the visit. No order yet. */
    public function startDeposit(Appointment $a, string $code, int $amountCents, array $fields, ?Staff $by = null): Payment
    {
        $class = $this->manager->class($code);
        $row = $this->manager->row($code);
        if (! $class || ! $row || ! $row->enabled || empty($class::tender()['deposit_ok'])) {
            throw new ApiException('That payment method cannot take a deposit.', 'METHOD_OFF');
        }
        $remaining = (int) $a->deposit_cents - (int) $a->deposit_paid_cents;
        if ($remaining <= 0) {
            throw new ApiException('The deposit is already paid.', 'NOTHING_DUE');
        }
        $amountCents = min($amountCents > 0 ? $amountCents : $remaining, $remaining);
        if (! empty($class::tender()['whole_amount']) && $amountCents % 100 !== 0) {
            $amountCents = (int) (ceil($amountCents / 100) * 100);
        }
        $payment = Payment::create([
            'appointment_id' => $a->id, 'staff_id' => $by?->id, 'kind' => 'deposit', 'provider' => $code, 'amount_cents' => $amountCents,
            'status' => 'pending', 'merchant_ref' => strtoupper(Str::random(4)).'-D'.$a->id.'-'.now()->format('His').strtoupper(Str::random(3)),
            'phone' => isset($fields['phone']) ? (string) $fields['phone'] : $a->customer_phone,
        ]);
        $this->event($payment, 'created', ['provider' => $code, 'deposit' => true]);
        $this->dispatch($payment, null, $fields + ['email' => $a->customer_email, 'phone' => $a->customer_phone], null, $amountCents, 'Deposit '.$a->ref);

        return $payment->fresh();
    }

    private function dispatch(Payment $payment, ?Order $order, array $fields, $customer, int $due, ?string $desc = null): void
    {
        $provider = $this->manager->make($payment->provider);
        $req = new PaymentRequest(
            merchantRef: $payment->merchant_ref, amountCents: (int) $payment->amount_cents, currency: (string) setting('currency', 'KES'),
            description: $desc ?? ('Order '.($order?->number ?? $payment->merchant_ref)), webhookUrl: $this->manager->webhookUrl($payment->provider),
            fields: $fields, dueCents: $due, order: $order, customer: $customer,
        );
        try {
            $result = $provider->charge($req);
        } catch (\Throwable $e) {
            report($e);
            $result = PaymentResult::failed('The payment provider did not answer. Nothing was charged: try again.');
        }
        $settled = $this->settle($payment, $result);
        $this->afterSettled($settled);
    }

    /** Apply a provider's answer to a payment. Safe to call repeatedly: a settled payment stays settled (except a late success). */
    public function settle(Payment $payment, PaymentResult $r): Payment
    {
        return DB::transaction(function () use ($payment, $r) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $p->checks = (int) $p->checks + 1;
            if ($r->reference && ! $p->reference) {
                $p->reference = $r->reference;
            }
            if ($r->message) {
                $p->message = mb_substr($r->message, 0, 250);
            }
            if ($r->link) {
                $p->redirect_url = $r->link;
            }
            if ($r->meta) {
                $p->meta = array_merge($p->meta ?? [], $r->meta);
            }

            if ($p->status === 'pending') {
                if ($r->status === PaymentResult::SUCCEEDED) {
                    if ($r->amountCents !== null && $r->amountCents !== (int) $p->amount_cents) {
                        $p->amount_cents = $r->amountCents;
                    }
                    $p->status = 'succeeded';
                    $p->receipt = $r->receipt ?: $p->receipt;
                    $p->completed_at = now();
                    if ($p->provider === 'cash' && $p->tendered_cents !== null) {
                        $p->change_cents = max(0, (int) $p->tendered_cents - (int) $p->amount_cents);
                    }
                } elseif ($r->status === PaymentResult::FAILED) {
                    $p->status = 'failed';
                    $p->completed_at = now();
                }
            } elseif (in_array($p->status, ['cancelled', 'failed'], true) && $r->status === PaymentResult::SUCCEEDED) {
                // The money arrived after we gave up. It is real: record it and flag it for a person.
                $p->status = 'succeeded';
                $p->receipt = $r->receipt ?: $p->receipt;
                $p->completed_at = now();
                $p->meta = array_merge($p->meta ?? [], ['late_success' => true]);
                $this->event($p, 'late_success');
            }
            $p->save();
            $this->event($p, 'settled:'.$p->status, ['result' => $r->status]);

            return $p;
        }, 3);
    }

    /** Called after a payment reaches a final state: moves the order or the booking forward. */
    public function afterSettled(Payment $p): void
    {
        if ($p->status !== 'succeeded') {
            return;
        }
        if ($p->kind === 'gift_card' && $p->gift_card_id) {
            DB::transaction(function () use ($p) {
                $card = GiftCard::whereKey($p->gift_card_id)->lockForUpdate()->first();
                if (! $card || ! in_array($card->status, ['pending_payment', 'cancelled'], true)) return;
                if (! empty($p->meta['payment_amount_mismatch'])) {
                    $this->event($p, 'gift_card_activation_blocked_amount_mismatch', ['expected_cents' => (int) $p->amount_cents, 'callback_amount_cents' => (int) ($p->meta['callback_amount_cents'] ?? 0)]);
                    return;
                }
                // Only verified provider success reaches afterSettled; lock + pending-state check make callbacks idempotent.
                $card->update(['status' => 'active', 'balance_cents' => $card->initial_value_cents, 'paid_at' => now(), 'payment_provider' => $p->provider, 'payment_reference' => $p->receipt ?: $p->reference]);
                GiftCardTransaction::firstOrCreate(['payment_id' => $p->id], [
                    'gift_card_id' => $card->id, 'type' => 'issue', 'amount_cents' => $card->initial_value_cents,
                    'balance_after_cents' => $card->balance_cents, 'reference' => $p->receipt ?: $p->reference, 'note' => 'Gift card payment verified by provider',
                ]);
            });
            $card = GiftCard::with('recipient')->find($p->gift_card_id);
            if ($card?->recipient) {
                if (! $card->recipient->loyalty_enrolled_at) $card->recipient->forceFill(['loyalty_enrolled_at' => now()])->save();
                app(LoyaltyService::class)->ensureWallet($card->recipient);
            }
            return;
        }
        if ($p->kind === 'deposit' && $p->appointment_id) {
            $a = Appointment::find($p->appointment_id);
            if ($a) {
                $a->deposit_paid_cents = (int) Payment::where('appointment_id', $a->id)->where('kind', 'deposit')->where('status', 'succeeded')->sum('amount_cents');
                if ($a->status === 'pending' && $a->deposit_paid_cents >= $a->deposit_cents) {
                    $a->status = setting('booking_auto_confirm') ? 'confirmed' : 'booked';
                }
                $a->save();
                if ($a->order_id) {
                    $p->update(['order_id' => $a->order_id]);
                    $this->orders->afterPayment(Order::find($a->order_id));
                }
                $fresh = $a->fresh(['items.staff', 'customer']);
                app(Notifier::class)->depositReceived($fresh, (int) $p->amount_cents);
                app(AppointmentService::class)->notifyConfirmed($fresh);
            }

            return;
        }
        if ($p->order_id) {
            $this->orders->afterPayment(Order::find($p->order_id));
        }
    }

    /** Ask the provider where a pending payment stands. */
    public function check(Payment $p): Payment
    {
        $p->refresh();
        if ($p->status !== 'pending') {
            return $p;
        }
        $provider = $this->manager->make($p->provider);
        try {
            $result = $provider->status($p);
        } catch (\Throwable $e) {
            report($e);
            $result = PaymentResult::pending($p->reference, 'Could not reach the provider just now. Still waiting.');
        }
        $p = $this->settle($p, $result);
        $this->afterSettled($p);

        return $p->fresh();
    }

    /** A provider called back. The callback is never trusted on its own: the status is asked again. */
    public function handleWebhook(string $code, WebhookEvent $e): ?Payment
    {
        $p = Payment::where('provider', $code)->where(fn ($q) => $q->where('reference', $e->reference)->orWhere('merchant_ref', $e->reference))->first();
        if (! $p) {
            $this->event(null, 'webhook_unmatched', ['provider' => $code, 'reference' => $e->reference]);

            return null;
        }
        $this->event($p, 'webhook', ['provider' => $code]);
        $provider = $this->manager->make($code);
        try {
            $verified = $provider->status($p);
        } catch (\Throwable $ex) {
            report($ex);
            $verified = PaymentResult::pending($p->reference, 'Could not verify yet.');
        }
        // A failure reported by the callback is taken as it stands; a success must be confirmed by the provider.
        if ($verified->status === PaymentResult::SUCCEEDED && $e->result?->amountCents !== null && (int) $e->result->amountCents !== (int) $p->amount_cents) {
            $p->meta = array_merge($p->meta ?? [], ['payment_amount_mismatch' => true, 'callback_amount_cents' => (int) $e->result->amountCents]);
            $p->save();
            $this->event($p, 'provider_amount_mismatch', ['expected_cents' => (int) $p->amount_cents, 'callback_amount_cents' => (int) $e->result->amountCents]);
            $verified = PaymentResult::failed('M-Pesa confirmed a different amount. Gift card activation is blocked pending reconciliation.', $p->reference);
        } elseif ($verified->status === PaymentResult::PENDING && $e->result && $e->result->status === PaymentResult::FAILED) {
            $verified = $e->result;
        } elseif ($verified->status === PaymentResult::SUCCEEDED && $e->result?->receipt) {
            // Preserve callback receipt only after provider status independently confirms success.
            $verified = PaymentResult::succeeded($verified->reference, $verified->message ?: 'Provider confirmed payment.', $verified->meta, $e->result->receipt, $verified->amountCents);
        }
        $p = $this->settle($p, $verified);
        $this->afterSettled($p);

        return $p->fresh();
    }

    public function cancel(Payment $p, Staff $by): Payment
    {
        $p = Payment::whereKey($p->id)->lockForUpdate()->firstOrFail();
        if ($p->status !== 'pending') {
            throw new ApiException('That payment is already '.$p->status.'.', 'NOT_PENDING');
        }
        $p->update(['status' => 'cancelled', 'completed_at' => now(), 'message' => 'Cancelled by '.$by->name.'.']);
        $this->event($p, 'cancelled', ['by' => $by->id]);
        AuditLogger::log('payment_cancelled', $p, [], $by->id);

        return $p->fresh();
    }

    /** Scheduler: ask about every payment that is still waiting; give up on the ones nobody answered in 30 minutes. */
    public function reconcile(): int
    {
        $n = 0;
        Payment::where('status', 'pending')->where('created_at', '<', now()->subSeconds(20))->orderBy('id')->limit(100)->each(function (Payment $p) use (&$n) {
            $p = $this->check($p);
            if ($p->status === 'pending' && $p->created_at->lt(now()->subMinutes(30))) {
                $p->update(['status' => 'cancelled', 'completed_at' => now(), 'message' => 'Timed out: nobody answered.']);
                $this->event($p, 'timed_out');
            }
            $n++;
        });

        return $n;
    }
}
