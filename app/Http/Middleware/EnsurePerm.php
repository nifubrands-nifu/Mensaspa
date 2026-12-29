<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** perm:a|b  means the person needs at least one of them. */
class EnsurePerm
{
    public function handle(Request $request, Closure $next, string $codes)
    {
        $user = $request->user();
        if (! $user) {
            return $request->is('api/*') ? response()->json(['ok' => false, 'error' => 'Please sign in.', 'code' => 'UNAUTHENTICATED'], 401) : redirect('/login');
        }
        foreach (explode('|', $codes) as $c) {
            if ($user->hasPerm($c)) {
                return $next($request);
            }
        }
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['ok' => false, 'error' => 'You are not allowed to do that.', 'code' => 'PERMISSION'], 403);
        }
        abort(403, 'You are not allowed to open this page.');
    }
}
