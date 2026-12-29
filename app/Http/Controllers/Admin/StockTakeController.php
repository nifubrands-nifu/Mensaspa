<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockTake;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** A stock count: freeze what the system expects, count the shelves, review the differences in money, then post them. */
class StockTakeController extends Controller
{
    public function index()
    {
        return view('admin.stocktake.index', ['takes' => StockTake::withCount('items')->with('starter')->latest('id')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:80', 'scope' => 'required|in:all,retail,consumable']);
        $take = DB::transaction(function () use ($d, $request) {
            $t = StockTake::create(['name' => $d['name'], 'scope' => $d['scope'], 'started_by' => $request->user()->id]);
            $q = Product::where('active', true)->where('track_stock', true);
            if ($d['scope'] !== 'all') {
                $q->whereIn('kind', [$d['scope'], 'both']);
            }
            foreach ($q->orderBy('name')->get() as $p) {
                $t->items()->create(['product_id' => $p->id, 'expected_qty' => $p->stock_qty, 'unit_cost_cents' => (int) $p->cost_cents]);
            }

            return $t;
        });

        return redirect()->route('admin.stocktake.show', $take);
    }

    public function show(StockTake $take)
    {
        $take->load('items.product');
        $counted = $take->items->whereNotNull('counted_qty');
        $value = (int) $counted->sum(fn ($i) => round($i->variance() * $i->unit_cost_cents));

        return view('admin.stocktake.show', ['t' => $take, 'counted' => $counted->count(), 'value' => $value, 'blind' => $take->status === 'counting' && ! request()->boolean('reveal')]);
    }

    public function save(Request $request, StockTake $take)
    {
        abort_unless($take->status === 'counting', 403);
        foreach ((array) $request->input('c', []) as $itemId => $qty) {
            $take->items()->whereKey($itemId)->update(['counted_qty' => $qty === '' || $qty === null ? null : round((float) $qty, 3)]);
        }

        return back()->with('status', 'Counts saved.');
    }

    /** Apply every counted difference as a stock adjustment tagged with this count. Products not counted are left alone. */
    public function post(Request $request, StockTake $take, InventoryService $inv)
    {
        abort_unless($take->status === 'counting', 403);
        $n = 0;
        DB::transaction(function () use ($take, $inv, $request, &$n) {
            foreach ($take->items()->with('product')->whereNotNull('counted_qty')->get() as $i) {
                // the shelf may have moved since the count started: adjust by the difference found, against what the system says now
                $diff = round($i->counted_qty - $i->expected_qty, 3);
                if ($diff != 0.0 && $i->product) {
                    $inv->move($i->product, $diff, 'adjustment', 'Stock take: '.$take->name.($i->note ? ' · '.$i->note : ''));
                    $n++;
                }
            }
            $take->update(['status' => 'posted', 'posted_by' => $request->user()->id, 'posted_at' => now()]);
            AuditLogger::log('stock_take_posted', $take, ['adjusted' => $n]);
        });

        return redirect()->route('admin.stocktake')->with('status', 'Posted. '.$n.' product(s) adjusted.');
    }

    public function cancel(StockTake $take)
    {
        abort_unless($take->status === 'counting', 403);
        $take->update(['status' => 'cancelled']);

        return redirect()->route('admin.stocktake')->with('status', 'Count cancelled. Nothing was changed.');
    }
}
