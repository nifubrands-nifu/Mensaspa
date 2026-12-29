<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AuditLogger;

class ExpenseController extends Controller
{
    public function approve(int $id)
    {
        $e = Expense::findOrFail($id);
        $e->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        AuditLogger::log('expense_approved', $e);

        return back()->with('status', 'Expense approved.');
    }

    public function reject(int $id)
    {
        $e = Expense::findOrFail($id);
        if ($e->from_till) {
            return back()->withErrors(['expense' => 'This was paid out of a till shift, so it cannot be rejected.']);
        }
        $e->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        AuditLogger::log('expense_rejected', $e);

        return back()->with('status', 'Expense rejected.');
    }
}
