<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationManager;
use App\Models\EtimsCode;
use App\Models\EtimsInvoice;
use App\Models\Product;
use App\Models\Service;
use App\Services\Etims\EtimsService;
use Illuminate\Http\Request;

class EtimsController extends Controller
{
    public function __construct(private EtimsService $etims, private IntegrationManager $int) {}

    public function index()
    {
        $row = $this->int->row('etims');

        return view('admin.etims.index', [
            'row' => $row, 'settings' => $row->settings(), 'schema' => IntegrationManager::schema('etims'),
            'services' => Service::withoutGlobalScopes()->where('active', true)->orderBy('name')->get(), 'products' => Product::where('active', true)->orderBy('name')->get(),
            'invoices' => EtimsInvoice::with('order')->latest('id')->limit(60)->get(), 'codeCount' => EtimsCode::where('kind', 'item_class')->count(),
            'counts' => EtimsInvoice::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    private function back(array $r)
    {
        return back()->with($r['ok'] ? 'status' : 'error', $r['message']);
    }

    public function initialise()
    {
        return $this->back($this->etims->initialize());
    }

    public function sync()
    {
        return $this->back($this->etims->syncCodes());
    }

    public function saveItems(Request $request)
    {
        foreach (['services' => Service::class, 'products' => Product::class] as $key => $model) {
            foreach ((array) $request->input($key, []) as $id => $f) {
                $m = $model::find($id);
                if ($m) {
                    $m->forceFill(['etims_class_code' => $f['class'] ?: null, 'etims_tax_code' => in_array($f['tax'] ?? 'B', ['A', 'B', 'C', 'D', 'E'], true) ? $f['tax'] : 'B', 'etims_pkg_unit' => $f['pkg'] ?: 'NT', 'etims_qty_unit' => $f['qty'] ?: 'U', 'etims_enabled' => isset($f['enabled'])])->save();
                }
            }
        }

        return back()->with('status', 'Item codes saved. Register them with KRA below.');
    }

    public function registerItem(string $kind, int $id)
    {
        $m = $kind === 'service' ? Service::findOrFail($id) : Product::findOrFail($id);

        return $this->back($this->etims->registerItem($m));
    }

    public function registerAll()
    {
        $ok = 0;
        $bad = [];
        foreach ([...Service::where('active', true)->whereNull('etims_registered_at')->get(), ...Product::where('active', true)->whereNull('etims_registered_at')->get()] as $m) {
            $r = $this->etims->registerItem($m);
            $r['ok'] ? $ok++ : $bad[] = $r['message'];
        }

        return back()->with($bad ? 'error' : 'status', $ok.' item(s) registered.'.($bad ? ' Problems: '.implode(' | ', array_slice($bad, 0, 3)) : ''));
    }

    public function resend(int $id)
    {
        $inv = $this->etims->resend(EtimsInvoice::findOrFail($id));

        return back()->with($inv->status === 'sent' ? 'status' : 'error', $inv->status === 'sent' ? 'Invoice '.$inv->invc_no.' accepted by KRA.' : 'Invoice '.$inv->invc_no.': '.$inv->last_error);
    }

    public function invoice(int $id)
    {
        return view('admin.etims.invoice', ['i' => EtimsInvoice::with('order')->findOrFail($id)]);
    }

    public function codes(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $rows = EtimsCode::where('kind', 'item_class')->when($q, fn ($w) => $w->where(fn ($x) => $x->where('code', 'like', "$q%")->orWhere('name', 'like', "%$q%")))->limit(25)->get(['code', 'name']);

        return response()->json($rows);
    }
}
