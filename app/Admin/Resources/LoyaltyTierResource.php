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

class LoyaltyTierResource extends Resource
{
    public function model(): string { return LoyaltyTier::class; }
    public function title(): string { return 'Loyalty tiers'; }
    public function singular(): string { return 'Loyalty tier'; }
    public function perm(): string { return 'loyalty.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('min_lifetime_spend_cents'); }
    public function help(): ?string { return 'A client reaches a tier when their lifetime spend passes the amount. A tier can earn points faster (multiplier) and give a standing discount on every visit.'; }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Tier'], ['key' => 'min_lifetime_spend_cents', 'label' => 'From lifetime spend', 'type' => 'money'], ['key' => 'earn_multiplier', 'label' => 'Points ×'], ['key' => 'discount_percent', 'label' => 'Discount', 'type' => 'percent'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:60'],
            ['name' => 'min_spend', 'label' => 'Reached at lifetime spend of', 'type' => 'money', 'column' => 'min_lifetime_spend_cents', 'rules' => 'required|numeric|min:0'],
            ['name' => 'earn_multiplier', 'label' => 'Points multiplier', 'type' => 'number', 'step' => '0.01', 'default' => 1, 'rules' => 'required|numeric|min:1|max:10'],
            ['name' => 'discount_percent', 'label' => 'Standing discount (%)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'required|numeric|min:0|max:100'],
            ['name' => 'color', 'label' => 'Colour', 'type' => 'color', 'default' => '#A58878', 'palette' => config('spa.tile_palette'), 'rules' => 'required|string|max:9'],
            ['name' => 'perks', 'label' => 'Perks (text on the card)', 'type' => 'text', 'rules' => 'nullable|string|max:200'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function saved(Model $m, array $data, bool $created): void
    {
        $loy = app(LoyaltyService::class);
        Customer::each(fn ($c) => $loy->recalcTier($c));
    }
}
