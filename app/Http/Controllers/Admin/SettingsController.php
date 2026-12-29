<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /** key => [label, type, options|help]. Types: text, number, bool, select, time, money. */
    public static function schema(): array
    {
        return [
            'Business' => [
                'business_name' => ['Business name', 'text'], 'business_phone' => ['Phone', 'text'], 'business_email' => ['Email', 'text'], 'business_address' => ['Address (on receipts)', 'text'],
                'tax_pin' => ['Tax PIN (on receipts)', 'text'], 'currency' => ['Currency code', 'text'], 'currency_symbol' => ['Currency symbol', 'text'], 'receipt_footer' => ['Receipt footer', 'text'],
            ],
            'Tax and service charge' => [
                'tax_enabled' => ['Charge tax', 'bool'], 'tax_label' => ['Tax name', 'text'], 'tax_rate' => ['Tax rate (%)', 'number'],
                'tax_inclusive' => ['Prices already include tax', 'bool'], 'round_to_whole' => ['Round bills down to a whole currency unit', 'bool'],
                'service_charge_enabled' => ['Add a service charge', 'bool'], 'service_charge_rate' => ['Service charge (%)', 'number'],
                'service_charge_on' => ['Service charge applies to', 'select', ['services' => 'Treatments only', 'all' => 'Treatments and products']],
                'service_charge_staff_share' => ['Share of the service charge paid to the staff who served (%)', 'number'],
                'service_charge_taxable' => ['VAT applies to the service charge', 'bool'],
            ],
            'Commission and tips' => [
                'commission_default_service_rate' => ['Default commission on services (%)', 'number'], 'commission_default_product_rate' => ['Default commission on products (%)', 'number'],
                'commission_basis' => ['Commission is worked out on', 'select', ['net' => 'The price after discounts, without tax', 'gross' => 'The full list price']],
                'tips_to' => ['Tips go to', 'select', ['performers' => 'The staff who served (shared by sale value)', 'house' => 'The business']],
            ],
            'Wages and statutory deductions' => [
                'payroll_maker_checker' => ['A different person must approve each payout', 'bool'],
                'statutory_enabled' => ['Deduct PAYE, NSSF, SHIF and housing levy for staff marked as employees', 'bool'],
                'nssf_rate' => ['NSSF rate (%)', 'number'], 'nssf_lel_cents' => ['NSSF lower earnings limit (per month)', 'money'], 'nssf_uel_cents' => ['NSSF upper earnings limit (per month)', 'money'],
                'shif_rate' => ['SHIF rate (% of gross)', 'number'], 'shif_min_cents' => ['SHIF minimum (per month)', 'money'], 'ahl_rate' => ['Affordable housing levy (%)', 'number'],
                'personal_relief_cents' => ['PAYE personal relief (per month)', 'money'], 'nita_cents' => ['NITA levy per employee (per month)', 'money'],
                'paye_bands' => ['PAYE bands per month: one line each, "width,percent". The last line may be just a percent for everything above.', 'bands'],
            ],
            'Sign-in security' => [
                'idle_lock_minutes' => ['Sign out a screen left alone for (minutes, 0 = never)', 'number'], 'pin_max_attempts' => ['Wrong PINs from one device before it waits', 'number'],
                'pin_lock_minutes' => ['How long it waits and how long an account stays locked (minutes)', 'number'], 'admin_ip_allowlist' => ['Back office only from these IPs or ranges (comma separated, empty = anywhere)', 'text'],
            ],
            'Product usage on treatments' => [
                'usage_confirm_required' => ['The therapist must confirm the products used before a treatment can be paid', 'bool'],
                'usage_variance_alert_percent' => ['Flag usage that differs from the standard by more than (%)', 'number'],
            ],
            'Messages and notifications' => [
                'comms_country_code' => ['Country code for local numbers (no +)', 'text'], 'comms_notify_staff_booking' => ['Tell therapists about their new bookings', 'bool'],
                'comms_review_link' => ['Where to send clients to leave a review (Google link)', 'text'], 'comms_review_delay_hours' => ['Thank-you message this many hours after a visit', 'number'],
                'comms_rebook_days' => ['Invite clients back after this many days (0 = off)', 'number'], 'comms_alert_manager_low_stock' => ['Message managers when stock runs low', 'bool'],
            ],
            'Devices, clocking and timers' => [
                'device_pairing_required' => ['Only paired devices may open the system', 'bool'], 'auto_clock_in' => ['Signing in with a PIN clocks the person in (no extra step)', 'bool'],
                'late_grace_minutes' => ['Not counted as late within (minutes)', 'number'], 'session_grace_minutes' => ['Treatment overrun allowed before it is flagged (minutes)', 'number'],
            ],
            'Leaderboard and feedback' => [
                'leaderboard_staff_can_see' => ['Staff can see the leaderboard', 'bool'], 'leaderboard_show_earnings' => ['Show money amounts on the leaderboard (off shows ranks and treatments only)', 'bool'],
                'feedback_enabled' => ['Customers can rate their visit from a link', 'bool'], 'feedback_low_rating' => ['Alert the managers at this rating or below (out of 5)', 'number'], 'feedback_link_days' => ['The feedback link works for (days)', 'number'],
                'po_approval_threshold_cents' => ['Purchase orders above this amount need an approver (0 = never)', 'money'],
            ],
            'Till, shifts and clock' => [
                'require_clock_in' => ['Staff must clock in before they can sign in to the till (not owners and managers)', 'bool'],
                'require_till_shift' => ['A till shift is needed to take payments', 'bool'], 'till_auto_open' => ['Open the shift automatically with the first payment', 'bool'],
            ],
            'Appointments and online booking' => [
                'booking_online_enabled' => ['Online booking is open', 'bool'], 'booking_auto_confirm' => ['Confirm online bookings automatically', 'bool'],
                'booking_open_time' => ['Opening time', 'time'], 'booking_close_time' => ['Closing time', 'time'], 'booking_slot_minutes' => ['Start times every (minutes)', 'number'],
                'booking_lead_hours' => ['Earliest booking, hours from now', 'number'], 'booking_max_days_ahead' => ['Furthest booking, days ahead', 'number'],
                'booking_buffer_minutes' => ['Clean-up time when a service has none (minutes)', 'number'], 'booking_allow_any_staff' => ['Let clients choose "any available therapist"', 'bool'],
                'booking_deposit_percent' => ['Deposit for online bookings (% of the price, if the service has no fixed deposit)', 'number'],
                'booking_cancel_hours' => ['Free cancellation until (hours before)', 'number'], 'booking_notify_email' => ['Email confirmations and reminders', 'bool'],
                'booking_notify_sms' => ['SMS confirmations and reminders (needs Africa\'s Talking keys in .env)', 'bool'], 'booking_reminder_hours' => ['Send the reminder (hours before, 0 = never)', 'number'],
            ],
        ];
    }

    public function index()
    {
        return view('admin.settings', ['schema' => self::schema()]);
    }

    public function save(Request $request)
    {
        $out = [];
        foreach (self::schema() as $fields) {
            foreach ($fields as $key => $def) {
                $type = $def[1];
                if ($type === 'bool') {
                    $out[$key] = $request->boolean($key);
                } elseif ($type === 'money' && $request->has($key)) {
                    $out[$key] = Money::toCents($request->input($key));
                } elseif ($type === 'bands' && $request->has($key)) {
                    $bands = [];
                    foreach (preg_split('/\R+/', trim((string) $request->input($key))) as $line) {
                        $parts = array_map('trim', explode(',', $line));
                        if (count($parts) === 1 && is_numeric($parts[0])) {
                            $bands[] = [null, (float) $parts[0]];
                        } elseif (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                            $bands[] = [Money::toCents($parts[0]), (float) $parts[1]];
                        }
                    }
                    if ($bands) {
                        $out[$key] = $bands;
                    }
                } elseif ($request->has($key)) {
                    $v = $request->input($key);
                    $out[$key] = $type === 'number' ? (float) $v : (string) $v;
                    if ($type === 'select' && ! array_key_exists($v, $def[2])) {
                        unset($out[$key]);
                    }
                }
            }
        }
        foreach (['booking_slot_minutes', 'booking_lead_hours', 'booking_max_days_ahead', 'booking_buffer_minutes', 'booking_cancel_hours', 'booking_reminder_hours'] as $k) {
            if (isset($out[$k])) {
                $out[$k] = (int) $out[$k];
            }
        }
        Settings::setMany($out);
        AuditLogger::log('settings_saved');

        return back()->with('status', 'Settings saved.');
    }
}
