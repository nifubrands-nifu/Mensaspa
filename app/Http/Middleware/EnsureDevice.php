<?php

namespace App\Http\Middleware;

use App\Services\DeviceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** The gate: no paired device, no entry (except the pages that must stay public: booking, feedback, pairing). */
class EnsureDevice
{
    private const PUBLIC = ['pair', 'book', 'feedback', 'wallet', 'up', 'sw.js', 'manifest.webmanifest', 'favicon.ico', 'robots.txt', 'css', 'js', 'brand', 'storage', 'build'];

    public function handle(Request $request, Closure $next)
    {
        $path = trim($request->path(), '/');
        $svc = app(DeviceService::class);
        $device = $svc->fromRequest($request);
        foreach (self::PUBLIC as $p) {
            if ($path === $p || str_starts_with($path, $p.'/') || str_starts_with($path, 'api/public')) {
                return $next($request);
            }
        }
        try {
            if (! Schema::hasTable('devices') || ! setting('device_pairing_required', true)) {
                return $next($request);
            }
        } catch (\Throwable) {
            return $next($request);
        }
        $json = $request->is('api/*') || $request->expectsJson();
        if (! $device) {
            return $json ? response()->json(['ok' => false, 'error' => 'This device is not paired.', 'code' => 'DEVICE_NOT_PAIRED'], 403) : redirect('/pair');
        }
        if (! DeviceService::allows($device->kind, $path)) {
            if ($json) {
                return response()->json(['ok' => false, 'error' => 'This device is not set up for that.', 'code' => 'DEVICE_SCOPE'], 403);
            }

            return redirect($device->kind === 'staff' ? '/staff' : ($device->kind === 'display' ? '/display/leaderboard' : '/pos'));
        }

        return $next($request);
    }
}
