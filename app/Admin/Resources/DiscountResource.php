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

class DiscountResource extends Resource
{
    public function model(): string { return Discount::class; }
    public function title(): string { return 'Discount presets'; }
    public function singular(): string { return 'Discount'; }
    public function perm(): string { return 'services.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('name'); }
    public function help(): ?string { return 'Quick discounts the receptionist can pick at the till (staff, first visit, promo). Giving one needs the "Give discounts" permission and the reason is saved.'; }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Name'], ['key' => 'type', 'label' => 'Type', 'type' => 'badge'], ['key' => 'value', 'label' => 'Value'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80'],
            ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['percent' => 'Percent off', 'fixed' => 'Amount off'], 'default' => 'percent', 'rules' => 'required|in:percent,fixed'],
            ['name' => 'value', 'label' => 'Value (percent, or amount)', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:0.01'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ];
    }
}
