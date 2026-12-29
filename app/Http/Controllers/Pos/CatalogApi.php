<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;

class CatalogApi extends Controller
{
    /** The whole menu in one round trip: categories as colour tiles, their services (with duration options) and retail products. */
    public function index()
    {
        $cats = ServiceCategory::where('active', true)->orderBy('sort')->orderBy('name')->get();
        $services = Service::with('variants')->where('active', true)->orderBy('sort')->orderBy('name')->get();
        $products = Product::sellable()->orderBy('name')->get();

        return $this->ok([
            'categories' => $cats->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'color' => $c->color, 'kind' => $c->kind]),
            'services' => $services->map(fn ($s) => [
                'id' => $s->id, 'category_id' => $s->category_id, 'name' => $s->name, 'price_cents' => (int) $s->price_cents, 'duration_min' => (int) $s->duration_min,
                'addon' => (bool) $s->is_addon, 'timed' => (bool) $s->is_timed, 'ext_step' => (int) $s->extension_step_min, 'allow_ext' => (bool) $s->allow_extension, 'variants' => $s->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'duration_min' => (int) $v->duration_min, 'price_cents' => (int) $v->price_cents])->values(),
            ]),
            'products' => $products->map(fn ($p) => [
                'id' => $p->id, 'category_id' => $p->category_id, 'name' => $p->name, 'price_cents' => (int) $p->price_cents, 'stock' => $p->track_stock ? (float) $p->stock_qty : null, 'sku' => $p->sku, 'barcode' => $p->barcode,
            ]),
            'consumables' => Product::where('active', true)->whereIn('kind', ['consumable', 'both'])->orderBy('name')->get(['id', 'name', 'unit']),
            'discounts' => \App\Models\Discount::where('active', true)->orderBy('name')->get(['id', 'name', 'type', 'value']),
            'settings' => [
                'currency_symbol' => (string) setting('currency_symbol'), 'tax_label' => (string) setting('tax_label'), 'loyalty' => (bool) setting('loyalty_enabled'),
                'point_value_cents' => (int) setting('loyalty_redeem_value'), 'service_charge_enabled' => (bool) setting('service_charge_enabled'), 'usage_confirm_required' => (bool) setting('usage_confirm_required'),
                'tip_presets' => [0, 5, 10, 15],
            ],
            'me' => ['id' => auth()->id(), 'name' => auth()->user()->name, 'perms' => collect(array_keys(config('spa.permissions')))->filter(fn ($p) => auth()->user()->hasPerm($p))->values()],
        ]);
    }

    public function staff()
    {
        return $this->ok(['staff' => Staff::therapists()->orderBy('name')->get(['id', 'name', 'color', 'job_title'])]);
    }
}
