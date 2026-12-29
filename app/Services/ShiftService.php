<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CashMovement;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Staff;
use App\Models\TillShift;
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
        if (setting('till_auto_open', true)) {
            return $this->open($s, 0);
        }
        if (setting('require_till_shift', true)) {
            throw new ApiException('Open your till shift first.', 'NO_SHIFT');
        }

        return null;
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
            $variance = $countedCents - $sum['expected_cash_cents'];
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
