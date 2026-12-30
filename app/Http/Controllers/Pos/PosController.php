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


    /** Dispatch the complete receipt, including logo and all QR codes, to the configured network ESC/POS printer. */
    public function printReceipt(Order $order, PrinterDriverRegistry $registry)
    {
        $printer = PrinterDevice::where('active', true)->where('is_default', true)->where('category', 'receipt')->first();
        if (! $printer) return request()->expectsJson() ? response()->json(['ok' => false, 'message' => 'No active default receipt printer is configured.'], 422) : back()->with('error', 'No active default receipt printer is configured.');

        try {
            $order->load('items.staff', 'customer', 'payments', 'cashier', 'etimsInvoices');
            if ($order->customer) {
                app(\App\Services\LoyaltyService::class)->ensureWallet($order->customer);
                $order->customer->refresh();
            }
            $payload = "\x1B@"."\x1Ba\x01";
            if (setting('receipt_show_logo', true)) $payload .= $this->receiptLogoRaster();
            $payload .= (string) setting('business_name', 'MensaSpa')."\n";
            foreach (['business_address', 'business_phone'] as $key) if (setting($key)) $payload .= setting($key)."\n";
            if (setting('tax_pin')) $payload .= 'PIN '.setting('tax_pin')."\n";
            $payload .= "--------------------------------\n\x1Ba\x00";
            $payload .= ($order->status === 'paid' ? 'RECEIPT ' : 'BILL (not paid) ').$order->number."\n";
            $payload .= ($order->closed_at ?? $order->opened_at)->format('d M Y H:i')."\n";
            $payload .= 'Client: '.($order->customer?->name ?? 'Walk-in')."\n";
            if ($order->cashier?->name) $payload .= 'Cashier: '.$order->cashier->name."\n";
            $payload .= "--------------------------------\n";
            foreach ($order->items as $item) {
                $payload .= $item->qty.'x '.$item->name.($item->variant_name ? ' ('.$item->variant_name.')' : '')."\n";
                $payload .= '  '.money((int) $item->unit_price_cents * (float) $item->qty)."\n";
                if ($item->staff?->name) $payload .= '  by '.$item->staff->name."\n";
                if ($item->discount_cents) $payload .= '  Discount: -'.money($item->discount_cents)."\n";
            }
            $payload .= "--------------------------------\n";
            $payload .= 'Subtotal: '.money($order->subtotal_cents)."\n";
            if ($order->discount_cents) $payload .= 'Discount: -'.money($order->discount_cents)."\n";
            if ($order->service_charge_cents) $payload .= 'Service: '.money($order->service_charge_cents)."\n";
            if ($order->tax_cents) $payload .= setting('tax_label', 'VAT').': '.money($order->tax_cents)."\n";
            if ($order->rounding_cents) $payload .= 'Rounding: '.money($order->rounding_cents)."\n";
            if ($order->tip_cents) $payload .= 'Tip: '.money($order->tip_cents)."\n";
            $payload .= "\x1B!\x08TOTAL: ".money($order->payableCents())."\x1B!\x00\n";
            $payload .= "--------------------------------\n";
            foreach ($order->payments->where('status', 'succeeded') as $payment) {
                $payload .= ucfirst($payment->provider).($payment->receipt ? ' '.$payment->receipt : '').': '.money($payment->amount_cents)."\n";
                if ($payment->change_cents) $payload .= 'Change: '.money($payment->change_cents)."\n";
            }
            if ($order->points_earned) $payload .= 'Points earned: '.$order->points_earned.($order->customer ? ' | Balance '.$order->customer->points_balance : '')."\n";

            $etims = $order->etimsInvoices->where('type', 'S')->where('status', 'sent')->first();
            if (setting('receipt_show_etims_qr', true) && $etims && $etims->qr_url) {
                $payload .= "\n\x1Ba\x01KRA eTIMS TAX RECEIPT\n";
                $payload .= 'Receipt no. '.$etims->rcpt_no."\nControl unit: ".$etims->sdc_id."\n";
                $payload .= $this->escPosQr((string) $etims->qr_url);
                $payload .= "\n";
            }
            if (setting('receipt_show_feedback_qr', true) && $order->status === 'paid' && setting('feedback_enabled', true)) {
                $payload .= "\n\x1Ba\x01Rate your visit\n";
                $payload .= $this->escPosQr($order->feedbackUrl());
                $payload .= "\n";
            }
            if ($order->customer?->wallet_token) {
                $walletUrl = url('/wallet/'.$order->customer->wallet_token);
                $payload .= "\n\x1Ba\x01YOUR CUSTOMER WALLET\n";
                $payload .= "Scan to view loyalty points, gift cards and bookings\n";
                $payload .= $this->escPosQr($walletUrl)."\n";
            }
            $payload .= "\n\x1Ba\x01".(string) setting('receipt_footer', 'Thank you. See you soon.')."\n\n\n\x1Ba\x00";
            if (! empty($printer->configuration['cut'])) $payload .= "\x1DVA0";

            if (in_array($printer->driver, ['windows_spooler','usb','serial'], true)) {
                if (empty($printer->configuration['bridge_token'])) throw new \RuntimeException('This local printer has no cloud bridge token. Edit it under Tools → Printer Setup and configure the workstation agent.');
                $jobUid = (string) \Illuminate\Support\Str::uuid();
                \Illuminate\Support\Facades\DB::table('printer_bridge_jobs')->insert(['printer_device_id'=>$printer->id,'job_uid'=>$jobUid,'payload_base64'=>base64_encode($payload),'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);
                $printer->update(['status'=>'queued','last_test_result'=>'queued','last_test_message'=>'Receipt '.$order->number.' queued for the workstation bridge (job '.$jobUid.').']);
                $message = 'Receipt '.$order->number.' queued for '.$printer->name.'. The workstation bridge must be online to print it.';
                return request()->expectsJson() ? response()->json(['ok'=>true,'queued'=>true,'job_uid'=>$jobUid,'message'=>$message,'printer'=>$printer->name],202) : back()->with('status',$message);
            }
            $result = $registry->resolve($printer)->print($printer, $payload);
            $printer->update(['status' => $result['status'], 'last_test_result' => 'dispatched', 'last_test_message' => 'Complete receipt '.$order->number.' dispatched with supported QR codes.']);
            return request()->expectsJson() ? response()->json(['ok' => true, 'message' => 'Receipt dispatched to '.$printer->name.'.', 'printer' => $printer->name]) : back()->with('status', 'Receipt dispatched to '.$printer->name.'.');
        } catch (\Throwable $e) {
            $printer->update(['status' => 'error', 'last_test_result' => 'failed', 'last_test_message' => $e->getMessage()]);
            return request()->expectsJson() ? response()->json(['ok' => false, 'message' => 'Receipt printing failed: '.$e->getMessage()], 500) : back()->with('error', 'Receipt printing failed: '.$e->getMessage());
        }
    }

    /** ESC/POS native QR command; keeps eTIMS and review codes sharp on thermal printers. */
    private function escPosQr(string $value): string
    {
        $data = trim($value);
        $len = strlen($data) + 3;
        return "\x1D\x28\x6B\x04\x00\x31\x41\x32\x00" // model 2
            ."\x1D\x28\x6B\x03\x00\x31\x43\x06" // module size
            ."\x1D\x28\x6B\x03\x00\x31\x45\x31" // error correction
            ."\x1D\x28\x6B".chr($len & 0xff).chr(($len >> 8) & 0xff)."\x31\x50\x30".$data
            ."\x1D\x28\x6B\x03\x00\x31\x51\x30"; // print symbol
    }

    /** Shared logo raster used by the Back Office printer test. */
    public function receiptLogoForPrinterTest(): string
    {
        return $this->receiptLogoRaster();
    }

    /** Convert uploaded PNG/JPEG/WEBP logo into ESC/POS monochrome raster data when GD is available. */
    private function receiptLogoRaster(): string
    {
        $path = (string) (setting('receipt_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo') ?: setting('feedback_brand_logo'));
        if ($path === '') return ''; // No configured logo is a valid text-only receipt; report missing configured assets below.
        if ($path === '') return '';
        if (preg_match('~^https?://~i', $path)) throw new \RuntimeException('Receipt logo must be uploaded to Back Office storage, not configured as an external URL. Upload it under Settings → Portal branding.');
        if (! function_exists('imagecreatefromstring')) throw new \RuntimeException('PNG/JPG/WebP receipt logo printing requires the PHP GD extension. Enable GD on the Laravel server and retry.');
        $relative = preg_replace('~^/?storage/~', '', parse_url($path, PHP_URL_PATH) ?: $path);
        $file = storage_path('app/public/'.ltrim($relative, '/'));
        if (! is_file($file)) throw new \RuntimeException('Receipt logo file was not found at '.$file.'. Re-upload the logo in Back Office → Settings → Portal branding.');
        $raw = @file_get_contents($file);
        $src = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (! $src) throw new \RuntimeException('The uploaded receipt logo could not be decoded. Re-upload a PNG, JPG or WebP image.');
        $sw = imagesx($src); $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) { imagedestroy($src); return ''; }
        $paper = (int) setting('receipt_paper_width', 80);
        // Thermal printheads are commonly 384 dots (58mm) or 576 dots (80mm).
        $maxDots = $paper === 58 ? 360 : 560;
        $scale = min(1, $maxDots / $sw, 160 / $sh);
        $w = max(1, (int) floor($sw * $scale)); $h = max(1, (int) floor($sh * $scale));
        $img = imagecreatetruecolor($w, $h); $white = imagecolorallocate($img, 255, 255, 255); imagefill($img, 0, 0, $white);
        // Flatten transparent PNG/WebP pixels onto white before thresholding; otherwise
        // transparent logo backgrounds can be interpreted as black and print as a block.
        imagealphablending($img, true); imagesavealpha($img, false);
        imagecopyresampled($img, $src, 0, 0, 0, 0, $w, $h, $sw, $sh); imagedestroy($src);
        $bytesPerRow = (int) ceil($w / 8); $bits = '';
        for ($y = 0; $y < $h; $y++) for ($bx = 0; $bx < $bytesPerRow; $bx++) {
            $byte = 0;
            for ($bit = 0; $bit < 8; $bit++) { $x = $bx * 8 + $bit; if ($x < $w) { $rgb = imagecolorat($img, $x, $y); $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255; if (($r * 0.299 + $g * 0.587 + $b * 0.114) < 190) $byte |= (1 << (7 - $bit)); } }
            $bits .= chr($byte);
        }
        
        $mode = (string) setting('receipt_logo_image_mode', 'raster');
        if ($mode === 'legacy') {
            // ESC * 33-dot double-density column bit image; broad compatibility with older ESC/POS firmware.
            $legacy = '';
            for ($top = 0; $top < $h; $top += 24) {
                $rows = min(24, $h - $top);
                $legacy .= "\x1B*\x21".chr($w & 255).chr(($w >> 8) & 255);
                for ($x = 0; $x < $w; $x++) for ($band = 0; $band < 3; $band++) {
                    $byte = 0; for ($bit = 0; $bit < 8; $bit++) { $y = $top + $band * 8 + $bit; if ($y < $h) { $rgb = imagecolorat($img, $x, $y); $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255; if (($r * .299 + $g * .587 + $b * .114) < 190) $byte |= (1 << (7 - $bit)); } } $legacy .= chr($byte);
                }
                $legacy .= "\n";
            }
            imagedestroy($img); return "\x1Ba\x01".$legacy."\x1Ba\x00";
        }
        imagedestroy($img);
        return "\x1Ba\x01\x1D\x76\x30\x00".chr($bytesPerRow & 255).chr(($bytesPerRow >> 8) & 255).chr($h & 255).chr(($h >> 8) & 255).$bits."\n\x1Ba\x00";
    }

    public function receipt(Order $order)
    {
        $order->load('items.staff', 'customer', 'payments', 'cashier', 'etimsInvoices');
        $etims = $order->etimsInvoices->where('type', 'S')->first();
        $qr = null;
        if (setting('receipt_show_etims_qr', true) && $etims && $etims->qr_url) {
            try {
                $qr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(150, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($etims->qr_url);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $fbUrl = null;
        $fbQr = null;
        if (setting('receipt_show_feedback_qr', true) && $order->status === 'paid' && setting('feedback_enabled', true)) {
            $fbUrl = $order->feedbackUrl();
            try {
                $fbQr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(110, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($fbUrl);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $walletUrl = null;
        $walletQr = null;
        if ($order->customer) {
            app(\App\Services\LoyaltyService::class)->ensureWallet($order->customer);
            $order->customer->refresh();
        }
        if ($order->customer && $order->customer->wallet_token) {
            $walletUrl = url('/wallet/'.$order->customer->wallet_token);
            try {
                $walletQr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(110, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($walletUrl);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $autoPrint = false; // Printing is dispatched by the POS immediately after the order becomes fully paid.

        return view('receipt.show', ['o' => $order, 'p' => OrderPresenter::make($order), 'etims' => $etims, 'qr' => $qr, 'fbUrl' => $fbUrl, 'fbQr' => $fbQr, 'walletUrl' => $walletUrl, 'walletQr' => $walletQr, 'autoPrint' => $autoPrint]);
    }
}
