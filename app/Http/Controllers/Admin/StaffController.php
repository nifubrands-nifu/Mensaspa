<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Staff;
use App\Models\StaffSchedule;
use App\Models\StaffTimeOff;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];

    public function schedule(int $id)
    {
        $s = Staff::findOrFail($id);
        $rows = $s->schedules()->orderBy('starts_at')->get()->groupBy('weekday');

        return view('admin.staff.schedule', ['s' => $s, 'days' => self::DAYS, 'rows' => $rows, 'timeOff' => $s->timeOff()->where('ends_at', '>=', now()->subDay())->orderBy('starts_at')->get()]);
    }

    /** Weekly hours: up to two ranges per day (a split shift). Empty = day off. No hours at all = business opening hours apply. */
    public function saveSchedule(Request $request, int $id)
    {
        $s = Staff::findOrFail($id);
        $s->schedules()->delete();
        $n = 0;
        foreach (array_keys(self::DAYS) as $d) {
            foreach ([1, 2] as $slot) {
                $from = $request->input("d{$d}_{$slot}_from");
                $to = $request->input("d{$d}_{$slot}_to");
                if ($from && $to && $to > $from) {
                    StaffSchedule::create(['staff_id' => $s->id, 'weekday' => $d, 'starts_at' => $from, 'ends_at' => $to]);
                    $n++;
                }
            }
        }
        AuditLogger::log('schedule_saved', $s, ['ranges' => $n]);

        return back()->with('status', $n ? 'Weekly hours saved.' : 'No hours set: the business opening hours apply to this person.');
    }

    public function addTimeOff(Request $request, int $id)
    {
        $d = $request->validate(['starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'type' => 'required|in:leave,sick,training,blocked', 'reason' => 'nullable|string|max:120']);
        $s = Staff::findOrFail($id);
        $clash = \App\Models\AppointmentItem::where('staff_id', $s->id)->where('starts_at', '<', $d['ends_at'])->where('ends_at', '>', $d['starts_at'])
            ->whereHas('appointment', fn ($q) => $q->active())->count();
        StaffTimeOff::create($d + ['staff_id' => $s->id]);

        return back()->with('status', 'Time off saved.'.($clash ? " Note: $clash booking(s) already fall in this time. Move them in the appointment book." : ''));
    }

    public function deleteTimeOff(int $id)
    {
        StaffTimeOff::findOrFail($id)->delete();

        return back()->with('status', 'Removed.');
    }

    public function attendance(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfWeek();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now();
        $q = AttendanceSession::with('staff')->whereBetween('clock_in_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
        if ($request->filled('staff')) {
            $q->where('staff_id', $request->integer('staff'));
        }

        return view('admin.staff.attendance', ['rows' => $q->orderByDesc('clock_in_at')->paginate(50)->withQueryString(), 'from' => $from, 'to' => $to, 'staff' => Staff::where('active', true)->orderBy('name')->get(), 'sel' => $request->integer('staff')]);
    }

    /** A manager corrects a forgotten clock-out or adds a missed day. Always kept with who changed it. */
    public function saveAttendance(Request $request)
    {
        $d = $request->validate(['id' => 'nullable|integer', 'staff_id' => 'required|exists:staff,id', 'clock_in_at' => 'required|date', 'clock_out_at' => 'nullable|date|after:clock_in_at', 'note' => 'required|string|max:200']);
        $data = ['staff_id' => $d['staff_id'], 'clock_in_at' => $d['clock_in_at'], 'clock_out_at' => $d['clock_out_at'] ?? null, 'note' => $d['note'], 'adjusted_by' => auth()->id(), 'method' => 'manual'];
        $s = ! empty($d['id']) ? tap(AttendanceSession::findOrFail($d['id']))->update($data) : AttendanceSession::create($data);
        AuditLogger::log('attendance_adjusted', $s, ['note' => $d['note']]);

        return back()->with('status', 'Attendance saved.');
    }

    /** The week at a glance: who works when, who is off, who is clocked in now. */
    public function rota(Request $request)
    {
        $start = $request->filled('week') ? Carbon::parse($request->input('week'))->startOfWeek() : now()->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $staff = Staff::where('active', true)->where('is_therapist', true)->with('schedules')->orderBy('name')->get();
        $off = StaffTimeOff::where('starts_at', '<', $start->copy()->addWeek())->where('ends_at', '>', $start)->get()->groupBy('staff_id');
        $in = AttendanceSession::whereNull('clock_out_at')->pluck('staff_id')->all();
        $av = app(\App\Services\AvailabilityService::class);
        $grid = $staff->map(fn ($s) => ['staff' => $s, 'clocked_in' => in_array($s->id, $in, true), 'days' => $days->map(function ($d) use ($s, $off, $av) {
            $w = collect($av->windows($s, $d->copy()))->map(fn ($x) => $x[0]->format('H:i').'-'.$x[1]->format('H:i'))->implode(', ');
            $o = ($off[$s->id] ?? collect())->first(fn ($t) => $t->starts_at->lte($d->copy()->endOfDay()) && $t->ends_at->gte($d->copy()->startOfDay()));

            return ['hours' => $w, 'off' => $o?->type];
        })]);

        return view('admin.staff.rota', ['grid' => $grid, 'days' => $days, 'start' => $start]);
    }
}
