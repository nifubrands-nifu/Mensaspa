<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MpesaC2bTransaction;
use App\Services\MpesaC2bService;
use Illuminate\Http\Request;

/** Money that customers sent straight to the paybill or till, matched to bookings and sales. */
class MpesaController extends Controller
{
    public function index(Request $request)
    {
        $q = MpesaC2bTransaction::with('appointment')->latest('id');
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }

        return view('admin.mpesa', ['rows' => $q->paginate(40)->withQueryString(), 'unmatched' => MpesaC2bTransaction::where('status', 'unmatched')->count(), 'sum' => (int) MpesaC2bTransaction::where('status', 'unmatched')->sum('amount_cents')]);
    }

    public function match(Request $request, MpesaC2bTransaction $tx, MpesaC2bService $svc)
    {
        $d = $request->validate(['ref' => 'required|string|max:30']);
        $msg = $svc->match($tx, $d['ref']);

        return back()->with($tx->fresh()->status === 'matched' ? 'status' : 'error', $msg);
    }

    public function ignore(MpesaC2bTransaction $tx)
    {
        $tx->update(['status' => 'ignored']);

        return back()->with('status', 'Set aside.');
    }
}
