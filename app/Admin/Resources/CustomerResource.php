<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LoyaltyTier;
use App\Models\Product;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use App\Services\ShiftService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomerResource extends Resource
{
    public function model(): string { return Customer::class; }
    public function title(): string { return 'Clients'; }
    public function singular(): string { return 'Client'; }
    public function perm(): string { return 'customers.manage'; }
    public function search(): array { return ['name', 'phone', 'email', 'card_number']; }
    public function with(): array { return ['tier']; }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name'], ['key' => 'phone', 'label' => 'Phone'], ['key' => 'tier.name', 'label' => 'Tier'], ['key' => 'points_balance', 'label' => 'Points'],
            ['key' => 'visits', 'label' => 'Visits'], ['key' => 'lifetime_spend_cents', 'label' => 'Spent', 'type' => 'money'], ['key' => 'last_visit_at', 'label' => 'Last visit', 'type' => 'date'],
        ];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'rules' => 'nullable|string|max:30'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
            ['name' => 'birthday', 'label' => 'Birthday', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => ['' => 'Not said', 'female' => 'Female', 'male' => 'Male', 'other' => 'Other'], 'rules' => 'nullable|in:female,male,other'],
            ['name' => 'notes', 'label' => 'Health notes, allergies, preferences', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'help' => 'Shown to the therapist on the booking and at the till.'],
            ['name' => 'preferred_staff_id', 'label' => 'Preferred therapist', 'type' => 'relation', 'model' => Staff::class, 'where' => ['is_therapist' => true], 'nullable' => true, 'rules' => 'nullable|exists:staff,id'],
            ['name' => 'card_number', 'label' => 'Loyalty card number', 'type' => 'text', 'rules' => 'nullable|string|max:30|unique:customers,card_number'.($m ? ','.$m->id : ''), 'help' => 'Made automatically if left empty.'],
            ['name' => 'kra_pin', 'label' => 'KRA PIN (for invoices to a business)', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
            ['name' => 'preferred_channel', 'label' => 'How they like to be messaged', 'type' => 'select', 'options' => ['auto' => 'Automatic (WhatsApp if they use it, else SMS)', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'none' => 'Do not message'], 'default' => 'auto', 'rules' => 'nullable|in:auto,whatsapp,sms,none'],
            ['name' => 'whatsapp_opt_in', 'label' => 'Agreed to receive WhatsApp messages', 'type' => 'checkbox'],
            ['name' => 'sms_opt_out', 'label' => 'Has asked us to stop SMS', 'type' => 'checkbox'],
            ['name' => 'marketing_opt_in', 'label' => 'Agreed to receive offers', 'type' => 'checkbox'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function prepare(array $data, ?Model $m): array
    {
        if (empty($data['card_number'])) {
            $data['card_number'] = $m?->card_number ?: LoyaltyService::newCardNumber();
        }
        foreach (['birthday', 'gender', 'preferred_staff_id', 'email'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] === '') {
                $data[$k] = null;
            }
        }

        return $data;
    }

    public function saved(Model $m, array $data, bool $created): void
    {
        if ($created) {
            app(LoyaltyService::class)->signupBonus($m);
        }
    }
}
