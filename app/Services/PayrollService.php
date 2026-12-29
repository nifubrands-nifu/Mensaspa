<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Commission;
use App\Models\Payout;
use App\Models\Staff;
use App\Models\StaffAdjustment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pay staff: salary, hourly wages, commission, tips and service-charge shares, bonuses, minus statutory deductions and advances.
 * A payout is prepared as a draft with a frozen breakdown, approved (by someone else when maker-checker is on), then settled
 * by M-Pesa B2C, bank, cash or manually. Unpaid commission from earlier periods rolls into the next payout.
 */
class PayrollService
{
    public function __construct(private AttendanceService $attendance, private ShiftService $shifts, private StatutoryService $statutory) {}

    public function preview(Staff $s, Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $hours = round($this->attendance->minutesBetween($s->id, $from, $to) / 60, 2);

        $base = 0;
        if (in_array($s->pay_type, ['salary', 'salary_commission'], true)) {
            $fullMonth = $from->day === 1 && $from->copy()->endOfMonth()->isSameDay($to);
            $days = (int) $from->diffInDays($to->copy()->startOfDay()) + 1;
            $base = $fullMonth ? (int) $s->base_salary_cents : (int) round($s->base_salary_cents * $days / max(1, $from->daysInMonth));
        }
        $hourly = $s->pay_type === 'hourly' ? (int) round($hours * $s->hourly_rate_cents) : 0;

        $comm = Commission::where('staff_id', $s->id)->where('status', 'pending')->whereNull('payout_id')->where('earned_at', '<=', $to)->get();
        $byKind = $comm->groupBy('kind')->map(fn ($g) => (int) $g->sum('amount_cents'));
        $adj = StaffAdjustment::where('staff_id', $s->id)->whereNull('payout_id')->where('date', '<=', $to->toDateString())->get();
        $bonus = (int) $adj->where('type', 'bonus')->sum('amount_cents');
        $deduction = (int) $adj->whereIn('type', ['deduction', 'advance'])->sum('amount_cents');

        $d = [
            'hours_worked' => $hours, 'base_cents' => $base, 'hourly_cents' => $hourly,
            'commission_cents' => (int) (($byKind['service'] ?? 0) + ($byKind['product'] ?? 0)), 'tips_cents' => (int) ($byKind['tip'] ?? 0), 'service_charge_cents' => (int) ($byKind['service_charge'] ?? 0),
            'bonus_cents' => $bonus, 'deduction_cents' => $deduction, 'commission_ids' => $comm->pluck('id')->all(), 'adjustment_ids' => $adj->pluck('id')->all(),
        ];
        $gross = $d['base_cents'] + $d['hourly_cents'] + $d['commission_cents'] + $d['tips_cents'] + $d['service_charge_cents'] + $d['bonus_cents'];
        $st = $this->statutory->forStaff($s, $gross);
        $d += [
            'gross_cents' => $gross, 'taxable_cents' => $st['taxable_cents'], 'paye_cents' => $st['paye_cents'], 'nssf_cents' => $st['nssf_cents'], 'shif_cents' => $st['shif_cents'], 'ahl_cents' => $st['ahl_cents'],
            'relief_cents' => $st['relief_cents'], 'employer_nssf_cents' => $st['employer_nssf_cents'], 'employer_ahl_cents' => $st['employer_ahl_cents'], 'nita_cents' => $st['nita_cents'], 'statutory_applied' => $st['applied'] ?? true,
        ];
        $d['net_cents'] = $gross - $st['employee_total'] - $deduction;

        return $d;
    }

    public function create(Staff $s, Carbon $from, Carbon $to, Staff $by, ?string $notes = null): Payout
    {
        return DB::transaction(function () use ($s, $from, $to, $by, $notes) {
            $overlap = Payout::where('staff_id', $s->id)->where('status', '!=', 'void')
                ->where('period_start', '<=', $to->toDateString())->where('period_end', '>=', $from->toDateString())
                ->where(fn ($q) => $q->where('base_cents', '>', 0)->orWhere('hourly_cents', '>', 0))->exists();
            if ($overlap) {
                throw new ApiException($s->name.' already has a payout with pay for part of those dates.', 'PAYOUT_OVERLAP');
            }
            $p = $this->preview($s, $from, $to);
            if ($p['net_cents'] < 0) {
                throw new ApiException('Deductions are more than the earnings for this period. Reduce the deduction or wait for the next period.', 'NEGATIVE_NET');
            }
            if ($p['gross_cents'] === 0 && ! $p['commission_ids'] && ! $p['adjustment_ids']) {
                throw new ApiException($s->name.' has nothing to be paid for this period.', 'NOTHING_TO_PAY');
            }
            $payout = Payout::create([
                'ref' => 'PO'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)), 'staff_id' => $s->id, 'period_start' => $from->toDateString(), 'period_end' => $to->toDateString(),
                'hours_worked' => $p['hours_worked'], 'base_cents' => $p['base_cents'], 'hourly_cents' => $p['hourly_cents'], 'commission_cents' => $p['commission_cents'], 'tips_cents' => $p['tips_cents'],
                'service_charge_cents' => $p['service_charge_cents'], 'bonus_cents' => $p['bonus_cents'], 'deduction_cents' => $p['deduction_cents'], 'net_cents' => $p['net_cents'],
                'gross_cents' => $p['gross_cents'], 'taxable_cents' => $p['taxable_cents'], 'paye_cents' => $p['paye_cents'], 'nssf_cents' => $p['nssf_cents'], 'shif_cents' => $p['shif_cents'], 'ahl_cents' => $p['ahl_cents'],
                'relief_cents' => $p['relief_cents'], 'employer_nssf_cents' => $p['employer_nssf_cents'], 'employer_ahl_cents' => $p['employer_ahl_cents'], 'nita_cents' => $p['nita_cents'], 'statutory_applied' => $p['statutory_applied'],
                'status' => 'draft', 'notes' => $notes, 'created_by' => $by->id,
            ]);
            Commission::whereIn('id', $p['commission_ids'])->update(['payout_id' => $payout->id]);
            StaffAdjustment::whereIn('id', $p['adjustment_ids'])->update(['payout_id' => $payout->id]);
            AuditLogger::log('payout_created', $payout, ['net' => $payout->net_cents], $by->id);

            return $payout;
        });
    }

    /** Checker step: somebody other than the preparer confirms the figures. */
    public function approve(Payout $payout, Staff $by): Payout
    {
        if ($payout->status !== 'draft') {
            throw new ApiException('This payout is '.$payout->status.'.', 'PAYOUT_STATE');
        }
        if (setting('payroll_maker_checker') && $payout->created_by === $by->id && $by->role !== 'owner') {
            throw new ApiException('Someone else must approve a payout you prepared.', 'MAKER_CHECKER', 403);
        }
        $payout->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
        AuditLogger::log('payout_approved', $payout, ['net' => $payout->net_cents], $by->id);

        return $payout;
    }

    public function markPaid(Payout $payout, string $method, ?string $reference, Staff $by, bool $fromTill = false): Payout
    {
        $paid = DB::transaction(function () use ($payout, $method, $reference, $by, $fromTill) {
            $p = Payout::whereKey($payout->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'approved') {
                throw new ApiException($p->status === 'draft' ? 'Approve the payout first.' : 'This payout is already '.$p->status.'.', 'PAYOUT_STATE');
            }
            if ($fromTill && $method === 'cash' && $p->net_cents > 0) {
                $shift = $this->shifts->current($by);
                if (! $shift) {
                    throw new ApiException('Open your till shift to pay cash out of the drawer.', 'NO_SHIFT');
                }
                $this->shifts->movement($shift, 'payout', (int) $p->net_cents, 'Payout '.$p->ref.' · '.$p->staff?->name, $by);
            }
            $p->update(['status' => 'paid', 'method' => $method, 'reference' => $reference, 'paid_at' => now(), 'paid_by' => $by->id]);
            Commission::where('payout_id', $p->id)->update(['status' => 'paid']);
            AuditLogger::log('payout_paid', $p, ['method' => $method, 'net' => $p->net_cents], $by->id);

            return $p;
        });
        try {
            $s = $paid->staff;
            app(\App\Services\Comms\CommsService::class)->toPhone('payout_paid', 'staff', $s?->phone, [
                'staff_name' => $s?->name, 'amount' => money((int) $paid->net_cents), 'period' => $paid->period_start->format('d M').' - '.$paid->period_end->format('d M'), 'method' => strtoupper($method), 'reference' => $reference ?: $paid->ref,
            ], $s);
        } catch (\Throwable $e) {
            report($e);
        }

        return $paid;
    }

    public function void(Payout $payout, Staff $by): void
    {
        if (! in_array($payout->status, ['draft', 'approved'], true) || $payout->payments()->whereIn('status', ['pending', 'timeout', 'succeeded'])->exists()) {
            throw new ApiException('Only a payout with no payment on its way can be cancelled.', 'PAYOUT_STATE');
        }
        DB::transaction(function () use ($payout, $by) {
            Commission::where('payout_id', $payout->id)->update(['payout_id' => null]);
            StaffAdjustment::where('payout_id', $payout->id)->update(['payout_id' => null]);
            $payout->update(['status' => 'void']);
            AuditLogger::log('payout_voided', $payout, [], $by->id);
        });
    }
}
