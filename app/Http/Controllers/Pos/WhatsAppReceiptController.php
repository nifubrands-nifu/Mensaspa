<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Order;
use App\Services\Comms\WhatsAppCloud;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Dompdf\Dompdf;
use Dompdf\Options;

class WhatsAppReceiptController extends Controller
{
    public function send(Request $request, Order $order, WhatsAppCloud $whatsapp)
    {
        abort_unless($order->status === 'paid', 422, 'Only completed, paid orders can send a receipt.');
        $data = $request->validate(['phone' => 'required|string|max:30']);
        $phone = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($phone) < 9 || strlen($phone) > 15) return response()->json(['message' => 'Enter the customer WhatsApp number with country code, digits only (for example 2547XXXXXXXX).'], 422);
        $order->load('items.staff', 'customer', 'payments', 'cashier', 'etimsInvoices');
        $feedbackUrl = setting('feedback_enabled', true) ? $order->feedbackUrl() : null;
        if ($order->customer) { app(\App\Services\LoyaltyService::class)->ensureWallet($order->customer); $order->customer->refresh(); }
        $walletUrl = $order->customer?->wallet_token ? url('/wallet/'.$order->customer->wallet_token) : null;
        $etims = $order->etimsInvoices->where('type', 'S')->first(); $qr = $fbQr = $walletQr = null;
        $makeQr = function (?string $value, int $size) { if (!$value) return null; try { return (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle($size, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($value); } catch (\Throwable) { return null; } };
        $qr = $makeQr($etims?->qr_url, 100); $fbQr = $makeQr($feedbackUrl, 80); $walletQr = $makeQr($walletUrl, 80);
        $html = view('receipt.show', ['o'=>$order,'p'=>\App\Services\OrderPresenter::make($order),'etims'=>$etims,'qr'=>$qr,'fbUrl'=>$feedbackUrl,'fbQr'=>$fbQr,'walletUrl'=>$walletUrl,'walletQr'=>$walletQr,'autoPrint'=>false])->render();
        $options = new Options(); $options->set('isRemoteEnabled', true); $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options); $pdf->loadHtml($html); $pdf->setPaper('A4'); $pdf->render();
        $file = storage_path('app/receipt-share/'.Str::uuid().'.pdf');
        if (!is_dir(dirname($file))) mkdir(dirname($file), 0750, true);
        file_put_contents($file, $pdf->output());
        // Signed, temporary public URL lets Meta fetch the document without a staff session.
        $url = URL::temporarySignedRoute('receipt.whatsapp.pdf', now()->addDays(7), ['order'=>$order->id,'file'=>basename($file)]);
        $caption = 'Your MensaSpa receipt for order '.$order->number.' is attached as a PDF. View online: '.url('/receipt/'.$order->id).'. For help call us on 07223344667.';
        $result = $whatsapp->sendDocumentTemplate($phone, $url, 'MensaSpa-Receipt-'.$order->number.'.pdf', 'customer_pdf_receipt', 'en', ['order_number' => $order->number, 'receipt_link' => url('/receipt/'.$order->id)]);
        Message::create(['channel'=>'whatsapp','direction'=>'out','contact'=>$phone,'contact_name'=>$order->customer?->name,'customer_id'=>$order->customer_id,'order_id'=>$order->id,'event'=>'checkout_receipt','body'=>$caption,'status'=>$result['ok']?'sent':'failed','provider_ref'=>$result['ref'],'error'=>$result['error'],'sent_at'=>$result['ok']?now():null,'sent_by'=>$request->user()->id,'payload'=>['document_url'=>$url]]);
        if (!$result['ok']) return response()->json(['message'=>'WhatsApp send failed: '.$result['error']], 422);
        return response()->json(['ok'=>true,'message'=>'PDF receipt sent to WhatsApp.','wallet_url'=>$walletUrl,'feedback_url'=>$feedbackUrl]);
    }

    public function pdf(Request $request, Order $order, string $file)
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($order->status === 'paid' && preg_match('/^[a-f0-9-]+\.pdf$/i', $file), 404);
        $path = storage_path('app/receipt-share/'.$file); abort_unless(is_file($path), 404);
        return response()->file($path, ['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="MensaSpa-Receipt-'.$order->number.'.pdf"']);
    }
}
