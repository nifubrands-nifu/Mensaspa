<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\TillShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Owner-only maintenance tool for removing demo/test transactional records. */
class DataCleanupController extends Controller
{
    private function requireOwner(): void
    {
        if (auth()->user()?->role !== 'owner') {
            throw new AccessDeniedHttpException('Only the Owner can delete administrative test data.');
        }
    }

    public function index()
    {
        $this->requireOwner();
        $from = request('date_from'); $to = request('date_to'); $shiftId = request('shift_id');
        $ordersQuery = Order::with('cashier')->when($from, fn($q) => $q->whereDate('opened_at', '>=', $from))->when($to, fn($q) => $q->whereDate('opened_at', '<=', $to))->when($shiftId, fn($q) => $q->where('shift_id', $shiftId));
        $shiftsQuery = TillShift::with('staff')->when($from, fn($q) => $q->whereDate('opened_at', '>=', $from))->when($to, fn($q) => $q->whereDate('opened_at', '<=', $to))->when($shiftId, fn($q) => $q->where('id', $shiftId));
        return view('admin.data-cleanup', ['orders' => $ordersQuery->latest('id')->paginate(25, ['*'], 'orders_page')->withQueryString(), 'shifts' => $shiftsQuery->latest('id')->paginate(25, ['*'], 'shifts_page')->withQueryString(), 'allShifts' => TillShift::latest('id')->limit(300)->get()]);
    }

    public function deleteOrder(Request $request, Order $order)
    {
        $this->requireOwner();
        $request->validate(['confirm_text' => ['required', 'in:DELETE']]);
        DB::transaction(function () use ($order) {
            $order->refresh();
            $snapshot = ['number' => $order->number, 'status' => $order->status, 'total_cents' => (int) $order->total_cents,
                'paid_cents' => (int) $order->paid_cents, 'opened_at' => $order->opened_at, 'cashier_id' => $order->staff_id,
                'items' => $order->items()->count(), 'payments' => $order->payments()->count(), 'refunds' => $order->refunds()->count()];
            // Preserve the deletion record before removing source data; transaction rolls back both on failure.
            AuditLog::create(['staff_id' => auth()->id(), 'event' => 'admin.data_cleanup.order_deleted', 'entity_type' => 'Order',
                'entity_id' => $order->id, 'meta' => ['deleted_order' => $snapshot, 'reason' => 'Owner administrative cleanup'], 'ip' => request()->ip()]);
            DB::table('commissions')->where('order_id', $order->id)->delete();
            DB::table('refunds')->where('order_id', $order->id)->delete();
            DB::table('payment_events')->whereIn('payment_id', $order->payments()->pluck('id'))->delete();
            DB::table('payments')->where('order_id', $order->id)->delete();
            DB::table('etims_invoices')->where('order_id', $order->id)->delete();
            DB::table('feedback')->where('order_id', $order->id)->delete();
            DB::table('treatment_sessions')->where('order_id', $order->id)->delete();
            DB::table('order_items')->where('order_id', $order->id)->delete();
            $order->delete();
        });
        return back()->with('success', 'Sale and its linked transactional records were deleted. The owner audit record remains.');
    }

    public function deleteShift(Request $request, TillShift $shift)
    {
        $this->requireOwner();
        $request->validate(['confirm_text' => ['required', 'in:DELETE']]);
        if ($shift->status === 'open') {
            return back()->withErrors(['shift' => 'An open shift cannot be deleted. Close it first.']);
        }
        DB::transaction(function () use ($shift) {
            $shift->refresh();
            $snapshot = ['id' => $shift->id, 'staff_id' => $shift->staff_id, 'status' => $shift->status,
                'opened_at' => $shift->opened_at, 'closed_at' => $shift->closed_at,
                'movement_count' => $shift->movements()->count(), 'payment_count' => $shift->payments()->count()];
            AuditLog::create(['staff_id' => auth()->id(), 'event' => 'admin.data_cleanup.shift_deleted', 'entity_type' => 'TillShift',
                'entity_id' => $shift->id, 'meta' => ['deleted_shift' => $snapshot, 'reason' => 'Owner administrative cleanup'], 'ip' => request()->ip()]);
            // Keep sales/payment history intact but detach it from the removed shift record.
            DB::table('orders')->where('shift_id', $shift->id)->update(['shift_id' => null]);
            DB::table('payments')->where('shift_id', $shift->id)->update(['shift_id' => null]);
            DB::table('refunds')->where('shift_id', $shift->id)->update(['shift_id' => null]);
            DB::table('cash_movements')->where('shift_id', $shift->id)->delete();
            $shift->delete();
        });
        return back()->with('success', 'Shift and its cash activities were deleted. Linked sales remain and the owner audit record is retained.');
    }
}
