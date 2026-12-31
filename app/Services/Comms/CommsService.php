<?php

namespace App\Services\Comms;

use App\Integrations\IntegrationManager;
use App\Jobs\SendMessage;
use App\Models\Appointment;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Staff;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * One front door for every message. Callers say WHAT happened ("booking_confirmed") and give the facts; this decides
 * the channel (WhatsApp first, SMS as fallback, or the client's own preference), respects opt-outs and the 24 hour
 * WhatsApp window, writes a log row, and queues the send. A failed WhatsApp send falls back to SMS by itself.
 */
class CommsService
{
    public function __construct(private IntegrationManager $int, private AfricasTalkingSms $sms, private WhatsAppCloud $wa) {}

    // ------------------------------------------------------------------------------------------ addresses
    public function contact(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if ($d === '') {
            return null;
        }
        $cc = preg_replace('/\D+/', '', (string) setting('comms_country_code', '254'));
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (str_starts_with($d, '0')) {
            $d = $cc.substr($d, 1);
        } elseif (strlen($d) === 9) {
            $d = $cc.$d;
        }

        return strlen($d) >= 10 && strlen($d) <= 15 ? $d : null;
    }

    public function windowOpen(?Customer $c): bool
    {
        return $c && $c->last_inbound_at && $c->last_inbound_at->gt(now()->subHours(24));
    }

    public function smsOn(): bool
    {
        return $this->int->enabled('africastalking') && $this->sms->configured();
    }

    public function waOn(): bool
    {
        return $this->int->enabled('whatsapp') && $this->wa->configured();
    }

    // ------------------------------------------------------------------------------------------ sending events
    public function template(string $event, string $audience): ?MessageTemplate
    {
        return MessageTemplate::where('event', $event)->where('audience', $audience)->where('active', true)->first();
    }

    /** A message to a client. Returns true when something was queued. */
    public function toCustomer(string $event, ?Customer $c, array $vars, array $refs = [], ?string $phone = null): bool
    {
        $tpl = $this->template($event, 'customer');
        $contact = $this->contact($phone ?? $c?->phone);
        if (! $tpl || ! $contact || ($c && $c->preferred_channel === 'none')) {
            return false;
        }
        $vars += ['business' => (string) setting('business_name'), 'phone' => (string) setting('business_phone'), 'first_name' => $c ? explode(' ', trim($c->name))[0] : ($vars['first_name'] ?? ''), 'name' => $c?->name ?? ($vars['name'] ?? '')];
        $channels = $this->allowedChannels($tpl, $c, (bool) $tpl->is_marketing);

        return $this->queue($tpl, $channels, $contact, $vars, $c, null, $refs);
    }

    /** A message to staff (new booking, wages paid) or a supplier or a manager. */
    public function toPhone(string $event, string $audience, ?string $phone, array $vars, ?Staff $staff = null, array $refs = []): bool
    {
        $tpl = $this->template($event, $audience);
        $contact = $this->contact($phone);
        if (! $tpl || ! $contact || ($staff && ! $staff->whatsapp_opt_in)) {
            return false;
        }
        $vars += ['business' => (string) setting('business_name'), 'phone' => (string) setting('business_phone')];
        $channels = collect($tpl->channels ?: ['whatsapp', 'sms'])->filter(fn ($c) => $c === 'whatsapp' ? $this->waOn() : $this->smsOn())->values()->all();

        return $this->queue($tpl, $channels, $contact, $vars, null, $staff, $refs);
    }

    /** Everyone with a permission, e.g. managers who handle stock. */
    public function toManagers(string $event, string $perm, array $vars, array $refs = []): int
    {
        $n = 0;
        foreach (Staff::where('active', true)->whereNotNull('phone')->get() as $s) {
            if ($s->hasPerm($perm) && $this->toPhone($event, 'manager', $s->phone, $vars + ['staff_name' => $s->name], $s, $refs)) {
                $n++;
            }
        }

        return $n;
    }

    private function allowedChannels(MessageTemplate $tpl, ?Customer $c, bool $marketing): array
    {
        $out = [];
        foreach ($tpl->channels ?: ['whatsapp', 'sms'] as $ch) {
            if ($c && $c->preferred_channel === 'sms' && $ch !== 'sms') {
                continue;
            }
            if ($c && $c->preferred_channel === 'whatsapp' && $ch !== 'whatsapp') {
                continue;
            }
            if ($marketing && $c && ! $c->marketing_opt_in) {
                continue;
            }
            if ($ch === 'whatsapp' && $this->waOn() && (! $c || $c->whatsapp_opt_in || $this->windowOpen($c))) {
                $out[] = 'whatsapp';
            }
            if ($ch === 'sms' && $this->smsOn() && (! $c || ! $c->sms_opt_out)) {
                $out[] = 'sms';
            }
        }

        return $out;
    }

    private function body(MessageTemplate $tpl, string $channel, array $vars): ?string
    {
        $text = $channel === 'whatsapp' ? ($tpl->whatsapp_body ?: $tpl->sms_body) : ($tpl->sms_body ?: $tpl->whatsapp_body);

        return $text ? TemplateCatalog::render($text, $vars) : null;
    }

    /** Create the first message and keep the rest of the channels as fallbacks. */
    private function queue(MessageTemplate $tpl, array $channels, string $contact, array $vars, ?Customer $c, ?Staff $staff, array $refs, ?Campaign $campaign = null): bool
    {
        while ($channels) {
            $ch = array_shift($channels);
            $m = $this->make($tpl, $ch, $contact, $vars, $c, $staff, $refs, $channels, $campaign);
            if ($m) {
                $this->dispatch($m);

                return true;
            }
        }

        return false;
    }

    private function make(MessageTemplate $tpl, string $ch, string $contact, array $vars, ?Customer $c, ?Staff $staff, array $refs, array $rest, ?Campaign $campaign = null, ?string $overrideBody = null): ?Message
    {
        $body = $overrideBody ?? $this->body($tpl, $ch, $vars);
        $payload = ['tpl' => $tpl->id, 'vars' => $vars];
        $waTemplate = null;
        if ($ch === 'whatsapp') {
            $open = $this->windowOpen($c) && $tpl->whatsapp_body;
            if (! $open) {
                if (! $tpl->wa_template) {
                    return null;   // outside the window only an approved template can be sent
                }
                $paramKeys = (array) $tpl->wa_params;
                $paramValues = array_map(fn ($k) => (string) ($vars[$k] ?? ''), $paramKeys);
                // The already-approved booking_confirmation template uses Meta's named
                // variable format ({{services}}, {{date}}, etc.). All new templates
                // in the submission pack use numbered placeholders.
                $named = $tpl->event === 'booking_confirmed' && $tpl->wa_template === 'booking_confirmation';
                $payload['template'] = ['name' => $tpl->wa_template, 'language' => $tpl->wa_language ?: $this->wa->language(), 'params' => $named ? array_combine($paramKeys, $paramValues) : $paramValues, 'named_params' => $named];
                $waTemplate = $tpl->wa_template;
            }
        }
        if (! $body) {
            return null;
        }

        return Message::create([
            'channel' => $ch, 'direction' => 'out', 'contact' => $contact, 'contact_name' => $c?->name ?? $staff?->name ?? ($vars['name'] ?? null),
            'customer_id' => $c?->id, 'staff_id' => $staff?->id, 'appointment_id' => $refs['appointment_id'] ?? null, 'order_id' => $refs['order_id'] ?? null,
            'purchase_order_id' => $refs['purchase_order_id'] ?? null, 'campaign_id' => $campaign?->id, 'event' => $tpl->event, 'body' => $body, 'wa_template' => $waTemplate,
            'status' => 'queued', 'fallback' => $rest ?: null, 'payload' => $payload, 'segments' => $ch === 'sms' ? AfricasTalkingSms::segments($body) : 1,
            'sent_by' => auth()->id(),
        ]);
    }

    public function dispatch(Message $m, int $delaySeconds = 0): void
    {
        $job = SendMessage::dispatch($m->id)->afterCommit();
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }
    }

    // ------------------------------------------------------------------------------------------ delivering
    public function deliver(int $id): void
    {
        $m = DB::transaction(function () use ($id) {
            $m = Message::whereKey($id)->lockForUpdate()->first();
            if (! $m || $m->status !== 'queued') {
                return null;
            }
            $m->status = 'sending';
            $m->save();

            return $m;
        });
        if (! $m) {
            return;
        }
        $res = $m->channel === 'whatsapp' ? $this->wa->send($m, $m->payload['template'] ?? null) : $this->sms->send($m);
        $m->fill([
            'status' => $res['ok'] ? 'sent' : 'failed', 'provider_ref' => $res['ref'] ?? null, 'error' => $res['error'] ?? null,
            'sent_at' => $res['ok'] ? now() : null, 'cost_cents' => $res['cost_cents'] ?? 0,
        ]);
        if (isset($res['segments'])) {
            $m->segments = $res['segments'];
        }
        $m->save();
        if (! $res['ok']) {
            $this->fallback($m);
        }
    }

    /** The channel failed: try the next one the template allows. */
    private function fallback(Message $m): void
    {
        $rest = (array) $m->fallback;
        if (! $rest) {
            return;
        }
        $campaign = $m->campaign_id ? Campaign::find($m->campaign_id) : null;
        $tpl = ($m->payload['tpl'] ?? 0) ? MessageTemplate::find($m->payload['tpl']) : ($campaign ? $this->campaignTemplate($campaign) : null);
        if (! $tpl) {
            return;
        }
        $c = $m->customer_id ? Customer::find($m->customer_id) : null;
        $s = $m->staff_id ? Staff::find($m->staff_id) : null;
        $vars = (array) ($m->payload['vars'] ?? []);
        $m->fallback = null;
        $m->save();
        $refs = ['appointment_id' => $m->appointment_id, 'order_id' => $m->order_id, 'purchase_order_id' => $m->purchase_order_id];
        while ($rest) {
            $ch = array_shift($rest);
            $n = $this->make($tpl, $ch, $m->contact, $vars, $c, $s, $refs, $rest, $campaign, $campaign ? $m->body : null);
            if ($n) {
                $this->dispatch($n);

                return;
            }
        }
    }

    /** A campaign behaves like a one-off template. */
    private function campaignTemplate(Campaign $camp): MessageTemplate
    {
        $t = new MessageTemplate(['event' => 'campaign', 'sms_body' => $camp->body, 'whatsapp_body' => $camp->body, 'wa_template' => $camp->wa_template, 'wa_language' => $camp->wa_language, 'wa_params' => $camp->wa_params ?: ['first_name'], 'is_marketing' => true]);
        $t->id = 0;

        return $t;
    }

    // ------------------------------------------------------------------------------------------ provider callbacks
    public function status(string $channel, string $ref, string $status, ?string $error = null): void
    {
        $m = Message::where('channel', $channel)->where('provider_ref', $ref)->first();
        if (! $m) {
            return;
        }
        $rank = ['queued' => 0, 'sending' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4, 'failed' => 9];
        if ($status !== 'failed' && ($rank[$status] ?? 0) <= ($rank[$m->status] ?? 0) && $m->status !== 'failed') {
            return;
        }
        $wasFailed = $m->status === 'failed';
        $m->status = $status;
        $m->error = $error ?: $m->error;
        if ($status === 'delivered' || $status === 'read') {
            $m->delivered_at = $m->delivered_at ?? now();
        }
        $m->save();
        if ($status === 'failed' && ! $wasFailed) {
            $this->fallback($m);
        }
    }

    public function inbound(string $channel, string $from, string $text, ?string $name = null, ?string $ref = null): Message
    {
        $contact = $this->contact($from) ?? preg_replace('/\D+/', '', $from);
        $c = Customer::where('phone', 'like', '%'.substr($contact, -9))->first();
        if ($c && $channel === 'whatsapp') {
            $c->last_inbound_at = now();
            $c->whatsapp_opt_in = true;   // they wrote to us first
            $c->save();
        }
        $m = Message::create(['channel' => $channel, 'direction' => 'in', 'contact' => $contact, 'contact_name' => $c?->name ?? $name, 'customer_id' => $c?->id, 'body' => $text, 'status' => 'received', 'provider_ref' => $ref, 'sent_at' => now()]);
        $word = strtoupper(trim($text));
        if ($c && in_array($word, ['STOP', 'UNSUBSCRIBE', 'STOP ALL', 'OPT OUT'], true)) {
            if ($channel === 'sms') {
                $c->sms_opt_out = true;
            } else {
                $c->whatsapp_opt_in = false;
            }
            $c->marketing_opt_in = false;
            $c->opted_out_at = now();
            $c->save();
            AuditLogger::log('client_opted_out', $c, ['channel' => $channel], null);
        } elseif ($c && in_array($word, ['START', 'SUBSCRIBE'], true)) {
            $channel === 'sms' ? $c->sms_opt_out = false : $c->whatsapp_opt_in = true;
            $c->save();
        }

        return $m;
    }

    /** A person at the desk replies in the inbox. */
    public function reply(string $contact, string $body, string $channel, Staff $by): Message
    {
        $c = Customer::where('phone', 'like', '%'.substr($contact, -9))->first();
        if ($channel === 'whatsapp' && ! $this->windowOpen($c)) {
            throw new \App\Exceptions\ApiException('WhatsApp only allows a free reply within 24 hours of their last message. Send an approved template or use SMS.', 'WA_WINDOW');
        }
        $m = Message::create(['channel' => $channel, 'direction' => 'out', 'contact' => $contact, 'contact_name' => $c?->name, 'customer_id' => $c?->id, 'event' => 'manual', 'body' => $body, 'status' => 'queued', 'sent_by' => $by->id,
            'segments' => $channel === 'sms' ? AfricasTalkingSms::segments($body) : 1]);
        $this->dispatch($m);

        return $m;
    }

    // ------------------------------------------------------------------------------------------ campaigns
    public function forCampaign(Campaign $camp, Customer $c, int $delay): bool
    {
        $contact = $this->contact($c->phone);
        if (! $contact || ! $c->marketing_opt_in || $c->preferred_channel === 'none') {
            return false;
        }
        $vars = ['first_name' => explode(' ', trim($c->name))[0], 'name' => $c->name, 'business' => (string) setting('business_name'), 'points' => (string) $c->points_balance, 'tier' => (string) ($c->tier?->name ?? ''), 'link' => url('/book')];
        $order = match ($camp->channel) { 'whatsapp' => ['whatsapp'], 'both' => ['whatsapp', 'sms'], default => ['sms'] };
        $allowed = [];
        foreach ($order as $ch) {
            if ($ch === 'whatsapp' && $this->waOn() && $camp->wa_template && ($c->whatsapp_opt_in || $this->windowOpen($c)) && $c->preferred_channel !== 'sms') {
                $allowed[] = 'whatsapp';
            }
            if ($ch === 'sms' && $this->smsOn() && ! $c->sms_opt_out && $c->preferred_channel !== 'whatsapp') {
                $allowed[] = 'sms';
            }
        }
        $body = TemplateCatalog::render($camp->body, $vars);
        while ($allowed) {
            $ch = array_shift($allowed);
            $payload = ['tpl' => 0, 'vars' => $vars];
            if ($ch === 'whatsapp') {
                $payload['template'] = ['name' => $camp->wa_template, 'language' => $camp->wa_language ?: $this->wa->language(), 'params' => array_map(fn ($k) => (string) ($vars[$k] ?? ''), (array) ($camp->wa_params ?: ['first_name']))];
            }
            $m = Message::create(['channel' => $ch, 'direction' => 'out', 'contact' => $contact, 'contact_name' => $c->name, 'customer_id' => $c->id, 'campaign_id' => $camp->id, 'event' => 'campaign', 'body' => $body,
                'wa_template' => $ch === 'whatsapp' ? $camp->wa_template : null, 'status' => 'queued', 'fallback' => $allowed ?: null, 'payload' => $payload, 'segments' => $ch === 'sms' ? AfricasTalkingSms::segments($body) : 1, 'sent_by' => $camp->created_by]);
            $this->dispatch($m, $delay);

            return true;
        }

        return false;
    }
}
