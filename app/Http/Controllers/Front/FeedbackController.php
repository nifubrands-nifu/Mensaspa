<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\FeedbackService;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function __construct(private FeedbackService $svc) {}

    public function show(string $token)
    {
        try {
            $o = $this->svc->orderFor($token);
        } catch (ApiException $e) {
            return response()->view('front.feedback-closed', ['message' => $e->getMessage()], $e->status);
        }
        if ($o->feedback) {
            return view('front.feedback-thanks', ['fb' => $o->feedback, 'link' => setting('comms_review_link')]);
        }

        return view('front.feedback', ['o' => $o, 'services' => $o->items->where('type', 'service'), 'staff' => $o->items->where('type', 'service')->pluck('staff')->filter()->unique('id')->values()]);
    }

    public function submit(Request $request, string $token)
    {
        try {
            $o = $this->svc->orderFor($token);
            $d = $request->validate(['overall' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:1500', 'allow_contact' => 'nullable', 'services' => 'nullable|array', 'staff' => 'nullable|array', 'staff_notes' => 'nullable|array']);
            $fb = $this->svc->submit($o, $d + ['allow_contact' => $request->boolean('allow_contact')], $request->ip());
        } catch (ApiException $e) {
            return back()->withErrors(['overall' => $e->getMessage()])->withInput();
        }

        return view('front.feedback-thanks', ['fb' => $fb, 'link' => setting('comms_review_link')]);
    }
}
