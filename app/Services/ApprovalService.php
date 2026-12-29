<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Staff;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Supervisor override. When someone is not allowed to do a thing on their own, or goes over their limit
 * (a bigger discount, a bigger refund), the till asks for a supervisor's PIN and repeats the request with it in the
 * X-Approval-Pin header. The supervisor needs the permission itself AND "approvals.grant". Every override is logged.
 */
class ApprovalService
{
    public function check(Staff $actor, string $perm, bool $withinLimit, string $why): ?Staff
    {
        if ($actor->hasPerm($perm) && $withinLimit) {
            return null;
        }
        $pin = (string) request()->header('X-Approval-Pin', '');
        if ($pin === '') {
            throw new ApiException($actor->hasPerm($perm) ? $why.' needs a supervisor.' : 'A supervisor must approve this.', 'APPROVAL_REQUIRED', 403, ['perm' => $perm, 'why' => $why]);
        }
        $key = 'approval-pin:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw new ApiException('Too many wrong supervisor PINs. Wait a few minutes.', 'APPROVAL_LOCKED', 429);
        }
        $boss = Staff::findByPin($pin);
        if (! $boss || $boss->id === $actor->id || ! $boss->hasPerm('approvals.grant') || ! $boss->hasPerm($perm)) {
            RateLimiter::hit($key, 300);
            AuditLogger::log('approval_denied', null, ['perm' => $perm, 'why' => $why], $actor->id);
            throw new ApiException('That PIN cannot approve this.', 'APPROVAL_DENIED', 403, ['perm' => $perm, 'why' => $why]);
        }
        RateLimiter::clear($key);
        AuditLogger::log('approval_granted', null, ['perm' => $perm, 'why' => $why, 'approver' => $boss->name, 'for' => $actor->name], $actor->id);

        return $boss;
    }

    public function discountOk(Staff $actor, float $percent): bool
    {
        $max = $actor->roleModel()?->max_discount_percent;

        return $max === null || $actor->role === 'owner' || $percent <= (float) $max;
    }

    public function refundOk(Staff $actor, int $cents): bool
    {
        $max = $actor->roleModel()?->max_refund_cents;

        return $max === null || $actor->role === 'owner' || $cents <= (int) $max;
    }

    public function priceOk(Staff $actor, int $diffCents): bool
    {
        $max = $actor->roleModel()?->max_price_override_cents;

        return $max === null || $actor->role === 'owner' || abs($diffCents) <= (int) $max;
    }

    public static function percentOf(?string $type, float $value, int $baseCents): float
    {
        if ($type === 'percent') {
            return $value;
        }

        return $baseCents > 0 ? min(100.0, $value * 100 * 100 / $baseCents) : 0.0;
    }
}
