<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\FeedbackItem;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();
        $q = Feedback::with(['items.staff', 'items.service', 'customer', 'order'])->whereBetween('submitted_at', [$from, $to])->latest('submitted_at');
        if ($request->filled('max')) {
            $q->where('overall', '<=', $request->integer('max'));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('staff')) {
            $q->whereHas('items', fn ($i) => $i->where('kind', 'staff')->where('staff_id', $request->integer('staff')));
        }
        if ($request->filled('service')) {
            $q->whereHas('items', fn ($i) => $i->where('kind', 'service')->where('service_id', $request->integer('service')));
        }
        $all = Feedback::whereBetween('submitted_at', [$from, $to])->get();
        $staffAvg = FeedbackItem::where('kind', 'staff')->whereHas('feedback', fn ($w) => $w->whereBetween('submitted_at', [$from, $to]))->with('staff')->get()->groupBy('staff_id')->map(fn ($g) => ['name' => $g->first()->staff?->name, 'avg' => round($g->avg('rating'), 2), 'n' => $g->count()])->sortByDesc('avg');
        $svcAvg = FeedbackItem::where('kind', 'service')->whereHas('feedback', fn ($w) => $w->whereBetween('submitted_at', [$from, $to]))->with('service')->get()->groupBy('service_id')->map(fn ($g) => ['name' => $g->first()->service?->name, 'avg' => round($g->avg('rating'), 2), 'n' => $g->count()])->sortByDesc('avg');

        return view('admin.feedback.index', [
            'rows' => $q->paginate(25)->withQueryString(), 'from' => $from, 'to' => $to, 'avg' => $all->count() ? round($all->avg('overall'), 2) : null, 'count' => $all->count(), 'happy' => $all->count() ? round($all->where('overall', '>=', 4)->count() * 100 / $all->count()) : null,
            'open' => Feedback::where('status', 'new')->where('overall', '<=', (int) setting('feedback_low_rating', 3))->count(), 'staffAvg' => $staffAvg, 'svcAvg' => $svcAvg, 'staff' => Staff::where('is_therapist', true)->orderBy('name')->get(), 'services' => Service::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Feedback $feedback)
    {
        $feedback->load('items.staff', 'items.service', 'customer', 'order.items', 'handler');
        if ($feedback->status === 'new' && auth()->user()->hasPerm('feedback.manage')) {
            $feedback->update(['status' => 'seen']);
        }

        return view('admin.feedback.show', ['f' => $feedback]);
    }

    public function respond(Request $request, Feedback $feedback)
    {
        $d = $request->validate(['response_note' => 'nullable|string|max:1000', 'status' => 'required|in:seen,resolved']);
        $feedback->update(['response_note' => $d['response_note'] ?? null, 'status' => $d['status'], 'handled_by' => $request->user()->id, 'handled_at' => now()]);

        return back()->with('status', 'Saved.');
    }
}
