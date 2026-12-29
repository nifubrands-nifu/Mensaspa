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

class ExpenseResource extends Resource
{
    public function model(): string { return Expense::class; }
    public function title(): string { return 'Expenses'; }
    public function singular(): string { return 'Expense'; }
    public function perm(): string { return 'expenses.manage'; }
    public function search(): array { return ['description', 'payee', 'reference']; }
    public function with(): array { return ['category']; }
    public function order(Builder $q): Builder { return $q->orderByDesc('date')->orderByDesc('id'); }
    public function help(): ?string { return 'Tick "Paid from the till" for cash taken out of the drawer: it is recorded on your open shift so the cash count balances. Expenses from people without approval rights wait for a manager.'; }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'category.name', 'label' => 'Category'], ['key' => 'description', 'label' => 'What for'], ['key' => 'payee', 'label' => 'Paid to'],
            ['key' => 'amount_cents', 'label' => 'Amount', 'type' => 'money'], ['key' => 'method', 'label' => 'Method', 'type' => 'badge'], ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
        ];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'default' => today()->toDateString(), 'rules' => 'required|date'],
            ['name' => 'category_id', 'label' => 'Category', 'type' => 'relation', 'model' => ExpenseCategory::class, 'where' => ['active' => true], 'rules' => 'required|exists:expense_categories,id'],
            ['name' => 'description', 'label' => 'What was it for', 'type' => 'text', 'rules' => 'required|string|max:200'],
            ['name' => 'payee', 'label' => 'Paid to', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'supplier_id', 'label' => 'Supplier', 'type' => 'relation', 'model' => Supplier::class, 'nullable' => true, 'rules' => 'nullable|exists:suppliers,id'],
            ['name' => 'amount', 'label' => 'Amount', 'type' => 'money', 'column' => 'amount_cents', 'rules' => 'required|numeric|min:0.01'],
            ['name' => 'method', 'label' => 'Paid by', 'type' => 'select', 'options' => ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank' => 'Bank transfer', 'card' => 'Card', 'credit' => 'On credit (not paid yet)'], 'default' => 'cash', 'rules' => 'required|in:cash,mpesa,bank,card,credit'],
            ['name' => 'reference', 'label' => 'Receipt or transaction number', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
            ['name' => 'receipt', 'label' => 'Receipt photo', 'type' => 'file', 'column' => 'receipt_path', 'rules' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096'],
            ['name' => 'from_till', 'label' => 'Paid from the till (cash drawer)', 'type' => 'checkbox', 'virtual' => ! $m, 'help' => 'Takes the cash out of your open shift.'],
        ];
    }

    public function prepare(array $data, ?Model $m): array
    {
        $u = auth()->user();
        foreach (['supplier_id'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] === '') {
                $data[$k] = null;
            }
        }
        if (! $m) {
            $data['created_by'] = $u->id;
            $data['status'] = $u->hasPerm('expenses.approve') ? 'approved' : 'pending';
            if ($data['status'] === 'approved') {
                $data['approved_by'] = $u->id;
                $data['approved_at'] = now();
            }
        } else {
            unset($data['from_till']);
        }
        if (! empty($data['from_till']) && ($data['method'] ?? 'cash') !== 'cash') {
            abort(422, 'Only cash can be paid from the till.');
        }

        return $data;
    }

    public function saved(Model $m, array $data, bool $created): void
    {
        if ($created && ! empty($data['from_till'])) {
            $shifts = app(ShiftService::class);
            $shift = $shifts->current(auth()->user());
            if (! $shift) {
                $m->delete();
                abort(422, 'Open your till shift first to pay an expense from the drawer.');
            }
            $shifts->movement($shift, 'expense', (int) $m->amount_cents, $m->description, auth()->user());
            $m->update(['from_till' => true, 'shift_id' => $shift->id]);
        }
    }

    public function canDelete(Model $m): ?string
    {
        return $m->from_till ? 'This expense was paid from a till shift and cannot be deleted. Record a correction instead.' : null;
    }
}
