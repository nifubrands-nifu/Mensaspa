<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Staff extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'staff';

    protected $guarded = [];

    protected $hidden = ['password', 'pin_index', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_therapist' => 'boolean',
            'bookable_online' => 'boolean',
            'active' => 'boolean',
            'hired_on' => 'date', 'statutory_enabled' => 'boolean', 'whatsapp_opt_in' => 'boolean', 'locked_until' => 'datetime', 'last_login_at' => 'datetime',
            'service_commission_rate' => 'float',
            'product_commission_rate' => 'float',
        ];
    }

    public static function pinIndex(string $pin): string
    {
        return hash_hmac('sha256', $pin, (string) config('app.key'));
    }

    public static function findByPin(string $pin): ?self
    {
        if (! preg_match('/^\d{4,8}$/', $pin)) {
            return null;
        }

        return static::where('pin_index', static::pinIndex($pin))->where('active', true)->first();
    }

    public function setPin(?string $pin): void
    {
        $this->pin_index = $pin ? static::pinIndex($pin) : null;
    }

    public function roleLabel(): string
    {
        return Role::find_((string) $this->role)?->name ?? ucfirst((string) $this->role);
    }

    public function roleModel(): ?Role
    {
        return Role::find_((string) $this->role);
    }

    private ?array $overrides = null;

    /** Per-person exceptions: ['perm' => 'allow'|'deny']. The owner cannot be locked out. */
    public function permOverrides(): array
    {
        if ($this->overrides === null) {
            try {
                $this->overrides = $this->exists ? StaffPermission::where('staff_id', $this->id)->pluck('effect', 'perm')->all() : [];
            } catch (\Throwable) {
                $this->overrides = [];
            }
        }

        return $this->overrides;
    }

    public function forgetOverrides(): void
    {
        $this->overrides = null;
    }

    public function hasPerm(string $code): bool
    {
        if ($this->role === 'owner') {
            return true;
        }
        $ov = $this->permOverrides();
        if (isset($ov[$code])) {
            return $ov[$code] === 'allow';
        }

        return (bool) $this->roleModel()?->allows($code);
    }

    /** Everything this person may do, for the access page. */
    public function effectivePerms(): array
    {
        return collect(array_keys(config('spa.permissions')))->filter(fn ($p) => $this->hasPerm($p))->values()->all();
    }

    /** Where this person lands after signing in: the till if they sell, otherwise their own portal. */
    public function homePath(?Device $device = null): string
    {
        if ($device?->kind === 'staff') {
            return '/staff';
        }

        return $this->hasPerm('pos.sell') || $this->hasPerm('appointments.manage') || $this->hasPerm('reports.view') ? '/pos' : '/staff';
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'staff_services')->withPivot(['commission_type', 'commission_value', 'price_cents']);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(StaffSchedule::class);
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(StaffTimeOff::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function scopeTherapists($q)
    {
        return $q->where('active', true)->where('is_therapist', true);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    }
}
