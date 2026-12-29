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

class ProductResource extends Resource
{
    public function model(): string { return Product::class; }
    public function title(): string { return 'Products'; }
    public function singular(): string { return 'Product'; }
    public function perm(): string { return 'inventory.manage'; }
    public function search(): array { return ['name', 'sku', 'barcode']; }
    public function with(): array { return ['category', 'supplier']; }
    public function order(Builder $q): Builder { return $q->orderBy('name'); }
    public function help(): ?string { return 'Retail products are sold at the till. Consumables (oils, gels, linen) are used up by treatments: link them to a service under Services > Products used and stock goes down by itself when the treatment is paid. Use the Inventory page to receive goods and count stock.'; }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Product'], ['key' => 'kind', 'label' => 'Kind', 'type' => 'badge'], ['key' => 'price_cents', 'label' => 'Price', 'type' => 'money'],
            ['key' => 'cost_cents', 'label' => 'Cost', 'type' => 'money'], ['key' => 'stock_qty', 'label' => 'In stock', 'type' => 'stock'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool'],
        ];
    }

    public function fields(?Model $m): array
    {
        $f = [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => ['retail' => 'Retail (sold at the till)', 'consumable' => 'Consumable (used in treatments)', 'both' => 'Both'], 'default' => 'retail', 'rules' => 'required|in:retail,consumable,both'],
            ['name' => 'category_id', 'label' => 'Till category (retail)', 'type' => 'relation', 'model' => ServiceCategory::class, 'where' => ['kind' => 'retail'], 'nullable' => true, 'rules' => 'nullable|exists:service_categories,id'],
            ['name' => 'supplier_id', 'label' => 'Supplier', 'type' => 'relation', 'model' => Supplier::class, 'nullable' => true, 'rules' => 'nullable|exists:suppliers,id'],
            ['name' => 'sku', 'label' => 'SKU', 'type' => 'text', 'rules' => 'nullable|string|max:40|unique:products,sku'.($m ? ','.$m->id : '')],
            ['name' => 'barcode', 'label' => 'Barcode', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'unit', 'label' => 'Unit (pc, ml, g, bottle...)', 'type' => 'text', 'default' => 'pc', 'rules' => 'required|string|max:12'],
            ['name' => 'pack_size', 'label' => 'Units in one pack you buy (e.g. 500 for a 500 ml bottle)', 'type' => 'number', 'step' => '0.001', 'rules' => 'nullable|numeric|min:0', 'help' => 'Lets the yield report say how many treatments one bottle gives.'],
            ['name' => 'price', 'label' => 'Selling price', 'type' => 'money', 'column' => 'price_cents', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'cost', 'label' => 'Cost per unit', 'type' => 'money', 'column' => 'cost_cents', 'rules' => 'nullable|numeric|min:0'],
        ];
        if (! $m) {
            $f[] = ['name' => 'opening_stock', 'label' => 'Opening stock', 'type' => 'number', 'step' => '0.001', 'virtual' => true, 'default' => 0, 'rules' => 'nullable|numeric|min:0'];
        }
        $f = array_merge($f, [
            ['name' => 'reorder_level', 'label' => 'Reorder when stock falls to', 'type' => 'number', 'step' => '0.001', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'reorder_qty', 'label' => 'Usual reorder quantity', 'type' => 'number', 'step' => '0.001', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'location', 'label' => 'Shelf or store room', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
            ['name' => 'commission_type', 'label' => 'Sales commission', 'type' => 'select', 'options' => ['' => 'Use the seller\'s product rate', 'percent' => 'Percent', 'fixed' => 'Fixed per unit'], 'rules' => 'nullable|in:percent,fixed'],
            ['name' => 'commission_value', 'label' => 'Commission value', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'track_stock', 'label' => 'Track stock', 'type' => 'checkbox', 'default' => true],
            ['name' => 'tax_exempt', 'label' => 'No tax', 'type' => 'checkbox'],
            ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
        ]);

        return $f;
    }

    public function prepare(array $data, ?Model $m): array
    {
        foreach (['category_id', 'supplier_id', 'sku', 'barcode', 'commission_type'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] === '') {
                $data[$k] = null;
            }
        }
        if (empty($data['commission_type'])) {
            $data['commission_value'] = null;
        }
        $data['stock_qty'] = $m?->stock_qty ?? 0;

        return $data;
    }

    public function saved(Model $m, array $data, bool $created): void
    {
        $open = (float) ($data['opening_stock'] ?? 0);
        if ($created && $open > 0) {
            app(InventoryService::class)->move($m, $open, 'opening', 'Opening stock', (int) $m->cost_cents);
        }
    }
}
