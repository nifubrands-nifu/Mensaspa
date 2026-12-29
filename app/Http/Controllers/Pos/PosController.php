<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Order;
use App\Models\PrinterDevice;
use App\Services\Printing\PrinterDriverRegistry;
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


    /** Dispatch a receipt to the configured default receipt printer. */
    public function printReceipt(Order $order, PrinterDriverRegistry $registry)
    {
        $printer = PrinterDevice::where('active', true)->where('is_default', true)->where('category', 'receipt')->first();
        if (! $printer) {
            return back()->with('error', 'No active default receipt printer is configured. Use the browser Print option instead.');
        }
        try {
            $order->load('items', 'payments');
            $lines = [setting('business_name', 'MensaSpa'), setting('business_address', ''), setting('business_phone', ''), '--------------------------------', ($order->status === 'paid' ? 'RECEIPT ' : 'BILL ').$order->number, ($order->closed_at ?? $order->opened_at)->format('d M Y H:i'), '--------------------------------'];
            foreach ($order->items as $item) {
                $lines[] = substr($item->qty.' x '.$item->name, 0, 42);
                $lines[] = '  '.money((int) $item->unit_price_cents * (float) $item->qty);
            }
            $lines[] = '--------------------------------';
            $lines[] = 'Subtotal: '.money($order->subtotal_cents);
            if ($order->discount_cents) $lines[] = 'Discount: -'.money($order->discount_cents);
            if ($order->service_charge_cents) $lines[] = 'Service: '.money($order->service_charge_cents);
            if ($order->tax_cents) $lines[] = setting('tax_label', 'Tax').': '.money($order->tax_cents);
            $lines[] = 'TOTAL: '.money($order->payableCents());
            $lines[] = '--------------------------------';
            foreach ($order->payments->where('status', 'succeeded') as $payment) $lines[] = ucfirst($payment->provider).': '.money($payment->amount_cents);
            $lines[] = setting('receipt_footer', 'Thank you for visiting.');
            $result = $registry->resolve($printer)->print($printer, implode("\n", array_filter($lines, fn ($line) => $line !== null && $line !== '')) . "\n\n\n");
            $printer->update(['status' => $result['status'], 'last_test_result' => 'dispatched', 'last_test_message' => 'Receipt '.$order->number.' dispatched; physical output is not confirmed.']);
            return back()->with('status', 'Receipt dispatched to '.$printer->name.'. Physical output is not confirmed by the printer protocol.');
        } catch (\Throwable $e) {
            $printer->update(['status' => 'error', 'last_test_result' => 'failed', 'last_test_message' => $e->getMessage()]);
            return back()->with('error', $e->getMessage());
        }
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

        $defaultReceiptPrinter = PrinterDevice::where('active', true)->where('is_default', true)->where('category', 'receipt')->first();
        return view('receipt.show', ['o' => $order, 'p' => OrderPresenter::make($order), 'etims' => $etims, 'qr' => $qr, 'fbUrl' => $fbUrl, 'fbQr' => $fbQr, 'defaultReceiptPrinter' => $defaultReceiptPrinter]);
    }
}
