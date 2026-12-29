<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceConsumable;
use App\Models\ServiceVariant;
use App\Models\Staff;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inv) {}

    public function index(Request $request)
    {
        $q = Product::with('supplier')->where('active', true);
        if ($request->input('view') === 'low') {
            $q->where('track_stock', true)->where('reorder_level', '>', 0)->whereColumn('stock_qty', '<=', 'reorder_level');
        } elseif (in_array($request->input('view'), ['retail', 'consumable'], true)) {
            $q->whereIn('kind', [$request->input('view'), 'both']);
        }
        if ($t = trim((string) $request->input('q', ''))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('sku', 'like', "%$t%")->orWhere('barcode', 'like', "%$t%"));
        }

        return view('admin.inventory.index', [
            'products' => $q->orderBy('name')->paginate(40)->withQueryString(), 'valuation' => $this->inv->valuationCents(),
            'lowCount' => $this->inv->lowStock()->count(), 'view' => $request->input('view'), 'term' => $t,
        ]);
    }

    public function show(Product $product)
    {
        return view('admin.inventory.show', ['p' => $product->load('supplier'), 'moves' => $product->movements()->with('staff')->limit(60)->get(), 'suppliers' => Supplier::where('active', true)->orderBy('name')->get()]);
    }

    public function receive(Request $request, Product $product)
    {
        $d = $request->validate(['qty' => 'required|numeric|min:0.001', 'unit_cost' => 'required|numeric|min:0', 'supplier_id' => 'nullable|exists:suppliers,id', 'note' => 'nullable|string|max:200']);
        $this->inv->receive($product, (float) $d['qty'], Money::toCents($d['unit_cost']), $d['supplier_id'] ?? null, $d['note'] ?? null);

        return back()->with('status', 'Stock received.');
    }

    public function count(Request $request, Product $product)
    {
        $d = $request->validate(['counted' => 'required|numeric|min:0', 'note' => 'nullable|string|max:200']);
        $m = $this->inv->count($product, (float) $d['counted'], $d['note'] ?? null);

        return back()->with('status', $m ? 'Stock corrected by '.$m->qty.'.' : 'The count matches the system.');
    }

    public function adjust(Request $request, Product $product)
    {
        $d = $request->validate(['qty' => 'required|numeric', 'type' => 'required|in:damage,adjustment,usage', 'note' => 'required|string|max:200']);
        try {
            $this->inv->move($product, (float) $d['qty'] * ($d['type'] === 'adjustment' ? 1 : -1), $d['type'], $d['note']);
        } catch (ApiException $e) {
            return back()->withErrors(['stock' => $e->getMessage()]);
        }

        return back()->with('status', 'Recorded.');
    }

    // ---- service sub-pages: products used, therapists, durations ------------------------------------

    public function recipe(int $id)
    {
        $s = Service::with('consumables.product')->findOrFail($id);

        return view('admin.services.recipe', ['s' => $s, 'products' => Product::where('active', true)->whereIn('kind', ['consumable', 'both'])->orderBy('name')->get()]);
    }

    public function saveRecipe(Request $request, int $id)
    {
        $s = Service::findOrFail($id);
        $rows = collect($request->input('rows', []))->filter(fn ($r) => ! empty($r['product_id']) && (float) ($r['qty'] ?? 0) > 0);
        DB::transaction(function () use ($s, $rows) {
            $s->consumables()->delete();
            foreach ($rows->unique('product_id') as $r) {
                ServiceConsumable::create(['service_id' => $s->id, 'product_id' => $r['product_id'], 'qty' => (float) $r['qty'], 'scale_by_duration' => ! empty($r['scale'])]);
            }
        });
        AuditLogger::log('service_recipe_saved', $s);

        return back()->with('status', 'Saved. Stock goes down by these amounts each time this service is paid.');
    }

    public function serviceStaff(int $id)
    {
        $s = Service::findOrFail($id);
        $links = $s->staff()->get()->keyBy('id');

        return view('admin.services.staff', ['s' => $s, 'staff' => Staff::where('active', true)->where('is_therapist', true)->orderBy('name')->get(), 'links' => $links]);
    }

    public function saveServiceStaff(Request $request, int $id)
    {
        $s = Service::findOrFail($id);
        $sync = [];
        foreach ((array) $request->input('on', []) as $staffId => $_) {
            $row = $request->input('rows.'.$staffId, []);
            $type = $row['commission_type'] ?? null;
            $sync[(int) $staffId] = [
                'commission_type' => $type ?: null, 'commission_value' => $type && ($row['commission_value'] ?? '') !== '' ? (float) $row['commission_value'] : null,
                'price_cents' => ($row['price'] ?? '') !== '' ? Money::toCents($row['price']) : null,
            ];
        }
        $s->staff()->sync($sync);
        AuditLogger::log('service_staff_saved', $s, ['count' => count($sync)]);

        return back()->with('status', 'Saved. Who is ticked can be booked for this service; empty means everyone can.');
    }

    public function variants(int $id)
    {
        return view('admin.services.variants', ['s' => Service::findOrFail($id), 'variants' => ServiceVariant::where('service_id', $id)->orderBy('duration_min')->get()]);
    }

    public function saveVariants(Request $request, int $id)
    {
        $s = Service::findOrFail($id);
        $keep = [];
        foreach ((array) $request->input('rows', []) as $r) {
            if (empty($r['name']) || empty($r['duration_min'])) {
                continue;
            }
            $v = ! empty($r['id']) ? ServiceVariant::where('service_id', $s->id)->find($r['id']) : null;
            $data = ['service_id' => $s->id, 'name' => $r['name'], 'duration_min' => (int) $r['duration_min'], 'price_cents' => Money::toCents($r['price'] ?? 0), 'active' => true];
            $v ? $v->update($data) : $v = ServiceVariant::create($data);
            $keep[] = $v->id;
        }
        ServiceVariant::where('service_id', $s->id)->whereNotIn('id', $keep)->update(['active' => false]);

        return back()->with('status', 'Durations saved. Clients choose between them at the till and online.');
    }
}
