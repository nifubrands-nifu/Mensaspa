<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Services\AttendanceService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class LoginController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function show()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homePath(request()->attributes->get('device')));
        }
        $background = (string) setting('login_brand_background', '');
        $loginBackgroundUrl = null;
        if ($background !== '') {
            if (preg_match('~^https?://~i', $background)) {
                $loginBackgroundUrl = $background;
            } else {
                $path = $this->brandingStoragePath($background);
                if ($path !== '' && Storage::disk('public')->exists($path)) {
                    $loginBackgroundUrl = route('login.branding-image');
                }
            }
        }

        return view('auth.login', compact('loginBackgroundUrl'));
    }

    /** Serve the configured public login image directly from Laravel storage. This also works
     * when the deployment has not created the public/storage symlink. */
    public function brandingImage()
    {
        $background = (string) setting('login_brand_background', '');
        abort_if($background === '' || preg_match('~^https?://~i', $background), 404);
        $path = $this->brandingStoragePath($background);
        abort_if($path === '' || ! Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function brandingStoragePath(string $value): string
    {
        $path = ltrim(trim($value), '/');
        foreach (['storage/app/public/', 'app/public/', 'public/storage/', 'storage/', 'public/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        return $path;
    }

    /** PIN pad. Wrong PINs from one device slow down; a role decides whether a clock-in is needed first. */
    public function pin(Request $request)
    {
        $key = 'pin-fail:'.$request->ip();
        $max = max(3, (int) setting('pin_max_attempts', 6));
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $mins = (int) ceil(RateLimiter::availableIn($key) / 60);

            return response()->json(['ok' => false, 'error' => 'Too many wrong PINs. Try again in '.$mins.' minute(s).', 'code' => 'LOCKED'], 429);
        }
        $staff = Staff::findByPin((string) $request->input('pin', ''));
        if (! $staff) {
            RateLimiter::hit($key, max(1, (int) setting('pin_lock_minutes', 10)) * 60);
            AuditLogger::log('login_failed', null, ['kind' => 'pin'], null);

            return response()->json(['ok' => false, 'error' => 'That PIN is not right.', 'code' => 'BAD_PIN'], 422);
        }
        if ($staff->isLocked()) {
            return response()->json(['ok' => false, 'error' => 'This account is locked until '.$staff->locked_until->format('H:i').'. Ask a manager.', 'code' => 'LOCKED'], 423);
        }
        $device = $request->attributes->get('device');
        if ($device && $device->kind === 'display') {
            return response()->json(['ok' => false, 'error' => 'This screen is for display only.', 'code' => 'DEVICE_SCOPE'], 403);
        }
        if ($device && $device->staff_id && $device->staff_id !== $staff->id) {
            return response()->json(['ok' => false, 'error' => 'This phone belongs to '.($device->staff?->name ?? 'someone else').'.', 'code' => 'DEVICE_OWNER'], 403);
        }
        $needsClock = setting('require_clock_in') && (bool) $staff->roleModel()?->needs_clock_in;
        if (($needsClock || setting('auto_clock_in')) && (bool) $staff->roleModel()?->needs_clock_in && ! $this->attendance->active($staff)) {
            if (! setting('auto_clock_in') && ! $request->boolean('clock_in')) {
                return response()->json(['ok' => false, 'error' => 'Please clock in first.', 'code' => 'CLOCK_IN_FIRST', 'can_clock_in' => true], 422);
            }
            $this->attendance->clockIn($staff, 'login', $device?->id);   // signing in is clocking in: no extra step
        }
        RateLimiter::clear($key);
        $staff->forceFill(['last_login_at' => now(), 'failed_logins' => 0])->save();
        Auth::login($staff);
        $request->session()->regenerate();
        AuditLogger::log('login', $staff, ['kind' => 'pin'], $staff->id);

        return response()->json(['ok' => true, 'redirect' => $staff->homePath($device)]);
    }

    public function email(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $who = Staff::where('email', $data['email'])->first();
        if ($who && $who->isLocked()) {
            return back()->withErrors(['email' => 'This account is locked until '.$who->locked_until->format('H:i').'.'])->withInput($request->only('email'));
        }
        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'active' => true], $request->boolean('remember'))) {
            if ($who) {
                $who->failed_logins = (int) $who->failed_logins + 1;
                if ($who->failed_logins >= max(3, (int) setting('pin_max_attempts', 6))) {
                    $who->locked_until = now()->addMinutes(max(1, (int) setting('pin_lock_minutes', 10)));
                    $who->failed_logins = 0;
                }
                $who->save();
            }
            AuditLogger::log('login_failed', null, ['kind' => 'email', 'email' => $data['email']], null);

            return back()->withErrors(['email' => 'Those details do not match.'])->withInput($request->only('email'));
        }
        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now(), 'failed_logins' => 0])->save();
        AuditLogger::log('login', Auth::user(), ['kind' => 'email']);

        return redirect(Auth::user()->hasPerm('reports.view') || Auth::user()->hasPerm('settings.manage') ? '/admin' : Auth::user()->homePath($request->attributes->get('device')));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
