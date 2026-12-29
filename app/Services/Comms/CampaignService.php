<?php

namespace App\Services\Comms;

use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Message;

/** Bulk messages to a group of clients who agreed to receive offers. */
class CampaignService
{
    public function __construct(private CommsService $comms) {}

    /** segment keys: tiers[], inactive_days, active_days, birthday_month, min_spend, min_visits, service_id, has_whatsapp */
    public function query(array $seg)
    {
        $q = Customer::query()->where('active', true)->where('marketing_opt_in', true)->whereNotNull('phone')->where('phone', '!=', '')->where('preferred_channel', '!=', 'none');
        if (! empty($seg['tiers'])) {
            $q->whereIn('loyalty_tier_id', (array) $seg['tiers']);
        }
        if (! empty($seg['inactive_days'])) {
            $q->where(fn ($w) => $w->whereNull('last_visit_at')->orWhere('last_visit_at', '<', now()->subDays((int) $seg['inactive_days'])));
        }
        if (! empty($seg['active_days'])) {
            $q->where('last_visit_at', '>=', now()->subDays((int) $seg['active_days']));
        }
        if (! empty($seg['birthday_month'])) {
            $q->whereMonth('birthday', (int) $seg['birthday_month']);
        }
        if (! empty($seg['min_spend'])) {
            $q->where('lifetime_spend_cents', '>=', (int) round(((float) $seg['min_spend']) * 100));
        }
        if (! empty($seg['min_visits'])) {
            $q->where('visits', '>=', (int) $seg['min_visits']);
        }
        if (! empty($seg['service_id'])) {
            $sid = (int) $seg['service_id'];
            $q->whereHas('orders.items', fn ($i) => $i->where('service_id', $sid));
        }
        if (! empty($seg['has_whatsapp'])) {
            $q->where('whatsapp_opt_in', true);
        }

        return $q;
    }

    public function count(array $seg): int
    {
        return $this->query($seg)->count();
    }

    /** Queue every message, spread out so the gateway is not hit all at once. */
    public function launch(Campaign $camp): int
    {
        if (in_array($camp->status, ['sending', 'done', 'cancelled'], true)) {
            return 0;
        }
        $camp->update(['status' => 'sending']);
        $n = 0;
        $this->query($camp->segment ?? [])->with('tier')->orderBy('id')->chunkById(200, function ($chunk) use ($camp, &$n) {
            foreach ($chunk as $c) {
                if ($this->comms->forCampaign($camp, $c, intdiv($n, 20))) {
                    $n++;
                }
            }
        });
        $camp->update(['total' => $n, 'status' => $n ? 'sending' : 'done']);

        return $n;
    }

    public function refresh(Campaign $camp): void
    {
        $m = Message::where('campaign_id', $camp->id);
        $queued = (clone $m)->whereIn('status', ['queued', 'sending'])->count();
        $camp->update([
            'sent' => (clone $m)->whereIn('status', ['sent', 'delivered', 'read'])->count(), 'delivered' => (clone $m)->whereIn('status', ['delivered', 'read'])->count(),
            'failed' => (clone $m)->where('status', 'failed')->count(), 'status' => $camp->status === 'sending' && $queued === 0 ? 'done' : $camp->status,
        ]);
    }

    /** Scheduler: start campaigns that are due and update the progress of running ones. */
    public function tick(): void
    {
        Campaign::where('status', 'scheduled')->where('scheduled_at', '<=', now())->each(fn ($c) => $this->launch($c));
        Campaign::where('status', 'sending')->each(fn ($c) => $this->refresh($c));
    }
}
