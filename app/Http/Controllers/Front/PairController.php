<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Http\Request;

class PairController extends Controller
{
    public function show(Request $request, DeviceService $svc)
    {
        $device = $svc->fromRequest($request);

        return view('front.pair', ['device' => $device, 'first' => ! Device::whereNull('revoked_at')->exists(), 'prefill' => preg_replace('/\D+/', '', (string) $request->query('c'))]);
    }

    private function cookie(Request $r, string $secret)
    {
        return cookie(DeviceService::COOKIE, $secret, 60 * 24 * 400, '/', null, $r->isSecure(), true, false, 'lax');
    }

    public function pair(Request $request, DeviceService $svc)
    {
        $d = $request->validate(['code' => 'required|string|max:12']);
        [$device, $secret] = $svc->pair($d['code'], $request);

        return response()->json(['ok' => true, 'name' => $device->name, 'kind' => $device->kind, 'next' => $device->kind === 'staff' ? '/login' : ($device->kind === 'display' ? '/display/leaderboard' : '/login')])->withCookie($this->cookie($request, $secret));
    }

    public function bootstrap(Request $request, DeviceService $svc)
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'name' => 'nullable|string|max:60']);
        [$device, $secret] = $svc->bootstrap($d['email'], $d['password'], $d['name'] ?? 'Owner computer', $request);

        return response()->json(['ok' => true, 'name' => $device->name, 'next' => '/login'])->withCookie($this->cookie($request, $secret));
    }

    /** Take this device out of the system (the person using it asks, or it is lost). */
    public function forget(Request $request, DeviceService $svc)
    {
        if ($d = $svc->fromRequest($request)) {
            $d->update(['revoked_at' => now()]);
        }

        return redirect('/pair')->withCookie(cookie()->forget(DeviceService::COOKIE));
    }
}
