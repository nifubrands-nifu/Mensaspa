<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Payout;
use App\Models\PayoutPayment;
use App\Models\Staff;
use App\Models\StaffAdjustment;
use App\Services\PayrollService;
use App\Services\WageSettlementService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $payroll, private WageSettlementService $wages) {}

    /** Commission ledger: who earned what, by sale. */
    public function commissions(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now();
        $q = Commission::with(['staff', 'order', 'item'])->whereBetween('earned_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
        if ($request->filled('staff')) {
            $q->where('staff_id', $request->integer('staff'));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        $all = (clone $q)->get();
        $summary = $all->groupBy('staff_id')->map(fn ($g) => [
            'staff' => $g->first()->staff?->name, 'service' => (int) $g->where('kind', 'service')->sum('amount_cents'), 'product' => (int) $g->where('kind', 'product')->sum('amount_cents'),
            'tips' => (int) $g->where('kind', 'tip')->sum('amount_cents'), 'service_charge' => (int) $g->where('kind', 'service_charge')->sum('amount_cents'),
            'total' => (int) $g->sum('amount_cents'), 'unpaid' => (int) $g->where('status', 'pending')->sum('amount_cents'),
        ])->sortByDesc('total');

        return view('admin.commissions', ['rows' => $q->latest('earned_at')->latest('id')->paginate(40)->withQueryString(), 'summary' => $summary, 'from' => $from, 'to' => $to, 'staff' => Staff::orderBy('name')->get(), 'sel' => $request->integer('staff'), 'status' => $request->input('status')]);
    }

    public function index(Request $request)
    {
        $staff = Staff::where('active', true)->orderBy('name')->get();
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->subMonthNoOverflow()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now()->subMonthNoOverflow()->endOfMonth();
        $preview = $staff->map(fn ($s) => ['staff' => $s] + $this->payroll->preview($s, $from, $to));

        return view('admin.payouts.index', ['payouts' => Payout::with(['staff', 'payments'])->latest('id')->paginate(30), 'preview' => $preview, 'from' => $from, 'to' => $to, 'b2c' => $this->wages->ready()]);
    }

    public function create(Request $request)
    {
        $d = $request->validate(['staff_id' => 'required|array|min:1', 'staff_id.*' => 'exists:staff,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from', 'notes' => 'nullable|string|max:300']);
        $made = 0;
        $errors = [];
        foreach ($d['staff_id'] as $sid) {
            try {
                $this->payroll->create(Staff::findOrFail($sid), Carbon::parse($d['from']), Carbon::parse($d['to']), $request->user(), $d['notes'] ?? null);
                $made++;
            } catch (ApiException $e) {
                $errors[] = Staff::find($sid)?->name.': '.$e->getMessage();
            }
        }

        return redirect()->route('admin.payouts')->with('status', $made.' payout(s) prepared. Check each, then approve and pay.')->withErrors($errors ? ['payroll' => implode(' ', $errors)] : []);
    }

    public function show(Payout $payout)
    {
        $payout->load('staff', 'commissions.order', 'adjustments', 'payments');

        return view('admin.payouts.show', ['p' => $payout, 'b2c' => $this->wages->ready()]);
    }

    public function approve(Request $request, Payout $payout)
    {
        try {
            $this->payroll->approve($payout, $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Approved. It can be paid now.');
    }

    /** Tick several payouts, then approve them or send them all by M-Pesa. */
    public function bulk(Request $request)
    {
        $d = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'action' => 'required|in:approve,mpesa']);
        $ok = 0;
        $err = [];
        foreach (Payout::with('staff')->whereIn('id', $d['ids'])->get() as $p) {
            try {
                if ($d['action'] === 'approve') {
                    $this->payroll->approve($p, $request->user());
                } else {
                    abort_unless($request->user()->hasPerm('wages.settle'), 403);
                    $r = $this->wages->settle($p, $request->user());
                    if ($r->status === 'failed') {
                        throw new ApiException($r->result_desc ?: 'M-Pesa did not accept it.');
                    }
                }
                $ok++;
            } catch (ApiException $e) {
                $err[] = $p->staff?->name.': '.$e->getMessage();
            }
        }

        return back()->with($ok ? 'status' : 'error', $ok.' done.'.($d['action'] === 'mpesa' && $ok ? ' The payouts show as paid when M-Pesa confirms each one.' : ''))->withErrors($err ? ['pay' => implode(' | ', $err)] : []);
    }

    public function settle(Request $request, Payout $payout)
    {
        try {
            $r = $this->wages->settle($payout, $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with($r->status === 'failed' ? 'error' : 'status', $r->status === 'failed' ? 'M-Pesa did not accept it: '.$r->result_desc : 'Sent to M-Pesa. This page shows Paid when Safaricom confirms (usually within a minute).');
    }

    /** Cash, bank transfer or an M-Pesa payment made by hand. */
    public function pay(Request $request, Payout $payout)
    {
        $d = $request->validate(['method' => 'required|in:cash,mpesa,bank', 'reference' => 'nullable|string|max:60', 'from_till' => 'nullable|boolean']);
        try {
            $this->payroll->markPaid($payout, $d['method'], $d['reference'] ?? null, $request->user(), $request->boolean('from_till'));
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Payout marked as paid.');
    }

    public function confirmPaid(Request $request, PayoutPayment $pp)
    {
        $d = $request->validate(['receipt' => 'required|string|max:40']);
        try {
            $this->wages->confirmPaid($pp, $d['receipt'], $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Recorded as paid.');
    }

    public function confirmNotPaid(Request $request, PayoutPayment $pp)
    {
        try {
            $this->wages->confirmNotPaid($pp, $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Marked as not paid. You can send it again.');
    }

    public function void(Request $request, Payout $payout)
    {
        try {
            $this->payroll->void($payout, $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return redirect()->route('admin.payouts')->with('status', 'Payout cancelled. The commission is free to go into the next one.');
    }

    /** Approved bank payouts as a file your bank can import. */
    public function bankFile(Request $request)
    {
        $rows = Payout::with('staff')->where('status', 'approved')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Bank / M-Pesa account', 'Amount', 'Reference']);
            foreach ($rows as $p) {
                fputcsv($out, [$p->staff?->name, $p->staff?->payout_account, number_format($p->net_cents / 100, 2, '.', ''), $p->ref]);
            }
            fclose($out);
        }, 'wages_'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function adjustments()
    {
        return view('admin.adjustments', ['rows' => StaffAdjustment::with('staff')->latest('date')->latest('id')->paginate(40), 'staff' => Staff::where('active', true)->orderBy('name')->get()]);
    }

    public function addAdjustment(Request $request)
    {
        $d = $request->validate(['staff_id' => 'required|exists:staff,id', 'type' => 'required|in:bonus,deduction,advance', 'amount' => 'required|numeric|min:0.01', 'reason' => 'required|string|max:200', 'date' => 'required|date']);
        StaffAdjustment::create(['staff_id' => $d['staff_id'], 'type' => $d['type'], 'amount_cents' => Money::toCents($d['amount']), 'reason' => $d['reason'], 'date' => $d['date'], 'created_by' => $request->user()->id]);

        return back()->with('status', 'Saved. It is included in the next payout for this person.');
    }

    public function deleteAdjustment(int $id)
    {
        $a = StaffAdjustment::findOrFail($id);
        if ($a->payout_id) {
            return back()->withErrors(['adj' => 'This is already part of a payout. Cancel that payout first.']);
        }
        $a->delete();

        return back()->with('status', 'Removed.');
    }
}
