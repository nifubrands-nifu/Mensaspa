<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationManager;
use App\Models\Integration;
use App\Services\Comms\CommsService;
use App\Services\Comms\WhatsAppCloud;
use Illuminate\Http\Request;

/** Delivery reports and incoming messages from Africa's Talking and WhatsApp. The secret token is part of each address. */
class CommsWebhookController extends Controller
{
    private function row(string $code, string $token): ?Integration
    {
        $row = Integration::where('code', $code)->first();

        return $row && hash_equals((string) $row->webhook_token, $token) ? $row : null;
    }

    /** Africa's Talking: delivery report. Form fields: id, status, phoneNumber, failureReason, networkCode. */
    public function atDelivery(Request $r, string $token, CommsService $comms)
    {
        if (! $this->row('africastalking', $token)) {
            return response('', 404);
        }
        $status = match (strtolower((string) $r->input('status'))) {
            'success', 'delivered' => 'delivered', 'sent', 'buffered', 'submitted' => 'sent', default => 'failed',
        };
        if ($id = $r->input('id')) {
            $comms->status('sms', (string) $id, $status, $status === 'failed' ? (string) ($r->input('failureReason') ?: $r->input('status')) : null);
        }

        return response()->json(['ok' => true]);
    }

    /** Africa's Talking: a reply to our number or shortcode. Fields: from, to, text, date, id, linkId. */
    public function atIncoming(Request $r, string $token, CommsService $comms)
    {
        if (! $this->row('africastalking', $token)) {
            return response('', 404);
        }
        if ($r->filled('from') && $r->filled('text')) {
            $comms->inbound('sms', (string) $r->input('from'), (string) $r->input('text'), null, (string) $r->input('id'));
        }

        return response()->json(['ok' => true]);
    }

    /** Africa's Talking: a client replied STOP to our sender ID. */
    public function atOptOut(Request $r, string $token)
    {
        if (! $this->row('africastalking', $token)) {
            return response('', 404);
        }
        if ($phone = $r->input('phoneNumber')) {
            $c = \App\Models\Customer::where('phone', 'like', '%'.substr(preg_replace('/\D+/', '', (string) $phone), -9))->first();
            $c?->forceFill(['sms_opt_out' => true, 'marketing_opt_in' => false, 'opted_out_at' => now()])->save();
        }

        return response()->json(['ok' => true]);
    }

    /** Meta checks the address once with a GET. */
    public function waVerify(Request $r, string $token, WhatsAppCloud $wa)
    {
        if (! $this->row('whatsapp', $token)) {
            return response('', 404);
        }
        // PHP/Symfony commonly normalize Meta's dotted query names to underscores.
        // Read both spellings defensively in case the request reaches us through a proxy.
        $mode = (string) ($r->query('hub_mode') ?? $r->query('hub.mode', ''));
        $verifyToken = (string) ($r->query('hub_verify_token') ?? $r->query('hub.verify_token', ''));
        $challenge = (string) ($r->query('hub_challenge') ?? $r->query('hub.challenge', ''));
        $expectedToken = $wa->verifyToken();

        if ($mode === 'subscribe' && $expectedToken !== '' && $verifyToken !== '' && $challenge !== '' && hash_equals($expectedToken, $verifyToken)) {
            // Meta expects HTTP 200 and the raw challenge body, not JSON or HTML.
            return response($challenge, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        // Never log the verify token or challenge. Keep a safe reason code for diagnostics.
        $reason = $mode !== 'subscribe' ? 'mode_mismatch' : ($expectedToken === '' ? 'server_verify_token_missing' : ($verifyToken === '' ? 'request_verify_token_missing' : ($challenge === '' ? 'challenge_missing' : 'verify_token_mismatch')));
        logger()->warning('WhatsApp webhook verification rejected', ['reason' => $reason]);

        return response('Forbidden', 403);
    }

    /** Meta events: delivery statuses and incoming messages. Rejected unless the body is signed with the app secret. */
    public function waEvents(Request $r, string $token, WhatsAppCloud $wa, CommsService $comms)
    {
        if (! $this->row('whatsapp', $token)) {
            return response('', 404);
        }
        if (! $wa->verifySignature($r->getContent(), $r->header('X-Hub-Signature-256'))) {
            return response('Bad signature', 401);
        }
        foreach ((array) $r->json('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $v = $change['value'] ?? [];
                $names = collect($v['contacts'] ?? [])->mapWithKeys(fn ($c) => [($c['wa_id'] ?? '') => $c['profile']['name'] ?? null])->all();
                foreach ((array) ($v['statuses'] ?? []) as $st) {
                    $s = match ($st['status'] ?? '') {'sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed', default => null};
                    if ($s && ! empty($st['id'])) {
                        $err = $s === 'failed' ? (string) (($st['errors'][0]['title'] ?? '').' '.($st['errors'][0]['error_data']['details'] ?? '')) : null;
                        $comms->status('whatsapp', (string) $st['id'], $s, $err);
                    }
                }
                foreach ((array) ($v['messages'] ?? []) as $msg) {
                    $text = match ($msg['type'] ?? '') {
                        'text' => $msg['text']['body'] ?? '', 'button' => $msg['button']['text'] ?? '', 'interactive' => ($msg['interactive']['button_reply']['title'] ?? $msg['interactive']['list_reply']['title'] ?? ''),
                        default => '['.($msg['type'] ?? 'message').']',
                    };
                    $comms->inbound('whatsapp', (string) ($msg['from'] ?? ''), (string) $text, $names[$msg['from'] ?? ''] ?? null, (string) ($msg['id'] ?? ''));
                }
            }
        }

        return response()->json(['ok' => true]);   // always 200 so Meta does not retry a handled event
    }
}
