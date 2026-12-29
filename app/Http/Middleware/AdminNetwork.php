<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Optional: only let the back office be opened from listed office IPs or ranges (Settings > Security). */
class AdminNetwork
{
    public function handle(Request $request, Closure $next)
    {
        $list = array_filter(array_map('trim', explode(',', (string) setting('admin_ip_allowlist', ''))));
        if (! $list || config('app.env') === 'local') {
            return $next($request);
        }
        $ip = $request->ip();
        foreach ($list as $rule) {
            if ($this->matches($ip, $rule)) {
                return $next($request);
            }
        }
        abort(403, 'The back office can only be opened from the office network.');
    }

    private function matches(string $ip, string $rule): bool
    {
        if (! str_contains($rule, '/')) {
            return $ip === $rule;
        }
        [$net, $bits] = explode('/', $rule, 2);
        $a = @inet_pton($ip);
        $b = @inet_pton($net);
        if ($a === false || $b === false || strlen($a) !== strlen($b)) {
            return false;
        }
        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        if ($bytes && substr($a, 0, $bytes) !== substr($b, 0, $bytes)) {
            return false;
        }
        $rem = $bits % 8;
        if ($rem === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rem)) & 0xFF;

        return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
    }
}
