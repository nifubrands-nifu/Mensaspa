<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Spa inventory: retail products that are sold at the till, and consumables (oils, linen, gels) used up by treatments.
 * Not a warehouse system: one stock location, moving-average cost, simple reorder alerts.
 */
class InventoryService
{
    public function move(Product $product, float $qty, string $type, ?string $note = null, ?int $unitCostCents = null, ?string $refType = null, ?int $refId = null, ?int $supplierId = null): StockMovement
    {
        return DB::transaction(function () use ($product, $qty, $type, $note, $unitCostCents, $refType, $refId, $supplierId) {
            $p = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->first();
            $new = round((float) $p->stock_qty + $qty, 3);
            if ($type === 'adjustment' && $new < 0) {
                throw new ApiException('Stock cannot go below zero.', 'STOCK_NEGATIVE');
            }
            $p->stock_qty = $new;
            $p->save();

            return StockMovement::create([
                'product_id' => $p->id, 'type' => $type, 'qty' => $qty, 'unit_cost_cents' => $unitCostCents ?? (int) $p->cost_cents,
                'balance_after' => $new, 'ref_type' => $refType, 'ref_id' => $refId, 'note' => $note,
                'supplier_id' => $supplierId, 'staff_id' => auth()->id(),
            ]);
        });
    }

    /** Goods in: moves stock up and updates the moving-average cost. */
    public function receive(Product $product, float $qty, int $unitCostCents, ?int $supplierId = null, ?string $note = null): StockMovement
    {
        if ($qty <= 0) {
            throw new ApiException('Enter a quantity above zero.', 'QTY');
        }
        return DB::transaction(function () use ($product, $qty, $unitCostCents, $supplierId, $note) {
            $p = Product::whereKey($product->id)->lockForUpdate()->first();
            $oldQty = max(0.0, (float) $p->stock_qty);
            $avg = $oldQty + $qty > 0 ? (int) round((($oldQty * (int) $p->cost_cents) + ($qty * $unitCostCents)) / ($oldQty + $qty)) : $unitCostCents;
            $p->cost_cents = $unitCostCents > 0 ? $avg : $p->cost_cents;
            $p->save();

            return $this->move($p, $qty, 'purchase', $note, $unitCostCents, null, null, $supplierId);
        });
    }

    /** Count: set the shelf quantity to what was counted. */
    public function count(Product $product, float $counted, ?string $note = null): ?StockMovement
    {
        $diff = round($counted - (float) $product->stock_qty, 3);
        if ($diff == 0.0) {
            return null;
        }

        return $this->move($product, $diff, 'adjustment', $note ?: 'Stock count');
    }

    /**
     * When an order is paid: retail lines leave the shelf, and each treatment takes off the products the therapist recorded
     * (or the standard recipe for a line that never had any recorded). Safe to call twice.
     */
    public function consumeForOrder(Order $order): void
    {
        $order->loadMissing('items');
        DB::transaction(function () use ($order) {
            foreach ($order->items as $it) {
                if ($it->type === 'product' && $it->product_id) {
                    $p = Product::withTrashed()->find($it->product_id);
                    $done = StockMovement::where('ref_type', 'order')->where('ref_id', $order->id)->where('product_id', $it->product_id)->where('type', 'sale')->exists();
                    if ($p && $p->track_stock && ! $done) {
                        $this->move($p, -1 * (int) $it->qty, 'sale', 'Order '.$order->number, null, 'order', $order->id);
                    }
                    continue;
                }
                if ($it->type !== 'service') {
                    continue;
                }
                $usages = $it->usages()->whereNull('posted_at')->with('product')->get();
                foreach ($usages as $u) {
                    $p = $u->product;
                    if ($p && $p->track_stock && $u->actual_qty > 0) {
                        $this->move($p, -1 * (float) $u->actual_qty, 'usage', ($it->name).' · '.$order->number.($u->extra ? ' (extra)' : ''), (int) $u->unit_cost_cents ?: null, 'order', $order->id);
                    }
                    $u->update(['posted_at' => now(), 'unit_cost_cents' => (int) ($p?->cost_cents ?? $u->unit_cost_cents)]);
                }
            }
        });
    }

    /** Fully refunded or voided paid order: put sold retail items back. Treatment consumables are not returned (they were used). */
    public function returnRetail(Order $order): void
    {
        $order->loadMissing('items');
        DB::transaction(function () use ($order) {
            foreach ($order->items as $it) {
                if ($it->type === 'product' && $it->product_id) {
                    $p = Product::withTrashed()->find($it->product_id);
                    $sold = StockMovement::where('ref_type', 'order')->where('ref_id', $order->id)->where('product_id', $it->product_id)->where('type', 'sale')->exists();
                    $back = StockMovement::where('ref_type', 'order_return')->where('ref_id', $order->id)->where('product_id', $it->product_id)->exists();
                    if ($p && $p->track_stock && $sold && ! $back) {
                        $this->move($p, (int) $it->qty, 'return', 'Refund '.$order->number, null, 'order_return', $order->id);
                    }
                }
            }
        });
    }

    public function lowStock()
    {
        return Product::where('active', true)->where('track_stock', true)->where('reorder_level', '>', 0)
            ->whereColumn('stock_qty', '<=', 'reorder_level')->orderBy('name')->get();
    }

    public function valuationCents(): int
    {
        return (int) Product::where('track_stock', true)->where('stock_qty', '>', 0)->get()->sum(fn ($p) => (int) round($p->stock_qty * $p->cost_cents));
    }
}
