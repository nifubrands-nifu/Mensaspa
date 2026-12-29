<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\AttendanceSession;
use App\Models\Staff;
use Carbon\Carbon;

/** Staff clock in and out. One open session per person; the POS refuses a sign-in without one when the business asks for it. */
class AttendanceService
{
    public function active(Staff $s): ?AttendanceSession
    {
        return AttendanceSession::where('staff_id', $s->id)->whereNull('clock_out_at')->latest('clock_in_at')->first();
    }

    public function clockIn(Staff $s, string $method = 'pin', ?int $deviceId = null): AttendanceSession
    {
        if ($open = $this->active($s)) {
            return $open;
        }
        // lateness against today's first scheduled start (people without a rota are never late)
        $sched = null;
        $late = 0;
        if ($s->schedules()->exists()) {
            $first = collect(app(AvailabilityService::class)->windows($s, now()))->map(fn ($w) => $w[0])->sortBy(fn ($d) => $d->timestamp)->first();
            if ($first) {
                $sched = $first;
                $grace = (int) setting('late_grace_minutes', 5);
                $diff = (int) $first->diffInMinutes(now(), false);
                $late = $diff > $grace && $diff < 6 * 60 ? $diff : 0;   // more than six hours "late" is a different shift, not lateness
            }
        }
        $session = AttendanceSession::create(['staff_id' => $s->id, 'clock_in_at' => now(), 'method' => $method, 'device_id' => $deviceId, 'scheduled_start' => $sched, 'late_minutes' => $late]);
        AuditLogger::log('clock_in', $session, ['late' => $late], $s->id);

        return $session;
    }

    public function startBreak(Staff $s): AttendanceSession
    {
        $open = $this->active($s);
        if (! $open) {
            throw new ApiException('Clock in first.', 'NOT_CLOCKED_IN');
        }
        if (! $open->break_started_at) {
            $open->update(['break_started_at' => now()]);
        }

        return $open;
    }

    public function endBreak(Staff $s): AttendanceSession
    {
        $open = $this->active($s);
        if (! $open) {
            throw new ApiException('Clock in first.', 'NOT_CLOCKED_IN');
        }
        if ($open->break_started_at) {
            $open->update(['break_minutes' => (int) $open->break_minutes + (int) $open->break_started_at->diffInMinutes(now()), 'break_started_at' => null]);
        }

        return $open;
    }

    public function clockOut(Staff $s): AttendanceSession
    {
        $open = $this->active($s);
        if (! $open) {
            throw new ApiException('You are not clocked in.', 'NOT_CLOCKED_IN');
        }
        if ($open->break_started_at) {
            $open->break_minutes = (int) $open->break_minutes + (int) $open->break_started_at->diffInMinutes(now());
            $open->break_started_at = null;
        }
        $open->clock_out_at = now();
        $open->save();
        AuditLogger::log('clock_out', $open, ['minutes' => $open->minutes()], $s->id);

        return $open;
    }

    public function minutesBetween(int $staffId, Carbon $from, Carbon $to): int
    {
        return (int) AttendanceSession::where('staff_id', $staffId)
            ->where('clock_in_at', '<', $to)
            ->where(fn ($q) => $q->whereNull('clock_out_at')->orWhere('clock_out_at', '>', $from))
            ->get()
            ->sum(function (AttendanceSession $a) use ($from, $to) {
                $start = $a->clock_in_at->greaterThan($from) ? $a->clock_in_at : $from;
                $end = ($a->clock_out_at ?? now());
                $end = $end->lessThan($to) ? $end : $to;

                return max(0, (int) $start->diffInMinutes($end) - (int) $a->break_minutes);
            });
    }

    /** Sessions left open overnight are closed at the end of the business day by the scheduler. */
    public function closeStale(int $hours = 16): int
    {
        $n = 0;
        AttendanceSession::whereNull('clock_out_at')->where('clock_in_at', '<', now()->subHours($hours))->each(function (AttendanceSession $a) use (&$n) {
            $a->clock_out_at = $a->clock_in_at->copy()->addHours(8);
            $a->note = trim(($a->note ? $a->note.' · ' : '').'Auto-closed: forgot to clock out (8 h assumed)');
            $a->save();
            $n++;
        });

        return $n;
    }
}
