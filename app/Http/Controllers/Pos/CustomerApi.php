<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class CustomerApi extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->input('q', ''));
        $query = Customer::with('tier')->where('active', true);
        if ($q !== '') {
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($q, $digits) {
                $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%')->orWhere('card_number', $q);
                if (strlen($digits) >= 4) {
                    $w->orWhere('phone', 'like', '%'.substr($digits, -9).'%');
                }
            });
        }

        return $this->ok(['customers' => $query->orderBy('name')->limit(30)->get()->map->toLite()]);
    }

    public function store(Request $r, LoyaltyService $loyalty)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:120',
            'birthday' => 'nullable|date', 'notes' => 'nullable|string|max:2000', 'marketing_opt_in' => 'nullable|boolean',
        ]);
        if (! empty($d['phone'])) {
            $digits = preg_replace('/\D+/', '', $d['phone']);
            if (strlen($digits) >= 7 && Customer::where('phone', 'like', '%'.substr($digits, -9))->exists()) {
                throw new ApiException('A client with that phone number already exists. Search for them instead.', 'DUPLICATE');
            }
        }
        $c = Customer::create($d + ['card_number' => LoyaltyService::newCardNumber(), 'source' => 'pos']);
        $loyalty->signupBonus($c);

        return $this->ok(['customer' => $c->fresh('tier')->toLite()], 201);
    }

    public function show(Customer $customer)
    {
        $customer->load('tier');
        $orders = $customer->orders()->where('status', 'paid')->latest('closed_at')->limit(8)->get()->map(fn ($o) => ['number' => $o->number, 'date' => $o->closed_at->format('d M Y'), 'total_cents' => (int) $o->total_cents, 'id' => $o->id]);
        $next = $customer->appointments()->active()->where('starts_at', '>=', now())->orderBy('starts_at')->limit(3)->get()->map(fn ($a) => ['id' => $a->id, 'ref' => $a->ref, 'when' => $a->starts_at->format('D j M, H:i'), 'status' => $a->status]);
        $tx = $customer->loyaltyTransactions()->limit(8)->get()->map(fn ($t) => ['type' => $t->type, 'points' => $t->points, 'note' => $t->note, 'date' => $t->created_at->format('d M')]);

        return $this->ok(['customer' => $customer->toLite() + ['spend_cents' => (int) $customer->lifetime_spend_cents, 'marketing_opt_in' => (bool) $customer->marketing_opt_in],
            'orders' => $orders, 'upcoming' => $next, 'points_log' => $tx]);
    }

    public function update(Request $r, Customer $customer)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:120',
            'birthday' => 'nullable|date', 'notes' => 'nullable|string|max:2000', 'marketing_opt_in' => 'nullable|boolean',
        ]);
        $customer->update($d);

        return $this->ok(['customer' => $customer->fresh('tier')->toLite()]);
    }
}
