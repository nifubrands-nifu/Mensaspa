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
use App\Models\Service;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use App\Services\ShiftService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StaffResource extends Resource
{
    public function model(): string { return Staff::class; }
    public function title(): string { return 'Staff'; }
    public function singular(): string { return 'Staff member'; }
    public function perm(): string { return 'staff.manage'; }
    public function search(): array { return ['name', 'email', 'phone']; }
    public function order(Builder $q): Builder { return $q->orderByDesc('active')->orderBy('name'); }
    public function help(): ?string { return 'Pay type decides how a person is paid: commission only, a salary, salary plus commission, or by the hour. The PIN is what they type on the till and the clock. Email and password are only for people who use the back office.'; }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name'], ['key' => 'role', 'label' => 'Role', 'type' => 'role'], ['key' => 'pay_type', 'label' => 'Pay', 'type' => 'badge'],
            ['key' => 'service_commission_rate', 'label' => 'Service %', 'type' => 'percent'], ['key' => 'is_therapist', 'label' => 'In the book', 'type' => 'bool'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool'],
        ];
    }

    public function rowLinks(): array
    {
        return [['label' => 'Schedule', 'route' => 'admin.staff.schedule'], ['label' => 'Access', 'route' => 'admin.access.person']];
    }

    public function fields(?Model $m): array
    {
        $roles = collect(\App\Models\Role::map())->map(fn ($r) => $r->name)->all();
        $pinRule = ['nullable', 'digits_between:4,8', function ($attr, $value, $fail) use ($m) {
            if ($value && Staff::withTrashed()->where('pin_index', Staff::pinIndex((string) $value))->when($m, fn ($q) => $q->where('id', '!=', $m->id))->exists()) {
                $fail('That PIN is already used by someone else.');
            }
        }];

        return [
            ['name' => 'name', 'label' => 'Full name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => $roles, 'default' => 'therapist', 'rules' => 'required|in:'.implode(',', array_keys($roles))],
            ['name' => 'job_title', 'label' => 'Job title', 'type' => 'text', 'rules' => 'nullable|string|max:80', 'help' => 'Shown to clients booking online, e.g. Senior massage therapist.'],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'rules' => 'nullable|string|max:30'],
            ['name' => 'pin', 'label' => $m ? 'New PIN (leave empty to keep)' : 'PIN (4 to 8 digits)', 'type' => 'password', 'virtual' => true, 'rules' => $pinRule, 'autocomplete' => 'off'],
            ['name' => 'email', 'label' => 'Email (back-office sign-in)', 'type' => 'email', 'rules' => 'nullable|email|max:120|unique:staff,email'.($m ? ','.$m->id : '')],
            ['name' => 'password', 'label' => $m ? 'New password (leave empty to keep)' : 'Password (back office)', 'type' => 'password', 'virtual' => true, 'rules' => 'nullable|string|min:8|max:100', 'autocomplete' => 'new-password'],
            ['name' => 'is_therapist', 'label' => 'Appears in the appointment book and can be booked', 'type' => 'checkbox', 'default' => true],
            ['name' => 'bookable_online', 'label' => 'Clients can choose them when booking online', 'type' => 'checkbox', 'default' => true],
            ['name' => 'service_ids', 'label' => 'Services they offer', 'type' => 'multi_relation', 'model' => Service::class, 'help' => 'Select every service this therapist is qualified to perform. These assignments are used for online booking, scheduling and POS.'],
            ['name' => 'color', 'label' => 'Colour in the appointment book', 'type' => 'color', 'default' => '#00B8D9', 'palette' => config('spa.tile_palette'), 'rules' => 'required|string|max:9'],
            ['name' => 'pay_type', 'label' => 'Pay type', 'type' => 'select', 'options' => ['commission' => 'Commission only', 'salary' => 'Salary only', 'salary_commission' => 'Salary plus commission', 'hourly' => 'Hourly wage'], 'default' => 'commission', 'rules' => 'required|in:commission,salary,salary_commission,hourly'],
            ['name' => 'base_salary', 'label' => 'Monthly salary', 'type' => 'money', 'column' => 'base_salary_cents', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'hourly_rate', 'label' => 'Hourly rate', 'type' => 'money', 'column' => 'hourly_rate_cents', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'service_commission_rate', 'label' => 'Default commission on services (%)', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|numeric|min:0|max:100', 'help' => 'Empty = business default. A rate on a specific service overrides this.'],
            ['name' => 'product_commission_rate', 'label' => 'Commission on retail products (%)', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|numeric|min:0|max:100'],
            ['name' => 'hired_on', 'label' => 'Start date', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'payout_method', 'label' => 'Usually paid by', 'type' => 'select', 'options' => ['' => 'Not set', 'cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank' => 'Bank'], 'rules' => 'nullable|in:cash,mpesa,bank'],
            ['name' => 'payout_account', 'label' => 'Phone or account number for payment', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
            ['name' => 'kra_pin', 'label' => 'KRA PIN', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
            ['name' => 'national_id', 'label' => 'National ID', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            ['name' => 'nssf_no', 'label' => 'NSSF number', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            ['name' => 'shif_no', 'label' => 'SHA / SHIF number', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            ['name' => 'statutory_enabled', 'label' => 'Deduct PAYE, NSSF, SHIF and housing levy in payroll (employees)', 'type' => 'checkbox'],
            ['name' => 'whatsapp_opt_in', 'label' => 'Send me work notifications on WhatsApp and SMS (new bookings, payouts)', 'type' => 'checkbox', 'default' => true],
            ['name' => 'bio', 'label' => 'Short bio (shown online)', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
            ['name' => 'active', 'label' => 'Active (can sign in and be booked)', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function prepare(array $data, ?Model $m): array
    {
        $staff = $m ?? new Staff;
        if (! empty($data['pin'])) {
            $staff->setPin((string) $data['pin']);
            $data['pin_index'] = $staff->pin_index;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        foreach (['email', 'service_commission_rate', 'product_commission_rate', 'payout_method', 'hired_on'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] === '') {
                $data[$k] = null;
            }
        }
        if (($data['role'] ?? '') === 'owner' && ! auth()->user()->hasPerm('settings.manage')) {
            abort(403, 'Only an owner can create an owner.');
        }
        unset($data['pin']);

        return $data;
    }

    public function saved(Model $m, array $data, bool $created): void
    {
        if (array_key_exists('service_ids', $data)) {
            $ids = collect($data['service_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
            $valid = Service::whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $m->services()->sync($valid);
        }
    }

    public function canDelete(Model $m): ?string
    {
        if ($m->id === auth()->id()) {
            return 'You cannot remove yourself.';
        }

        return null;   // soft-deleted: history stays
    }
}
