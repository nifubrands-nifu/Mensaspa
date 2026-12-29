<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Services\Comms\CommsService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Buying stock: reorder suggestions, purchase orders (draft, approval, sent), receiving against an order or without one,
 * supplier bills and the payments that clear them. Receiving moves stock up through InventoryService, which also keeps the
 * moving-average cost that the yield and margin reports use.
 */
class PurchasingService
{
    public function __construct(private InventoryService $inventory, private CommsService $comms) {}

    private function number(string $prefix, string $table): string
    {
        $n = DB::table($table)->count() + 1;
        do {
            $num = $prefix.'-'.now()->format('ym').'-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (DB::table($table)->where('number', $num)->exists());

        return $num;
    }

    public function total(array $lines): array
    {
        $sub = 0;
        $tax = 0;
        foreach ($lines as $l) {
            $line = (int) round(((float) $l['qty']) * (int) $l['unit_cost_cents']);
            $sub += $line;
            $tax += (int) round($line * ((float) ($l['tax_rate'] ?? 0)) / 100);
        }

        return ['subtotal_cents' => $sub, 'tax_cents' => $tax, 'total_cents' => $sub + $tax];
    }

    /** Create or replace the lines of a draft order. $lines: [{product_id, qty, unit_cost (major units), tax_rate}] */
    public function save(?PurchaseOrder $po, array $d, array $lines, Staff $by): PurchaseOrder
    {
        $clean = [];
        foreach ($lines as $l) {
            if (empty($l['product_id']) || (float) ($l['qty'] ?? 0) <= 0) {
                continue;
            }
            $clean[] = ['product_id' => (int) $l['product_id'], 'qty' => round((float) $l['qty'], 3), 'unit_cost_cents' => Money::toCents($l['unit_cost'] ?? 0), 'tax_rate' => (float) ($l['tax_rate'] ?? 0)];
        }
        if (! $clean) {
            throw new ApiException('Add at least one product with a quantity.', 'NO_LINES');
        }
        if ($po && $po->status !== 'draft') {
            throw new ApiException('Only a draft order can be edited.', 'PO_STATE');
        }

        return DB::transaction(function () use ($po, $d, $clean, $by) {
            $tot = $this->total($clean);
            $po ??= new PurchaseOrder(['number' => $this->number('PO', 'purchase_orders'), 'status' => 'draft', 'created_by' => $by->id]);
            $po->fill(['supplier_id' => $d['supplier_id'], 'ordered_on' => $d['ordered_on'] ?? today(), 'expected_on' => $d['expected_on'] ?? null, 'reference' => $d['reference'] ?? null, 'notes' => $d['notes'] ?? null] + $tot)->save();
            $po->items()->delete();
            foreach ($clean as $c) {
                $po->items()->create($c);
            }

            return $po;
        });
    }

    /** Over the limit it waits for an approver; under it, it is ready to send. */
    public function submit(PurchaseOrder $po, Staff $by): PurchaseOrder
    {
        if ($po->status !== 'draft') {
            throw new ApiException('This order is '.$po->status.'.', 'PO_STATE');
        }
        $limit = (int) setting('po_approval_threshold_cents', 0);
        $needs = $limit > 0 && $po->total_cents > $limit && ! $by->hasPerm('purchasing.approve');
        $po->update($needs ? ['status' => 'pending_approval'] : ['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
        AuditLogger::log('po_submitted', $po, ['status' => $po->status, 'total' => $po->total_cents], $by->id);

        return $po;
    }

    public function approve(PurchaseOrder $po, Staff $by): PurchaseOrder
    {
        if ($po->status !== 'pending_approval') {
            throw new ApiException('Nothing to approve.', 'PO_STATE');
        }
        $po->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
        AuditLogger::log('po_approved', $po, [], $by->id);

        return $po;
    }

    /** Tell the supplier by WhatsApp or SMS and mark it sent. */
    public function send(PurchaseOrder $po, Staff $by): bool
    {
        if (! in_array($po->status, ['approved', 'sent'], true)) {
            throw new ApiException('Approve the order before sending it.', 'PO_STATE');
        }
        $po->load('supplier', 'items.product');
        $items = $po->items->map(fn ($i) => rtrim(rtrim(number_format($i->qty, 3), '0'), '.').' '.$i->product?->unit.' '.$i->product?->name)->implode(', ');
        $phone = $po->supplier->whatsapp ?: $po->supplier->phone;
        $sent = $phone ? $this->comms->toPhone('po_sent', 'supplier', $phone, ['supplier' => $po->supplier->name, 'number' => $po->number, 'items' => $items, 'total' => money($po->total_cents), 'expected' => $po->expected_on?->format('D j M') ?: 'as soon as possible'], null, ['purchase_order_id' => $po->id]) : false;
        $po->update(['status' => $po->status === 'approved' ? 'sent' : $po->status, 'sent_at' => now()]);
        AuditLogger::log('po_sent', $po, ['messaged' => $sent], $by->id);

        return $sent;
    }

    public function cancel(PurchaseOrder $po, Staff $by): void
    {
        if (in_array($po->status, ['received', 'cancelled'], true) || $po->receipts()->exists()) {
            throw new ApiException('An order that has goods received against it cannot be cancelled. Close it by receiving what is left, or leave it.', 'PO_STATE');
        }
        $po->update(['status' => 'cancelled']);
        AuditLogger::log('po_cancelled', $po, [], $by->id);
    }

    /**
     * Goods arrive. $lines: [{po_item_id|product_id, qty, unit_cost}] (cost in major units, what the invoice says).
     * Works against a purchase order or, with $po null, as a direct receipt from a supplier.
     */
    public function receive(?PurchaseOrder $po, int $supplierId, array $lines, array $d, Staff $by): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $supplierId, $lines, $d, $by) {
            if ($po) {
                $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
                if (! $po->isOpen()) {
                    throw new ApiException('This order is '.$po->status.' and cannot receive goods.', 'PO_STATE');
                }
            }
            $grn = GoodsReceipt::create([
                'number' => $this->number('GRN', 'goods_receipts'), 'purchase_order_id' => $po?->id, 'supplier_id' => $supplierId, 'delivery_note' => $d['delivery_note'] ?? null,
                'invoice_no' => $d['invoice_no'] ?? null, 'received_on' => $d['received_on'] ?? today(), 'notes' => $d['notes'] ?? null, 'received_by' => $by->id,
            ]);
            $total = 0;
            $taxTotal = 0;
            $n = 0;
            foreach ($lines as $l) {
                $qty = round((float) ($l['qty'] ?? 0), 3);
                if ($qty <= 0) {
                    continue;
                }
                $item = ! empty($l['po_item_id']) && $po ? PurchaseOrderItem::where('purchase_order_id', $po->id)->lockForUpdate()->findOrFail($l['po_item_id']) : null;
                $product = Product::withTrashed()->findOrFail($item?->product_id ?? $l['product_id']);
                if ($item && $qty > $item->outstanding() * 1.1 + 0.0005) {
                    throw new ApiException('You are receiving more '.$product->name.' than is outstanding on the order ('.$item->outstanding().').', 'OVER_RECEIVE');
                }
                $cost = isset($l['unit_cost']) && $l['unit_cost'] !== '' ? Money::toCents($l['unit_cost']) : (int) ($item?->unit_cost_cents ?? $product->cost_cents);
                $grn->items()->create(['product_id' => $product->id, 'qty' => $qty, 'unit_cost_cents' => $cost]);
                if ($product->track_stock) {
                    $this->inventory->receive($product, $qty, $cost, $supplierId, $grn->number.($grn->invoice_no ? ' · inv '.$grn->invoice_no : ''));
                }
                $line = (int) round($qty * $cost);
                $total += $line;
                $taxTotal += (int) round($line * (float) ($item?->tax_rate ?? 0) / 100);
                if ($item) {
                    $item->received_qty = round($item->received_qty + $qty, 3);
                    $item->save();
                }
                $n++;
            }
            if (! $n) {
                throw new ApiException('Enter the quantity received for at least one product.', 'NO_LINES');
            }
            $grn->update(['total_cents' => $total + $taxTotal]);
            if ($po) {
                $open = $po->items()->get()->contains(fn ($i) => $i->outstanding() > 0.0005);
                $po->update(['status' => $open ? 'partial' : 'received']);
            }
            if (! empty($d['invoice_no']) || ! empty($d['create_bill'])) {
                $sup = Supplier::find($supplierId);
                SupplierBill::create([
                    'supplier_id' => $supplierId, 'purchase_order_id' => $po?->id, 'goods_receipt_id' => $grn->id, 'number' => $d['invoice_no'] ?: $grn->number, 'bill_date' => $d['received_on'] ?? today(),
                    'due_date' => now()->addDays((int) ($sup?->payment_terms_days ?? 0))->toDateString(), 'amount_cents' => $total + $taxTotal, 'status' => 'open',
                ]);
            }
            AuditLogger::log('goods_received', $grn, ['total' => $grn->total_cents, 'po' => $po?->number], $by->id);

            return $grn;
        });
    }

    public function payBill(SupplierBill $bill, int $cents, string $method, ?string $ref, Staff $by): SupplierPayment
    {
        return DB::transaction(function () use ($bill, $cents, $method, $ref, $by) {
            $b = SupplierBill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($cents <= 0 || $cents > $b->balanceCents()) {
                throw new ApiException('Pay between 0.01 and '.money($b->balanceCents()).'.', 'AMOUNT');
            }
            $p = SupplierPayment::create(['supplier_bill_id' => $b->id, 'supplier_id' => $b->supplier_id, 'amount_cents' => $cents, 'method' => $method, 'reference' => $ref, 'paid_on' => today(), 'paid_by' => $by->id]);
            $b->paid_cents = (int) $b->paid_cents + $cents;
            $b->status = $b->balanceCents() === 0 ? 'paid' : 'partial';
            $b->save();
            AuditLogger::log('supplier_paid', $b, ['amount' => $cents, 'method' => $method], $by->id);

            return $p;
        });
    }

    /** What to buy: tracked products at or below their reorder level, less what is already on order, grouped by supplier. */
    public function suggestions(): array
    {
        $onOrder = PurchaseOrderItem::whereHas('order', fn ($q) => $q->whereIn('status', ['pending_approval', 'approved', 'sent', 'partial']))->get()->groupBy('product_id')->map(fn ($g) => $g->sum(fn ($i) => $i->outstanding()));
        $out = [];
        foreach ($this->inventory->lowStock() as $p) {
            $incoming = (float) ($onOrder[$p->id] ?? 0);
            $target = $p->reorder_qty > 0 ? $p->reorder_qty : max($p->reorder_level * 2 - $p->stock_qty, $p->reorder_level);
            $qty = round(max(0, $target - $incoming), 3);
            if ($qty > 0 || $incoming == 0) {
                $out[$p->supplier_id ?: 0][] = ['product' => $p, 'qty' => $qty ?: $target, 'incoming' => $incoming];
            }
        }

        return $out;
    }
}
