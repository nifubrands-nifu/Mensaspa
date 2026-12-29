<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Integrations\IntegrationManager;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\LoyaltyTier;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\Comms\AfricasTalkingSms;
use App\Services\Comms\CampaignService;
use App\Services\Comms\CommsService;
use App\Services\Comms\TemplateCatalog;
use App\Services\Comms\WhatsAppCloud;
use Illuminate\Http\Request;

class CommsController extends Controller
{
    public function __construct(private CommsService $comms, private IntegrationManager $int) {}

    public function hub(AfricasTalkingSms $sms)
    {
        $since = now()->subDays(7);
        $by = Message::where('direction', 'out')->where('created_at', '>=', $since)->selectRaw('channel, status, count(*) c')->groupBy('channel', 'status')->get();
        $sum = fn ($ch, array $st) => (int) $by->where('channel', $ch)->whereIn('status', $st)->sum('c');

        return view('admin.comms.hub', [
            'sms' => ['sent' => $sum('sms', ['sent', 'delivered', 'read']), 'delivered' => $sum('sms', ['delivered']), 'failed' => $sum('sms', ['failed'])],
            'wa' => ['sent' => $sum('whatsapp', ['sent', 'delivered', 'read']), 'delivered' => $sum('whatsapp', ['delivered', 'read']), 'failed' => $sum('whatsapp', ['failed'])],
            'unread' => Message::where('direction', 'in')->whereNull('read_at')->count(),
            'smsOn' => $this->comms->smsOn(), 'waOn' => $this->comms->waOn(),
            'balance' => $this->comms->smsOn() ? $sms->balance() : null,
            'cost' => (int) Message::where('direction', 'out')->where('created_at', '>=', now()->startOfMonth())->sum('cost_cents'),
            'failures' => Message::where('status', 'failed')->latest('id')->limit(8)->get(),
            'campaigns' => Campaign::latest('id')->limit(5)->get(),
        ]);
    }

    public function inbox(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $latest = Message::selectRaw('max(id) id')->groupBy('contact');
        $threads = Message::with('customer')->whereIn('id', $latest)->when($q, fn ($w) => $w->where(fn ($x) => $x->where('contact', 'like', "%$q%")->orWhere('contact_name', 'like', "%$q%")->orWhere('body', 'like', "%$q%")))->orderByDesc('id')->paginate(30)->withQueryString();
        $unread = Message::where('direction', 'in')->whereNull('read_at')->selectRaw('contact, count(*) c')->groupBy('contact')->pluck('c', 'contact');

        return view('admin.comms.inbox', ['threads' => $threads, 'unread' => $unread, 'term' => $q]);
    }

    public function thread(string $contact)
    {
        Message::where('contact', $contact)->where('direction', 'in')->whereNull('read_at')->update(['read_at' => now()]);
        $msgs = Message::where('contact', $contact)->orderBy('id')->limit(300)->get();
        $c = Customer::where('phone', 'like', '%'.substr($contact, -9))->first();

        return view('admin.comms.thread', ['contact' => $contact, 'msgs' => $msgs, 'c' => $c, 'window' => $this->comms->windowOpen($c), 'waOn' => $this->comms->waOn(), 'smsOn' => $this->comms->smsOn()]);
    }

    public function reply(Request $request, string $contact)
    {
        $d = $request->validate(['body' => 'required|string|max:1600', 'channel' => 'required|in:sms,whatsapp']);
        try {
            $this->comms->reply($contact, $d['body'], $d['channel'], $request->user());
        } catch (ApiException $e) {
            return back()->withErrors(['body' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Queued. It sends within a minute.');
    }

    public function log(Request $request)
    {
        $q = Message::with('customer')->latest('id');
        foreach (['channel', 'status', 'direction', 'event'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->input($f));
            }
        }
        if ($t = trim((string) $request->input('q', ''))) {
            $q->where(fn ($w) => $w->where('contact', 'like', "%$t%")->orWhere('body', 'like', "%$t%")->orWhere('contact_name', 'like', "%$t%"));
        }

        return view('admin.comms.log', ['rows' => $q->paginate(50)->withQueryString(), 'events' => Message::whereNotNull('event')->distinct()->pluck('event')]);
    }

    public function retry(int $id)
    {
        $m = Message::findOrFail($id);
        if ($m->status === 'failed' && $m->direction === 'out') {
            $m->update(['status' => 'queued', 'error' => null]);
            $this->comms->dispatch($m);
        }

        return back()->with('status', 'Queued again.');
    }

    // ---- templates ----------------------------------------------------------------------------------------------
    public function templates()
    {
        $this->comms->template('booking_confirmed', 'customer') ?: app(TemplateCatalog::class)->seed();

        return view('admin.comms.templates', ['rows' => MessageTemplate::orderBy('audience')->orderBy('id')->get()]);
    }

    public function editTemplate(MessageTemplate $template)
    {
        $group = TemplateCatalog::groupOf($template->event);

        return view('admin.comms.template', ['t' => $template, 'vars' => TemplateCatalog::VARS[$group] ?? [], 'waTemplates' => $this->comms->waOn() ? collect(app(WhatsAppCloud::class)->templates())->where('status', 'APPROVED')->values() : collect()]);
    }

    public function saveTemplate(Request $request, MessageTemplate $template)
    {
        $d = $request->validate(['sms_body' => 'nullable|string|max:1000', 'whatsapp_body' => 'nullable|string|max:1500', 'wa_template' => 'nullable|string|max:120', 'wa_language' => 'nullable|string|max:10', 'wa_params' => 'nullable|string|max:300', 'channels' => 'required|in:whatsapp,sms,whatsapp+sms,sms+whatsapp']);
        $template->update([
            'sms_body' => $d['sms_body'] ?? null, 'whatsapp_body' => $d['whatsapp_body'] ?? null, 'wa_template' => $d['wa_template'] ?: null, 'wa_language' => $d['wa_language'] ?: 'en',
            'wa_params' => array_values(array_filter(array_map('trim', explode(',', (string) ($d['wa_params'] ?? ''))))), 'channels' => explode('+', $d['channels']), 'active' => $request->boolean('active'),
        ]);
        AuditLogger::log('template_saved', $template, ['event' => $template->event]);

        return redirect()->route('admin.comms.templates')->with('status', 'Template saved.');
    }

    public function testTemplate(Request $request, MessageTemplate $template)
    {
        $phone = $this->comms->contact((string) $request->input('phone'));
        if (! $phone) {
            return back()->withErrors(['phone' => 'Enter a phone number to send the test to.']);
        }
        $group = TemplateCatalog::groupOf($template->event);
        $vars = collect(TemplateCatalog::VARS[$group] ?? [])->mapWithKeys(fn ($k) => [$k => '['.$k.']'])->all();
        $ok = $this->comms->toPhone($template->event, $template->audience, $phone, $vars);

        return back()->with($ok ? 'status' : 'error', $ok ? 'A test was queued to '.$phone.'.' : 'Nothing could be sent: check the channels are connected and the template has wording.');
    }

    // ---- campaigns ----------------------------------------------------------------------------------------------
    public function campaigns()
    {
        return view('admin.comms.campaigns', ['rows' => Campaign::latest('id')->paginate(20)]);
    }

    public function newCampaign()
    {
        return view('admin.comms.campaign', ['c' => null, 'tiers' => LoyaltyTier::where('active', true)->get(), 'services' => Service::where('active', true)->orderBy('name')->get(), 'smsOn' => $this->comms->smsOn(), 'waOn' => $this->comms->waOn()]);
    }

    public function previewCampaign(Request $request, CampaignService $svc)
    {
        return response()->json(['count' => $svc->count($this->segment($request))]);
    }

    private function segment(Request $r): array
    {
        return array_filter([
            'tiers' => array_map('intval', (array) $r->input('tiers', [])), 'inactive_days' => (int) $r->input('inactive_days') ?: null, 'active_days' => (int) $r->input('active_days') ?: null,
            'birthday_month' => (int) $r->input('birthday_month') ?: null, 'min_spend' => (float) $r->input('min_spend') ?: null, 'min_visits' => (int) $r->input('min_visits') ?: null,
            'service_id' => (int) $r->input('service_id') ?: null, 'has_whatsapp' => $r->boolean('has_whatsapp') ?: null,
        ]);
    }

    public function saveCampaign(Request $request, CampaignService $svc)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'channel' => 'required|in:sms,whatsapp,both', 'body' => 'required|string|max:900', 'wa_template' => 'nullable|string|max:120', 'wa_language' => 'nullable|string|max:10', 'wa_params' => 'nullable|string|max:300', 'scheduled_at' => 'nullable|date', 'action' => 'required|in:draft,send,schedule']);
        if (in_array($d['channel'], ['whatsapp', 'both'], true) && empty($d['wa_template'])) {
            return back()->withErrors(['wa_template' => 'WhatsApp offers need the name of a template Meta approved for marketing.'])->withInput();
        }
        $camp = Campaign::create([
            'name' => $d['name'], 'channel' => $d['channel'], 'segment' => $this->segment($request), 'body' => $d['body'], 'wa_template' => $d['wa_template'] ?? null, 'wa_language' => $d['wa_language'] ?: 'en',
            'wa_params' => array_values(array_filter(array_map('trim', explode(',', (string) ($d['wa_params'] ?? ''))))) ?: ['first_name'], 'status' => 'draft', 'created_by' => $request->user()->id,
            'scheduled_at' => $d['action'] === 'schedule' ? $d['scheduled_at'] : null,
        ]);
        if ($d['action'] === 'send') {
            $n = $svc->launch($camp);

            return redirect()->route('admin.comms.campaigns')->with('status', $n.' message(s) queued.');
        }
        if ($d['action'] === 'schedule') {
            if (empty($d['scheduled_at'])) {
                return back()->withErrors(['scheduled_at' => 'Pick when to send it.'])->withInput();
            }
            $camp->update(['status' => 'scheduled']);
        }
        AuditLogger::log('campaign_saved', $camp, ['status' => $camp->status]);

        return redirect()->route('admin.comms.campaigns')->with('status', 'Campaign '.$camp->status.'.');
    }

    public function showCampaign(Campaign $campaign, CampaignService $svc)
    {
        $svc->refresh($campaign);

        return view('admin.comms.campaign-show', ['c' => $campaign->fresh(), 'messages' => $campaign->messages()->latest('id')->limit(100)->get(), 'audience' => $svc->count($campaign->segment ?? [])]);
    }

    public function sendCampaign(Campaign $campaign, CampaignService $svc)
    {
        $n = $svc->launch($campaign);

        return back()->with('status', $n.' message(s) queued.');
    }

    public function cancelCampaign(Campaign $campaign)
    {
        $campaign->update(['status' => 'cancelled']);
        Message::where('campaign_id', $campaign->id)->where('status', 'queued')->update(['status' => 'failed', 'error' => 'Campaign cancelled']);

        return back()->with('status', 'Campaign cancelled.');
    }

    // ---- connect ------------------------------------------------------------------------------------------------
    public function settings()
    {
        $this->int->ensureRows();
        $cards = [];
        foreach (['africastalking', 'whatsapp'] as $code) {
            $row = $this->int->row($code);
            $cards[] = ['code' => $code, 'label' => IntegrationManager::LABELS[$code], 'schema' => IntegrationManager::schema($code), 'row' => $row, 'settings' => $row->settings(), 'webhook' => $this->int->webhookBase($code)];
        }

        return view('admin.comms.settings', ['cards' => $cards]);
    }
}
