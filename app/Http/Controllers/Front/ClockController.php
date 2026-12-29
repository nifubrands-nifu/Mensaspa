<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class ClockController extends Controller
{
    public function show()
    {
        return view('front.clock');
    }

    /** Same PIN again toggles: in -> out. Rate limited per IP in the route. */
    public function toggle(Request $request, AttendanceService $svc)
    {
        $staff = Staff::findByPin((string) $request->input('pin'));
        if (! $staff) {
            return response()->json(['ok' => false, 'error' => 'That PIN is not right.'], 422);
        }
        $open = $svc->active($staff);
        if ($open) {
            $s = $svc->clockOut($staff);
            $openOrders = \App\Models\Order::where('staff_id', $staff->id)->whereIn('status', ['open', 'held'])->count();

            return response()->json(['ok' => true, 'state' => 'out', 'name' => $staff->name, 'time' => now()->format('H:i'), 'worked' => round($s->minutes() / 60, 1).' h',
                'warning' => $openOrders ? $openOrders.' open ticket(s) are still in your name.' : null]);
        }
        $svc->clockIn($staff, 'kiosk', $request->attributes->get('device')?->id);

        return response()->json(['ok' => true, 'state' => 'in', 'name' => $staff->name, 'time' => now()->format('H:i')]);
    }
}
