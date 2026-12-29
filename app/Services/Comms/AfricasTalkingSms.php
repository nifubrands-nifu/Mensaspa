<?php

namespace App\Services\Comms;

use App\Integrations\IntegrationManager;
use App\Models\Message;
use Illuminate\Support\Facades\Http;

/** Africa's Talking SMS. Bulk mode is switched on so sends go through the bulk route (cheaper, and works with a sender ID). */
class AfricasTalkingSms
{
    private array $c;

    public function __construct(private IntegrationManager $integrations)
    {
        $this->c = $integrations->settings('africastalking');
    }

    private function host(): string
    {
        return ($this->c['environment'] ?? 'sandbox') === 'live' ? 'https://api.africastalking.com' : 'https://api.sandbox.africastalking.com';
    }

    public function configured(): bool
    {
        return ! empty($this->c['username']) && ! empty($this->c['api_key']);
    }

    /** @return array{ok:bool, ref:?string, error:?string, cost_cents:int, segments:int} */
    public function send(Message $m): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'ref' => null, 'error' => 'SMS is not set up (Communications > Settings).', 'cost_cents' => 0, 'segments' => 1];
        }
        $payload = array_filter([
            'username' => $this->c['username'], 'to' => '+'.$m->contact, 'message' => $m->body,
            'from' => $this->c['sender_id'] ?? null, 'bulkSMSMode' => 1,
        ]);
        try {
            $r = Http::asForm()->withHeaders(['apiKey' => $this->c['api_key'], 'Accept' => 'application/json'])->timeout(25)->post($this->host().'/version1/messaging', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'ref' => null, 'error' => 'No answer from Africa\'s Talking.', 'cost_cents' => 0, 'segments' => 1];
        }
        $rec = $r->json('SMSMessageData.Recipients.0');
        if (! $r->successful() && ! $rec) {
            return ['ok' => false, 'ref' => null, 'error' => mb_substr((string) ($r->json('SMSMessageData.Message') ?: $r->body()), 0, 200), 'cost_cents' => 0, 'segments' => 1];
        }
        $code = (int) ($rec['statusCode'] ?? 0);
        $ok = in_array($code, [100, 101, 102], true);
        $cost = (int) round(((float) preg_replace('/[^0-9.]/', '', (string) ($rec['cost'] ?? '0'))) * 100);

        return ['ok' => $ok, 'ref' => $rec['messageId'] ?? null, 'error' => $ok ? null : ($rec['status'] ?? 'Rejected'), 'cost_cents' => $cost, 'segments' => max(1, self::segments($m->body))];
    }

    /** Account balance, e.g. "KES 1234.5000". */
    public function balance(): ?string
    {
        if (! $this->configured()) {
            return null;
        }
        try {
            $r = Http::withHeaders(['apiKey' => $this->c['api_key'], 'Accept' => 'application/json'])->timeout(15)->get($this->host().'/version1/user', ['username' => $this->c['username']]);

            return $r->successful() ? (string) $r->json('UserData.balance') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function test(): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'message' => 'Enter the username and API key first.'];
        }
        $b = $this->balance();

        return $b ? ['ok' => true, 'message' => 'Connected. Balance '.$b.'.'] : ['ok' => false, 'message' => 'Africa\'s Talking did not accept the username and key.'];
    }

    /** GSM-7 messages hold 160 characters (153 when joined); anything else is Unicode: 70 (67). */
    public static function segments(string $text): int
    {
        $gsm = preg_match('/^[\x20-\x7E\n\r£¥€]*$/u', $text) === 1;
        $len = mb_strlen($text);
        if ($gsm) {
            return $len <= 160 ? 1 : (int) ceil($len / 153);
        }

        return $len <= 70 ? 1 : (int) ceil($len / 67);
    }
}
