<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Feedback;
use App\Models\Order;
use App\Services\Comms\CommsService;
use Illuminate\Support\Facades\DB;

/** Clients rate the treatments and the therapists who looked after them, from a link in the thank-you message or the QR on the receipt. */
class FeedbackService
{
    public function __construct(private CommsService $comms) {}

    /** The paid order behind a link, or a message a person can read. */
    public function orderFor(string $token): Order
    {
        $o = Order::with(['items.staff', 'items.service', 'customer', 'feedback'])->where('feedback_token', $token)->first();
        if (! $o || $o->status !== 'paid' || ! setting('feedback_enabled', true)) {
            throw new ApiException('This feedback link is not valid.', 'FEEDBACK_LINK', 404);
        }
        if ($o->closed_at && $o->closed_at->lt(now()->subDays((int) setting('feedback_link_days', 30)))) {
            throw new ApiException('This link has expired. Thank you for thinking of us.', 'FEEDBACK_EXPIRED', 410);
        }

        return $o;
    }

    /** $d: overall, comment, allow_contact, services[order_item_id] => rating, staff[staff_id] => rating, notes[...] */
    public function submit(Order $o, array $d, ?string $ip = null): Feedback
    {
        if ($o->feedback) {
            throw new ApiException('Thank you, we already have your feedback for this visit.', 'FEEDBACK_DONE', 409);
        }
        $overall = (int) ($d['overall'] ?? 0);
        if ($overall < 1 || $overall > 5) {
            throw new ApiException('Please give an overall rating from 1 to 5 stars.', 'RATING');
        }
        $fb = DB::transaction(function () use ($o, $d, $overall, $ip) {
            $fb = Feedback::create([
                'order_id' => $o->id, 'customer_id' => $o->customer_id, 'overall' => $overall, 'comment' => isset($d['comment']) ? mb_substr(trim((string) $d['comment']), 0, 1500) : null,
                'allow_contact' => ! empty($d['allow_contact']), 'status' => 'new', 'ip_hash' => $ip ? hash('sha256', $ip.config('app.key')) : null, 'submitted_at' => now(),
            ]);
            foreach ($o->items->where('type', 'service') as $it) {
                $r = (int) ($d['services'][$it->id] ?? 0);
                if ($r >= 1 && $r <= 5) {
                    $fb->items()->create(['kind' => 'service', 'order_item_id' => $it->id, 'service_id' => $it->service_id, 'section_id' => $it->service?->section_id, 'rating' => $r, 'comment' => null]);
                }
            }
            foreach ($o->items->where('type', 'service')->pluck('staff')->filter()->unique('id') as $s) {
                $r = (int) ($d['staff'][$s->id] ?? 0);
                if ($r >= 1 && $r <= 5) {
                    $fb->items()->create(['kind' => 'staff', 'staff_id' => $s->id, 'rating' => $r, 'comment' => isset($d['staff_notes'][$s->id]) ? mb_substr(trim((string) $d['staff_notes'][$s->id]), 0, 500) : (isset($d['comment']) && $o->items->pluck('staff_id')->unique()->count() === 1 ? mb_substr(trim((string) $d['comment']), 0, 500) : null)]);
                }
            }

            return $fb;
        });
        $this->alertIfLow($fb, $o);

        return $fb;
    }

    private function alertIfLow(Feedback $fb, Order $o): void
    {
        $low = (int) setting('feedback_low_rating', 3);
        $bad = $fb->overall <= $low || $fb->items->where('rating', '<=', $low)->isNotEmpty();
        if (! $bad) {
            return;
        }
        try {
            $names = $fb->items()->where('kind', 'staff')->where('rating', '<=', $low)->with('staff')->get()->pluck('staff.name')->filter()->implode(', ') ?: $o->items->pluck('staff.name')->filter()->unique()->implode(', ');
            $this->comms->toManagers('low_rating_alert', 'feedback.manage', ['client' => (string) ($o->customer?->name ?? 'A guest'), 'overall' => (string) $fb->overall, 'comment' => (string) ($fb->comment ?: 'no comment'), 'staff' => $names, 'link' => url('/admin/feedback/'.$fb->id)]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
