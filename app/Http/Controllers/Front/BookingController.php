<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        return view('booking.index', ['enabled' => (bool) setting('booking_online_enabled'), 'spaName' => setting('business_name', 'Spa'), 'logo' => brand_image_url(setting('booking_brand_logo') ?: setting('spa_logo'), '/brand/logo-horizontal-dark.png'), 'brandColor' => setting('booking_brand_color', '#80634d'), 'termsEnabled' => (bool) setting('booking_terms_enabled'), 'terms' => setting('booking_terms', ''), 'depositRequired' => (bool) setting('booking_deposit_required')]);
    }

    public function show(Request $request, string $ref)
    {
        $a = Appointment::with('items.staff')->where('ref', $ref)->firstOrFail();
        abort_unless($request->query('t') && hash_equals($a->token, (string) $request->query('t')), 404);

        return view('booking.show', ['a' => $a, 'token' => $a->token, 'cancelHours' => (int) setting('booking_cancel_hours', 12)]);
    }

    public function cancel(Request $request, string $ref, AppointmentService $svc)
    {
        $a = Appointment::where('ref', $ref)->firstOrFail();
        abort_unless(hash_equals($a->token, (string) $request->input('t')), 404);
        try {
            $svc->cancelByToken($a->token);
        } catch (\App\Exceptions\ApiException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect('/book/'.$a->ref.'?t='.$a->token)->with('status', 'Your booking was cancelled.');
    }
}
