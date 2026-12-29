<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Payout;
use App\Models\TillShift;
use App\Services\InventoryService;
use App\Services\ReportService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(ReportService $reports, InventoryService $inv)
    {
        $u = auth()->user();
        $finance = $u->hasPerm('reports.finance');
        $days = collect(range(13, 0))->map(function ($i) {
            $d = today()->subDays($i);
            $sum = (int) Order::where('status', 'paid')->whereBetween('closed_at', [$d->copy()->startOfDay(), $d->copy()->endOfDay()])->sum('total_cents');

            return ['label' => $d->format('d M'), 'short' => $d->format('j'), 'cents' => $sum];
        });
        $topServices = \App\Models\OrderItem::where('type', 'service')->whereIn('order_id', Order::where('status', 'paid')->where('closed_at', '>=', now()->startOfMonth())->pluck('id'))
            ->get()->groupBy('name')->map(fn ($g, $n) => ['name' => $n, 'qty' => (int) $g->sum('qty'), 'cents' => (int) $g->sum('line_cents')])->sortByDesc('cents')->take(5)->values();

        return view('admin.dashboard', [
            'today' => $reports->kpis(today(), today()),
            'month' => $reports->kpis(now()->startOfMonth(), now()),
            'days' => $days, 'maxDay' => max(1, $days->max('cents')), 'topServices' => $topServices, 'finance' => $finance,
            'upcoming' => Appointment::with('items.staff')->where('starts_at', '>=', now())->whereDate('starts_at', today())->whereIn('status', ['pending', 'booked', 'confirmed'])->orderBy('starts_at')->limit(8)->get(),
            'low' => $inv->lowStock()->take(6),
            'openShifts' => TillShift::with('staff')->where('status', 'open')->get(),
            'pendingExpenses' => Expense::where('status', 'pending')->count(),
            'draftPayouts' => Payout::where('status', 'draft')->count(),
            'openTickets' => Order::whereIn('status', ['open', 'held'])->count(),
            'birthdays' => Customer::whereNotNull('birthday')->whereMonth('birthday', today()->month)->whereDay('birthday', today()->day)->limit(6)->get(),
            'pendingBookings' => Appointment::where('status', 'pending')->count(),
        ]);
    }
}
