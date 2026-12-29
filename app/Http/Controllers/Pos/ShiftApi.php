<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use App\Services\ShiftService;
use App\Support\Money;
use Illuminate\Http\Request;

class ShiftApi extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function current(Request $r)
    {
        $s = $this->shifts->current($r->user());

        return $this->ok(['shift' => $s ? ['id' => $s->id, 'opened_at' => $s->opened_at->toIso8601String(), 'staff_id' => $s->staff_id] : null, 'summary' => $s ? $this->shifts->summary($s) : null]);
    }

    public function open(Request $r)
    {
        $s = $this->shifts->open($r->user(), Money::toCents($r->input('float', 0)));

        return $this->ok(['shift' => ['id' => $s->id]]);
    }

    public function close(Request $r)
    {
        $d = $r->validate(['counted' => 'required|numeric|min:0', 'note' => 'nullable|string|max:500']);
        $s = $this->shifts->current($r->user());
        abort_unless($s, 404, 'You have no open shift.');
        $s = $this->shifts->close($s, Money::toCents($d['counted']), $d['note'] ?? null, $r->user());

        return $this->ok(['shift' => ['id' => $s->id, 'expected_cents' => (int) $s->expected_cash_cents, 'counted_cents' => (int) $s->counted_cash_cents, 'variance_cents' => (int) $s->variance_cents]]);
    }

    public function movement(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:deposit,withdrawal,no_sale', 'amount' => 'nullable|numeric|min:0', 'reason' => 'nullable|string|max:200']);
        if ($d['type'] === 'no_sale') {
            app(\App\Services\ApprovalService::class)->check($r->user(), 'pos.no_sale', true, 'Opening the drawer without a sale');
        }
        $s = $this->shifts->forPayment($r->user());
        abort_unless($s, 422, 'Open your till shift first.');
        $this->shifts->movement($s, $d['type'], Money::toCents($d['amount'] ?? 0), $d['reason'] ?? null, $r->user());

        return $this->ok(['summary' => $this->shifts->summary($s)]);
    }

    public function clockOut(Request $r, AttendanceService $att)
    {
        $open = \App\Models\Order::where('staff_id', $r->user()->id)->whereIn('status', ['open', 'held'])->count();
        if ($open && $r->input('open_orders', 'warn') === 'block') {
            abort(422, 'Close or hand over your open tickets first.');
        }
        $s = $att->clockOut($r->user());

        return $this->ok(['worked' => round($s->minutes() / 60, 1), 'open_tickets' => $open]);
    }
}
