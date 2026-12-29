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

class ExpenseCategoryResource extends Resource
{
    public function model(): string { return ExpenseCategory::class; }
    public function title(): string { return 'Expense categories'; }
    public function singular(): string { return 'Expense category'; }
    public function perm(): string { return 'expenses.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('name'); }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Category'], ['key' => 'kind', 'label' => 'Group', 'type' => 'badge'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80'],
            ['name' => 'kind', 'label' => 'Group', 'type' => 'select', 'options' => ['operating' => 'Operating', 'stock' => 'Stock and supplies', 'utilities' => 'Utilities', 'rent' => 'Rent', 'marketing' => 'Marketing', 'other' => 'Other'], 'default' => 'operating', 'rules' => 'required'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function canDelete(Model $m): ?string
    {
        return Expense::where('category_id', $m->id)->exists() ? 'There are expenses in this category. Mark it inactive instead.' : null;
    }
}
