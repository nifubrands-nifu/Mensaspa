<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['birthday' => 'date', 'last_visit_at' => 'datetime', 'marketing_opt_in' => 'boolean', 'active' => 'boolean', 'sms_opt_out' => 'boolean', 'whatsapp_opt_in' => 'boolean', 'opted_out_at' => 'datetime', 'last_inbound_at' => 'datetime', 'loyalty_enrolled_at' => 'datetime', 'wallet_otp_expires_at' => 'datetime', 'wallet_token' => 'encrypted'];
    }

    public function giftCardsReceived()
    {
        return $this->hasMany(GiftCard::class, 'recipient_customer_id');
    }

    public function giftCardsPurchased()
    {
        return $this->hasMany(GiftCard::class, 'buyer_customer_id');
    }

    public function walletUrl(): ?string
    {
        return $this->wallet_token ? url('/wallet/'.$this->wallet_token) : null;
    }

    public function tier()
    {
        return $this->belongsTo(LoyaltyTier::class, 'loyalty_tier_id');
    }

    public function preferredStaff()
    {
        return $this->belongsTo(Staff::class, 'preferred_staff_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class)->latest('id');
    }

    /** Digits only, so 0712 345 678, +254712345678 and 254712345678 find the same person. */
    public static function normalizePhone(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0')) {
            $d = '254'.substr($d, 1);
        }

        return $d;
    }

    public function toLite(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'card_number' => $this->card_number,
            'points' => (int) $this->points_balance,
            'tier' => $this->tier?->name,
            'tier_discount' => $this->tier?->discount_percent,
            'visits' => (int) $this->visits,
            'notes' => $this->notes,
            'birthday' => $this->birthday?->format('Y-m-d'),
            'last_visit' => $this->last_visit_at?->diffForHumans(),
        ];
    }
}
