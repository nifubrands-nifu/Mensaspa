<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Staff;
use App\Models\TillShift;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $q = Order::with('customer', 'cashier')->latest('id');
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('from')) {
            $q->whereDate('opened_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('opened_at', '<=', $request->input('to'));
        }
        if ($t = trim((string) $request->input('q', ''))) {
            $q->where(fn ($w) => $w->where('number', 'like', "%$t%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")));
        }

        return view('admin.sales.index', ['orders' => $q->paginate(30)->withQueryString()]);
    }

    public function show(Order $order)
    {
        $order->load('items.staff', 'customer', 'payments.refunds', 'payments.staff', 'cashier', 'commissions.staff', 'appointment', 'refunds');

        return view('admin.sales.show', ['o' => $order]);
    }

    public function shifts()
    {
        return view('admin.sales.shifts', ['shifts' => TillShift::with('staff')->latest('id')->paginate(30)]);
    }

    public function shift(TillShift $shift, ShiftService $svc)
    {
        $shift->load('staff', 'movements.staff', 'closer');

        return view('admin.sales.shift', ['s' => $shift, 'sum' => $shift->summary ?: $svc->summary($shift)]);
    }

    public function audit(Request $request)
    {
        $q = AuditLog::with('staff')->latest('id');
        if ($e = $request->input('event')) {
            $q->where('event', 'like', '%'.$e.'%');
        }
        if ($request->filled('staff')) {
            $q->where('staff_id', $request->integer('staff'));
        }

        return view('admin.sales.audit', ['rows' => $q->paginate(60)->withQueryString(), 'staff' => Staff::orderBy('name')->get()]);
    }
}
