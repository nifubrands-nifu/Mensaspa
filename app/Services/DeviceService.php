<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DevicePairing;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Only paired devices may reach the system. A manager makes a short-lived code (or a QR) for a device and says what it is:
 * a till, a staff phone (optionally tied to one person), a manager's computer, or a wall screen. Entering the code on that device
 * gives it a long-lived cookie; the server keeps only a hash of it. Removing a device locks it out at its next request.
 */
class DeviceService
{
    public const COOKIE = 'mensa_device';

    public static function hash(string $v): string
    {
        return hash_hmac('sha256', $v, (string) config('app.key'));
    }

    public function fromRequest(Request $r): ?Device
    {
        if ($r->attributes->has('device')) {
            return $r->attributes->get('device');
        }
        $device = null;
        try {
            if (Schema::hasTable('devices') && ($raw = (string) $r->cookie(self::COOKIE)) !== '') {
                $device = Device::where('token_hash', self::hash($raw))->whereNull('revoked_at')->first();
                if ($device && (! $device->last_seen_at || $device->last_seen_at->lt(now()->subMinutes(5)))) {
                    $device->forceFill(['last_seen_at' => now(), 'last_ip' => $r->ip(), 'user_agent' => mb_substr((string) $r->userAgent(), 0, 300)])->save();
                }
            }
        } catch (\Throwable) {
            $device = null;
        }
        $r->attributes->set('device', $device);

        return $device;
    }

    /** A code the person types on the new device. Valid for 15 minutes, once. */
    public function makeCode(string $kind, string $name, ?int $staffId, ?Staff $by, int $minutes = 15): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DevicePairing::create(['code_hash' => self::hash('pair:'.$code), 'name' => $name, 'kind' => in_array($kind, ['till', 'staff', 'full', 'display'], true) ? $kind : 'till', 'staff_id' => $staffId, 'expires_at' => now()->addMinutes($minutes), 'created_by' => $by?->id]);
        AuditLogger::log('device_code_made', null, ['kind' => $kind, 'name' => $name], $by?->id);

        return $code;
    }

    /** @return array{0:Device,1:string} the device and the secret to put in its cookie */
    public function pair(string $code, Request $r): array
    {
        $key = 'pair:'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw new ApiException('Too many tries. Wait a few minutes.', 'LOCKED', 429);
        }
        $p = DevicePairing::where('code_hash', self::hash('pair:'.preg_replace('/\D+/', '', $code)))->whereNull('used_at')->where('expires_at', '>', now())->first();
        if (! $p) {
            RateLimiter::hit($key, 600);
            throw new ApiException('That code is wrong or has expired. Ask a manager for a new one.', 'BAD_CODE', 422);
        }
        RateLimiter::clear($key);
        $p->update(['used_at' => now()]);

        return $this->create($p->name, $p->kind, $p->staff_id, $p->created_by, $r);
    }

    /** Very first device on a new install: the owner proves who they are with their email and password. */
    public function bootstrap(string $email, string $password, string $name, Request $r): array
    {
        if (Device::whereNull('revoked_at')->exists()) {
            throw new ApiException('A device is already paired. Ask the owner for a pairing code.', 'NOT_FIRST', 403);
        }
        $key = 'pair-boot:'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new ApiException('Too many tries. Wait a few minutes.', 'LOCKED', 429);
        }
        $owner = Staff::where('email', $email)->where('role', 'owner')->where('active', true)->first();
        if (! $owner || ! Hash::check($password, (string) $owner->password)) {
            RateLimiter::hit($key, 600);
            throw new ApiException('Those details do not match the owner account.', 'BAD_LOGIN', 422);
        }

        return $this->create($name ?: 'Owner computer', 'full', null, $owner->id, $r);
    }

    private function create(string $name, string $kind, ?int $staffId, ?int $by, Request $r): array
    {
        $secret = Str::random(48);
        $d = Device::create([
            'name' => $name, 'kind' => $kind, 'staff_id' => $staffId, 'token_hash' => self::hash($secret), 'paired_by' => $by, 'paired_at' => now(), 'last_seen_at' => now(),
            'last_ip' => $r->ip(), 'user_agent' => mb_substr((string) $r->userAgent(), 0, 300),
        ]);
        AuditLogger::log('device_paired', $d, ['kind' => $kind, 'name' => $name], $by);

        return [$d, $secret];
    }

    public function revoke(Device $d, Staff $by): void
    {
        $d->update(['revoked_at' => now(), 'revoked_by' => $by->id]);
        AuditLogger::log('device_revoked', $d, ['name' => $d->name], $by->id);
    }

    /** Which parts of the system each kind of device may open. */
    public static function allows(string $kind, string $path): bool
    {
        $path = ltrim($path, '/');
        $is = fn (string ...$prefixes) => collect($prefixes)->contains(fn ($p) => $path === $p || str_starts_with($path, $p.'/'));

        return match ($kind) {
            'full' => true,
            'till' => ! $is('staff', 'admin', 'api/staff', 'display'),
            'staff' => $is('staff', 'api/staff', 'api/sessions', 'api/leaderboard', 'clock', 'login', 'logout', 'me'),
            'display' => $is('display'),
            default => false,
        };
    }
}
