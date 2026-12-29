<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Services\AuditLogger;
use App\Services\LoyaltyService;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function index()
    {
        $liability = (int) Customer::sum('points_balance');
        $svc = app(LoyaltyService::class);

        return view('admin.loyalty', [
            'tiers' => LoyaltyTier::orderBy('min_lifetime_spend_cents')->get(), 'liability' => $liability, 'liabilityCents' => $liability * $svc->pointValueCents(),
            'members' => Customer::count(), 'recent' => LoyaltyTransaction::with('customer')->latest('id')->limit(25)->get(),
            'top' => Customer::orderByDesc('points_balance')->limit(8)->get(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $d = $request->validate([
            'loyalty_enabled' => 'nullable', 'loyalty_earn_per' => 'required|numeric|min:1', 'loyalty_earn_points' => 'required|integer|min:1',
            'loyalty_redeem_value' => 'required|numeric|min:0.01', 'loyalty_min_redeem' => 'required|integer|min:0',
            'loyalty_signup_bonus' => 'required|integer|min:0', 'loyalty_birthday_bonus' => 'required|integer|min:0',
        ]);
        Settings::setMany([
            'loyalty_enabled' => $request->boolean('loyalty_enabled'), 'loyalty_earn_per' => Money::toCents($d['loyalty_earn_per']), 'loyalty_earn_points' => (int) $d['loyalty_earn_points'],
            'loyalty_redeem_value' => Money::toCents($d['loyalty_redeem_value']), 'loyalty_min_redeem' => (int) $d['loyalty_min_redeem'],
            'loyalty_signup_bonus' => (int) $d['loyalty_signup_bonus'], 'loyalty_birthday_bonus' => (int) $d['loyalty_birthday_bonus'],
            'loyalty_earn_on_redeemed' => $request->boolean('loyalty_earn_on_redeemed'),
        ]);
        AuditLogger::log('loyalty_settings_saved');

        return back()->with('status', 'Loyalty settings saved.');
    }

    /** Give or take points by hand (goodwill, correction). Always with a reason. */
    public function adjust(Request $request, LoyaltyService $svc)
    {
        $d = $request->validate(['customer' => 'required|string', 'points' => 'required|integer|not_in:0', 'note' => 'required|string|max:200']);
        $c = Customer::where('card_number', $d['customer'])->orWhere('phone', $d['customer'])->orWhere('email', $d['customer'])->first();
        if (! $c) {
            return back()->withErrors(['customer' => 'No client found with that card number, phone or email.'])->withInput();
        }
        if ($d['points'] < 0 && -$d['points'] > $c->points_balance) {
            return back()->withErrors(['points' => $c->name.' has only '.$c->points_balance.' points.'])->withInput();
        }
        $svc->record($c, 'adjust', (int) $d['points'], null, $d['note'], $request->user()->id);
        AuditLogger::log('loyalty_adjusted', $c, ['points' => $d['points'], 'note' => $d['note']]);

        return back()->with('status', $c->name.' now has '.($c->points_balance + $d['points']).' points.');
    }
}
