<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Order;
use App\Services\AttendanceService;
use App\Services\OrderPresenter;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function home(ShiftService $shifts, AttendanceService $att)
    {
        $u = auth()->user();

        return view('pos.home', [
            'shift' => $shifts->current($u),
            'clock' => $att->active($u),
            'openCount' => Order::whereIn('status', ['open', 'held'])->count(),
            'today' => \App\Models\Appointment::whereDate('starts_at', today())->whereIn('status', ['booked', 'confirmed', 'checked_in', 'in_service'])->count(),
        ]);
    }

    public function sale(Request $request)
    {
        return view('pos.sale', ['orderId' => $request->integer('order') ?: null]);
    }

    public function live()
    {
        return view('pos.live', ['readonly' => false]);
    }

    public function tickets()
    {
        return view('pos.tickets');
    }

    public function shift(ShiftService $shifts)
    {
        $s = $shifts->current(auth()->user());

        return view('pos.shift', ['shift' => $s, 'summary' => $s ? $shifts->summary($s) : null, 'movements' => $s ? $s->movements()->latest('id')->get() : collect()]);
    }

    public function appointments()
    {
        return view('pos.appointments');
    }

    public function clients()
    {
        return view('pos.clients');
    }

    /** My page: own hours, treatments and earnings. */
    public function me(AttendanceService $att)
    {
        $u = auth()->user();
        $from = now()->startOfMonth();
        $c = Commission::where('staff_id', $u->id)->where('earned_at', '>=', $from)->get();
        $today = Commission::where('staff_id', $u->id)->where('earned_at', '>=', today())->sum('amount_cents');

        return view('pos.me', [
            'hoursToday' => round($att->minutesBetween($u->id, today(), now()) / 60, 1),
            'hoursMonth' => round($att->minutesBetween($u->id, $from, now()) / 60, 1),
            'earnings' => ['service' => (int) $c->where('kind', 'service')->sum('amount_cents'), 'product' => (int) $c->where('kind', 'product')->sum('amount_cents'),
                'tips' => (int) $c->where('kind', 'tip')->sum('amount_cents'), 'service_charge' => (int) $c->where('kind', 'service_charge')->sum('amount_cents'), 'today' => (int) $today],
            'unpaid' => (int) Commission::where('staff_id', $u->id)->where('status', 'pending')->sum('amount_cents'),
            'upcoming' => \App\Models\AppointmentItem::with('appointment')->where('staff_id', $u->id)->where('starts_at', '>=', now())->whereHas('appointment', fn ($q) => $q->active())->orderBy('starts_at')->limit(8)->get(),
            'recent' => Commission::with('order')->where('staff_id', $u->id)->latest('id')->limit(15)->get(),
            'myUsage' => $this->myUsage($u),
            'payouts' => \App\Models\Payout::where('staff_id', $u->id)->where('status', 'paid')->latest('paid_at')->limit(6)->get(),
        ]);
    }

    /** A therapist's own product use for the last 30 days against the usual amounts. */
    private function myUsage($u): array
    {
        return \App\Models\OrderItemUsage::with('product')->where('staff_id', $u->id)->where('created_at', '>=', now()->subDays(30))->get()->groupBy('product_id')->map(function ($g) {
            $n = max(1, $g->pluck('order_item_id')->unique()->count());

            return ['product' => $g->first()->product?->name, 'unit' => $g->first()->product?->unit, 'treatments' => $n, 'avg' => round($g->sum('actual_qty') / $n, 2), 'std' => round($g->sum('standard_qty') / $n, 2)];
        })->sortByDesc('treatments')->values()->all();
    }

    public function receipt(Order $order)
    {
        $order->load('items.staff', 'customer', 'payments', 'cashier', 'etimsInvoices');
        $etims = $order->etimsInvoices->where('type', 'S')->first();
        $qr = null;
        if ($etims && $etims->qr_url) {
            try {
                $qr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(150, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($etims->qr_url);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $fbUrl = null;
        $fbQr = null;
        if ($order->status === 'paid' && setting('feedback_enabled', true)) {
            $fbUrl = $order->feedbackUrl();
            try {
                $fbQr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(110, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($fbUrl);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('receipt.show', ['o' => $order, 'p' => OrderPresenter::make($order), 'etims' => $etims, 'qr' => $qr, 'fbUrl' => $fbUrl, 'fbQr' => $fbQr]);
    }
}
