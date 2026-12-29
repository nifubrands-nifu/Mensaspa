<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\PaymentProvider as Row;
use App\Payments\PaymentManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/** Provider callbacks. Unsigned, so the token in the URL identifies us and the core re-verifies every success with the provider. */
class WebhookController extends Controller
{
    /** The M-Pesa STK callback arrives at /api/cb/{token}. */
    public function byToken(Request $request, string $token, PaymentManager $manager, PaymentService $payments)
    {
        $row = Row::where('webhook_token', $token)->first();
        if (! $row) {
            return response()->json(['ok' => false], 404);
        }

        return $this->handle($request, $row->code, $token, $manager, $payments);
    }

    public function handle(Request $request, string $code, string $token, PaymentManager $manager, PaymentService $payments)
    {
        $row = Row::where('code', $code)->first();
        if (! $row || ! hash_equals((string) $row->webhook_token, $token)) {
            return response()->json(['ok' => false], 404);
        }
        try {
            $provider = $manager->make($code);
            $event = $provider?->webhook($request);
            if ($event) {
                $payments->handleWebhook($code, $event);
            }
        } catch (\Throwable $e) {
            report($e);   // always answer 200 so the provider does not hammer us; the reconciler will catch up
        }

        // Daraja expects this shape; other providers ignore the body.
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted', 'status' => 200]);
    }
}
