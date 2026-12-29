<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\PaymentProvider;
use App\Services\MpesaC2bService;
use App\Services\WageSettlementService;
use Illuminate\Http\Request;

/** Safaricom's callbacks. The address has no "mpesa" in it because Safaricom refuses addresses that do. The token is the secret. */
class MpesaCallbackController extends Controller
{
    public function handle(Request $request, string $token, string $kind, WageSettlementService $wages, MpesaC2bService $c2b)
    {
        $row = PaymentProvider::where('code', 'mpesa')->first();
        if (! $row || ! hash_equals((string) $row->webhook_token, $token)) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Rejected'], 404);
        }
        try {
            $json = $request->json()->all();
            match ($kind) {
                'b2c-result' => $wages->handleResult($json),
                'b2c-timeout' => $wages->handleTimeout($json),
                'c2b-confirmation' => $c2b->confirm($json),
                default => null,
            };
        } catch (\Throwable $e) {
            report($e);   // answer 200 anyway: Safaricom retries otherwise, and the amounts are already stored
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
