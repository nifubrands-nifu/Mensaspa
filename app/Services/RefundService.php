<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

/**
 * Refunds against a successful payment, with a reason. Cash comes out of the till; points go back to the client's balance.
 * Mobile-money and card refunds are paid back outside the system and recorded here as "manual": the provider reversal APIs are not wired.
 * Commission and loyalty points follow the money.
 */
class RefundService
{
    public function __construct(private CommissionService $commission, private LoyaltyService $loyalty, private InventoryService $inventory, private ShiftService $shifts, private ApprovalService $approvals) {}

    public function refund(Payment $payment, int $amountCents, string $reason, Staff $by, ?string $method = null): Refund
    {
        $this->approvals->check($by, 'pos.refund', $this->approvals->refundOk($by, $amountCents), 'A refund of '.money($amountCents));
        if (trim($reason) === '') {
            throw new ApiException('A reason is needed.', 'REASON');
        }

        return DB::transaction(function () use ($payment, $amountCents, $reason, $by, $method) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'succeeded') {
                throw new ApiException('Only a successful payment can be refunded.', 'NOT_REFUNDABLE');
            }
            $left = (int) $p->amount_cents - $p->refunds()->sum('amount_cents');
            if ($amountCents <= 0 || $amountCents > $left) {
                throw new ApiException('You can refund up to '.money($left).' on this payment.', 'AMOUNT');
            }
            $order = Order::findOrFail($p->order_id);
            $method ??= $p->provider === 'cash' ? 'cash' : 'manual';
            $shift = null;
            if ($method === 'cash') {
                $shift = $this->shifts->current($by);
                if (! $shift) {
                    throw new ApiException('Open your till shift to pay a cash refund out of the drawer.', 'NO_SHIFT');
                }
            }
            $r = Refund::create([
                'payment_id' => $p->id, 'order_id' => $order->id, 'shift_id' => $shift?->id, 'staff_id' => $by->id,
                'amount_cents' => $amountCents, 'method' => $method, 'reason' => $reason,
            ]);

            if ($p->provider === 'loyalty' && $order->customer_id && ($c = Customer::find($order->customer_id))) {
                $this->loyalty->giveBack($c, (int) round($amountCents / $this->loyalty->pointValueCents()), $order, 'Refund on '.$order->number);
            }

            $paid = max(1, (int) Payment::where('order_id', $order->id)->where('status', 'succeeded')->sum('amount_cents'));
            $refunded = (int) Refund::where('order_id', $order->id)->sum('amount_cents');
            $ratio = min(1.0, $refunded / $paid);
            $this->commission->reverse($order, $ratio);
            $this->loyalty->reverseEarned($order->load('customer'), $ratio);
            if ($refunded >= $paid) {
                $this->inventory->returnRetail($order);
            }
            try {
                app(\App\Services\Etims\EtimsService::class)->creditNote($order, $r);
            } catch (\Throwable $e) {
                report($e);
            }
            AuditLogger::log('refund', $r, ['order' => $order->number, 'amount_cents' => $amountCents, 'method' => $method, 'reason' => $reason], $by->id);

            return $r;
        });
    }

    /** Refund every payment on a paid order in full. */
    public function refundOrder(Order $order, string $reason, Staff $by): int
    {
        $total = 0;
        foreach ($order->payments()->where('status', 'succeeded')->get() as $p) {
            $left = (int) $p->amount_cents - $p->refunds()->sum('amount_cents');
            if ($left > 0) {
                $this->refund($p, $left, $reason, $by);
                $total += $left;
            }
        }

        return $total;
    }
}
