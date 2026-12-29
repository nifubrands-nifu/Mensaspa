<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Services\PurchasingService;
use App\Support\Money;
use Illuminate\Http\Request;

class PurchasingController extends Controller
{
    public function __construct(private PurchasingService $svc) {}

    private function fail(ApiException $e)
    {
        return back()->withErrors(['po' => $e->getMessage()])->withInput();
    }

    public function index(Request $request)
    {
        $q = PurchaseOrder::with('supplier')->latest('id');
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('supplier')) {
            $q->where('supplier_id', $request->integer('supplier'));
        }

        return view('admin.purchasing.index', ['orders' => $q->paginate(30)->withQueryString(), 'suppliers' => Supplier::orderBy('name')->get(), 'open' => PurchaseOrder::whereIn('status', ['approved', 'sent', 'partial'])->sum('total_cents'),
            'owing' => SupplierBill::whereIn('status', ['open', 'partial'])->get()->sum(fn ($b) => $b->balanceCents()), 'waiting' => PurchaseOrder::where('status', 'pending_approval')->count()]);
    }

    public function create(Request $request)
    {
        $po = new PurchaseOrder(['ordered_on' => today(), 'supplier_id' => $request->integer('supplier') ?: null]);
        $lines = collect();
        if ($request->filled('p')) {   // from the reorder page: ?p[ID]=qty
            foreach ((array) $request->input('p') as $pid => $qty) {
                $prod = Product::find($pid);
                if ($prod && (float) $qty > 0) {
                    $lines->push(['product_id' => $prod->id, 'qty' => (float) $qty, 'unit_cost' => $prod->cost_cents / 100, 'tax_rate' => 0]);
                }
            }
        }

        return view('admin.purchasing.form', ['po' => $po, 'lines' => $lines, 'suppliers' => Supplier::where('active', true)->orderBy('name')->get(), 'products' => Product::where('active', true)->orderBy('name')->get()]);
    }

    public function edit(PurchaseOrder $po)
    {
        abort_unless($po->status === 'draft', 403, 'Only a draft can be edited.');

        return view('admin.purchasing.form', ['po' => $po, 'lines' => $po->items->map(fn ($i) => ['product_id' => $i->product_id, 'qty' => $i->qty, 'unit_cost' => $i->unit_cost_cents / 100, 'tax_rate' => $i->tax_rate]), 'suppliers' => Supplier::where('active', true)->orderBy('name')->get(), 'products' => Product::where('active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->persist($request, null);
    }

    public function update(Request $request, PurchaseOrder $po)
    {
        return $this->persist($request, $po);
    }

    private function persist(Request $request, ?PurchaseOrder $po)
    {
        $d = $request->validate(['supplier_id' => 'required|exists:suppliers,id', 'ordered_on' => 'required|date', 'expected_on' => 'nullable|date', 'reference' => 'nullable|string|max:60', 'notes' => 'nullable|string|max:500', 'lines' => 'required|array']);
        try {
            $po = $this->svc->save($po, $d, $d['lines'], $request->user());
            if ($request->input('action') === 'submit') {
                $po = $this->svc->submit($po, $request->user());
            }
        } catch (ApiException $e) {
            return $this->fail($e);
        }

        return redirect()->route('admin.purchasing.show', $po)->with('status', $po->status === 'draft' ? 'Draft saved.' : ($po->status === 'pending_approval' ? 'Saved. It waits for approval because of the amount.' : 'Order ready to send.'));
    }

    public function show(PurchaseOrder $po)
    {
        $po->load('supplier', 'items.product', 'receipts.items.product', 'creator');

        return view('admin.purchasing.show', ['po' => $po]);
    }

    public function act(Request $request, PurchaseOrder $po, string $action)
    {
        $u = $request->user();
        try {
            switch ($action) {
                case 'submit': $this->svc->submit($po, $u); $m = 'Submitted.'; break;
                case 'approve': abort_unless($u->hasPerm('purchasing.approve'), 403); $this->svc->approve($po, $u); $m = 'Approved.'; break;
                case 'send': $sent = $this->svc->send($po, $u); $m = $sent ? 'Marked sent and the supplier was messaged.' : 'Marked as sent. No message went out: add the supplier\'s WhatsApp or phone number and connect messaging.'; break;
                case 'cancel': $this->svc->cancel($po, $u); $m = 'Cancelled.'; break;
                default: abort(404);
            }
        } catch (ApiException $e) {
            return $this->fail($e);
        }

        return back()->with('status', $m);
    }

    public function print(PurchaseOrder $po)
    {
        return view('admin.purchasing.print', ['po' => $po->load('supplier', 'items.product')]);
    }

    public function receive(Request $request, PurchaseOrder $po)
    {
        $d = $request->validate(['lines' => 'required|array', 'delivery_note' => 'nullable|string|max:60', 'invoice_no' => 'nullable|string|max:60', 'received_on' => 'nullable|date', 'create_bill' => 'nullable']);
        try {
            $grn = $this->svc->receive($po, $po->supplier_id, $d['lines'], $d + ['create_bill' => $request->boolean('create_bill')], $request->user());
        } catch (ApiException $e) {
            return $this->fail($e);
        }

        return redirect()->route('admin.purchasing.show', $po)->with('status', 'Received as '.$grn->number.'. Stock and cost are updated.');
    }

    public function direct()
    {
        return view('admin.purchasing.direct', ['suppliers' => Supplier::where('active', true)->orderBy('name')->get(), 'products' => Product::where('active', true)->orderBy('name')->get()]);
    }

    public function saveDirect(Request $request)
    {
        $d = $request->validate(['supplier_id' => 'required|exists:suppliers,id', 'lines' => 'required|array', 'delivery_note' => 'nullable|string|max:60', 'invoice_no' => 'nullable|string|max:60', 'received_on' => 'nullable|date']);
        try {
            $grn = $this->svc->receive(null, (int) $d['supplier_id'], $d['lines'], $d + ['create_bill' => $request->boolean('create_bill')], $request->user());
        } catch (ApiException $e) {
            return $this->fail($e);
        }

        return redirect()->route('admin.purchasing')->with('status', 'Received as '.$grn->number.'.');
    }

    public function reorder()
    {
        return view('admin.purchasing.reorder', ['groups' => $this->svc->suggestions(), 'suppliers' => Supplier::pluck('name', 'id')]);
    }

    public function bills(Request $request)
    {
        $q = SupplierBill::with('supplier')->latest('bill_date')->latest('id');
        if ($request->input('view', 'open') === 'open') {
            $q->whereIn('status', ['open', 'partial']);
        }
        $bills = $q->paginate(40)->withQueryString();

        return view('admin.purchasing.bills', ['bills' => $bills, 'owing' => SupplierBill::whereIn('status', ['open', 'partial'])->get()->sum(fn ($b) => $b->balanceCents()), 'overdue' => SupplierBill::whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())->get()->sum(fn ($b) => $b->balanceCents()), 'view' => $request->input('view', 'open')]);
    }

    public function payBill(Request $request, SupplierBill $bill)
    {
        $d = $request->validate(['amount' => 'required|numeric|min:0.01', 'method' => 'required|in:cash,mpesa,bank,cheque', 'reference' => 'nullable|string|max:60']);
        try {
            $this->svc->payBill($bill, Money::toCents($d['amount']), $d['method'], $d['reference'] ?? null, $request->user());
        } catch (ApiException $e) {
            return $this->fail($e);
        }

        return back()->with('status', 'Payment recorded.');
    }

    public function addBill(Request $request)
    {
        $d = $request->validate(['supplier_id' => 'required|exists:suppliers,id', 'number' => 'required|string|max:60', 'bill_date' => 'required|date', 'due_date' => 'nullable|date', 'amount' => 'required|numeric|min:0.01']);
        SupplierBill::create(['supplier_id' => $d['supplier_id'], 'number' => $d['number'], 'bill_date' => $d['bill_date'], 'due_date' => $d['due_date'] ?? null, 'amount_cents' => Money::toCents($d['amount']), 'status' => 'open']);

        return back()->with('status', 'Bill added.');
    }
}
