<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SupplierResource extends Resource
{
    public function model(): string { return Supplier::class; }
    public function title(): string { return 'Suppliers'; }
    public function singular(): string { return 'Supplier'; }
    public function perm(): string { return 'inventory.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('name'); }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Supplier'], ['key' => 'contact', 'label' => 'Contact'], ['key' => 'phone', 'label' => 'Phone'], ['key' => 'email', 'label' => 'Email'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['name' => 'contact', 'label' => 'Contact person', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'rules' => 'nullable|string|max:30'],
            ['name' => 'whatsapp', 'label' => 'WhatsApp number (purchase orders are sent here)', 'type' => 'tel', 'rules' => 'nullable|string|max:30'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
            ['name' => 'kra_pin', 'label' => 'KRA PIN', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
            ['name' => 'payment_terms_days', 'label' => 'Payment terms (days to pay a bill)', 'type' => 'number', 'default' => 0, 'rules' => 'nullable|integer|min:0|max:365'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ];
    }
}
