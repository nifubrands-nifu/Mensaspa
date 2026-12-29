<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CashMovement;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Staff;
use App\Models\TillShift;
use App\Models\Order;
use App\Models\StaffAdjustment;
use Illuminate\Support\Facades\DB;

/**
 * Till shifts, the way the POS does them: a cashier has one open shift; every payment, refund and cash movement is stamped with it;
 * expected cash = opening float + cash sales + deposits - withdrawals - cash refunds - cash expenses. Closing stores expected, counted and variance.
 */
class ShiftService
{
    public function current(Staff $s): ?TillShift
    {
        return TillShift::where('staff_id', $s->id)->where('status', 'open')->latest('id')->first();
    }

    public function open(Staff $s, int $floatCents = 0): TillShift
    {
        if ($existing = $this->current($s)) {
            return $existing;
        }
        $shift = TillShift::create(['staff_id' => $s->id, 'opened_at' => now(), 'opening_float_cents' => max(0, $floatCents), 'status' => 'open']);
        AuditLogger::log('shift_opened', $shift, ['float_cents' => $shift->opening_float_cents], $s->id);

        return $shift;
    }

    /** The shift a payment goes on. Opens one by itself with the first payment when the business allows it. */
    public function forPayment(Staff $s): ?TillShift
    {
        $cur = $this->current($s);
        if ($cur) {
            return $cur;
        }
        throw new ApiException('Open your till shift first. Sales and payments are disabled until a till shift is open.', 'NO_SHIFT');
    }

    public function movement(TillShift $shift, string $type, int $amountCents, ?string $reason, Staff $by): CashMovement
    {
        if (! $shift->isOpen()) {
            throw new ApiException('That shift is closed.', 'SHIFT_CLOSED');
        }
        if (in_array($type, ['withdrawal', 'expense', 'payout'], true)) {
            if ($amountCents <= 0) {
                throw new ApiException('Enter an amount above zero.', 'AMOUNT');
            }
            if (! $reason) {
                throw new ApiException('A reason is needed.', 'REASON');
            }
            if ($amountCents > $this->summary($shift)['expected_cash_cents']) {
                throw new ApiException('There is not that much cash in the till.', 'NOT_ENOUGH_CASH');
            }
        }
        if ($type === 'deposit' && $amountCents <= 0) {
            throw new ApiException('Enter an amount above zero.', 'AMOUNT');
        }
        if ($type === 'no_sale' && ! $reason) {
            throw new ApiException('A reason is needed.', 'REASON');
        }
        $m = CashMovement::create(['shift_id' => $shift->id, 'type' => $type, 'amount_cents' => $amountCents, 'reason' => $reason, 'staff_id' => $by->id]);
        AuditLogger::log('cash_'.$type, $m, ['amount_cents' => $amountCents, 'reason' => $reason], $by->id);

        return $m;
    }

    public function summary(TillShift $shift): array
    {
        $pay = Payment::where('shift_id', $shift->id)->where('status', 'succeeded')->get();
        $byProvider = $pay->groupBy('provider')->map(fn ($g) => ['count' => $g->count(), 'cents' => (int) $g->sum('amount_cents')])->all();
        $cashSales = (int) ($byProvider['cash']['cents'] ?? 0);
        $refunds = Refund::where('shift_id', $shift->id)->get();
        $cashRefunds = (int) $refunds->where('method', 'cash')->sum('amount_cents');
        $otherRefunds = (int) $refunds->where('method', '!=', 'cash')->sum('amount_cents');
        $mv = CashMovement::where('shift_id', $shift->id)->get();
        $deposits = (int) $mv->where('type', 'deposit')->sum('amount_cents');
        $out = (int) $mv->whereIn('type', ['withdrawal', 'expense', 'payout'])->sum('amount_cents');
        $expected = (int) $shift->opening_float_cents + $cashSales + $deposits - $out - $cashRefunds;

        return [
            'opening_float_cents' => (int) $shift->opening_float_cents,
            'sales_by_provider' => $byProvider,
            'sales_total_cents' => (int) $pay->sum('amount_cents'),
            'cash_sales_cents' => $cashSales,
            'deposits_cents' => $deposits,
            'withdrawals_cents' => $out,
            'cash_refunds_cents' => $cashRefunds,
            'other_refunds_cents' => $otherRefunds,
            'no_sales' => (int) $mv->where('type', 'no_sale')->count(),
            'expected_cash_cents' => $expected,
            'pending_payments' => Payment::where('shift_id', $shift->id)->where('status', 'pending')->count(),
            'pending_tickets' => Order::where('shift_id', $shift->id)->whereIn('status', ['open', 'held'])->whereRaw('(total_cents + tip_cents) > paid_cents')->count(),
            'pending_ticket_balance_cents' => (int) Order::where('shift_id', $shift->id)->whereIn('status', ['open', 'held'])->get()->sum(fn ($o) => max(0, (int) $o->payableCents() - (int) $o->paid_cents)),
        ];
    }

    public function close(TillShift $shift, int $countedCents, ?string $note, Staff $by): TillShift
    {
        return DB::transaction(function () use ($shift, $countedCents, $note, $by) {
            $shift = TillShift::whereKey($shift->id)->lockForUpdate()->first();
            if (! $shift->isOpen()) {
                throw new ApiException('That shift is already closed.', 'SHIFT_CLOSED');
            }
            $sum = $this->summary($shift);
            if ($sum['pending_payments'] > 0) {
                throw new ApiException('A payment is still waiting for the guest. Settle or cancel it first.', 'PENDING_PAYMENT');
            }
            // Resolve every unpaid ticket on this shift before closing. The sale is
            // charged to its assigned therapist/staff member; otherwise to the cashier.
            $pendingOrders = Order::with('items')->where('shift_id', $shift->id)
                ->whereIn('status', ['open', 'held'])->lockForUpdate()->get();
            foreach ($pendingOrders as $order) {
                $due = max(0, (int) $order->payableCents() - (int) $order->paid_cents);
                if ($due <= 0) continue;
                $lineStaff = $order->items->pluck('staff_id')->filter()->unique();
                $assigned = $order->assignee_id ?: ($lineStaff->count() === 1 ? $lineStaff->first() : null);
                $responsible = $assigned ?: $order->staff_id;
                StaffAdjustment::firstOrCreate(['source_key' => 'shift-order-'.$shift->id.'-'.$order->id], [
                    'staff_id' => $responsible, 'shift_id' => $shift->id, 'order_id' => $order->id,
                    'type' => 'deduction', 'amount_cents' => $due,
                    'reason' => 'Unpaid sale '.$order->number.' allocated at till shift close',
                    'date' => now()->toDateString(), 'created_by' => $by->id,
                    'metadata' => ['order_number' => $order->number, 'cashier_id' => $order->staff_id, 'assigned_staff_id' => $assigned, 'allocation' => $assigned ? 'assigned_staff' : 'cashier'],
                ]);
                $order->forceFill(['status' => 'charged', 'staff_charged_at' => now(), 'charged_staff_id' => $responsible, 'closed_at' => now()])->save();
                AuditLogger::log('unpaid_sale_charged_to_staff', $order, ['shift_id' => $shift->id, 'staff_id' => $responsible, 'amount_cents' => $due], $by->id);
            }
            $variance = $countedCents - $sum['expected_cash_cents'];
            if ($variance < 0) {
                StaffAdjustment::firstOrCreate(['source_key' => 'shift-shortage-'.$shift->id], [
                    'staff_id' => $shift->staff_id, 'shift_id' => $shift->id, 'type' => 'deduction',
                    'amount_cents' => abs($variance), 'reason' => 'Cash reconciliation shortage for till shift #'.$shift->id,
                    'date' => now()->toDateString(), 'created_by' => $by->id,
                    'metadata' => ['expected_cash_cents' => $sum['expected_cash_cents'], 'counted_cash_cents' => $countedCents, 'variance_cents' => $variance],
                ]);
                AuditLogger::log('shift_cash_shortage_charged', $shift, ['staff_id' => $shift->staff_id, 'shortage_cents' => abs($variance)], $by->id);
            }
            if ($variance !== 0 && ! $note) {
                throw new ApiException('The count is off by '.money($variance).'. Add a note to explain.', 'VARIANCE_NOTE');
            }
            $shift->update([
                'closed_at' => now(), 'status' => 'closed', 'expected_cash_cents' => $sum['expected_cash_cents'],
                'counted_cash_cents' => $countedCents, 'variance_cents' => $variance, 'note' => $note, 'summary' => $sum, 'closed_by' => $by->id,
            ]);
            AuditLogger::log('shift_closed', $shift, ['expected' => $sum['expected_cash_cents'], 'counted' => $countedCents, 'variance' => $variance], $by->id);

            return $shift;
        });
    }
}
