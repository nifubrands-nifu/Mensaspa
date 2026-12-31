<?php

namespace App\Services\Comms;

use App\Integrations\IntegrationManager;
use App\Models\Message;
use Illuminate\Support\Facades\Http;

/** WhatsApp Business through Meta's Cloud API. Free text only inside the 24 hour window the client opened; otherwise an approved template. */
class WhatsAppCloud
{
    private array $c;

    public function __construct(private IntegrationManager $integrations)
    {
        $this->c = $integrations->settings('whatsapp');
    }

    public function configured(): bool
    {
        return ! empty($this->c['access_token']) && ! empty($this->c['phone_number_id']);
    }

    private function base(): string
    {
        return 'https://graph.facebook.com/'.($this->c['api_version'] ?? 'v25.0');
    }

    public function language(): string
    {
        return (string) ($this->c['default_language'] ?? 'en');
    }

    /** @param array|null $template ['name'=>, 'language'=>, 'params'=>[..strings..]] */
    public function send(Message $m, ?array $template = null): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'ref' => null, 'error' => 'WhatsApp is not set up (Communications > Settings).', 'code' => null];
        }
        $payload = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $m->contact];
        if ($template) {
            $payload['type'] = 'template';
            $payload['template'] = ['name' => $template['name'], 'language' => ['code' => $template['language'] ?: $this->language()]];
            if (! empty($template['params'])) {
                $parameters = [];
                foreach ($template['params'] as $key => $value) {
                    $parameter = ['type' => 'text', 'text' => mb_substr((string) $value, 0, 900) ?: '-'];
                    if (! empty($template['named_params']) && is_string($key)) $parameter['parameter_name'] = $key;
                    $parameters[] = $parameter;
                }
                $payload['template']['components'] = [['type' => 'body', 'parameters' => $parameters]];
            }
        } else {
            $payload['type'] = 'text';
            $payload['text'] = ['preview_url' => false, 'body' => $m->body];
        }
        try {
            $r = Http::withToken($this->c['access_token'])->acceptJson()->timeout(25)->post($this->base().'/'.$this->c['phone_number_id'].'/messages', $payload);
        } catch (\Throwable) {
            return ['ok' => false, 'ref' => null, 'error' => 'No answer from WhatsApp.', 'code' => null];
        }
        $id = $r->json('messages.0.id');
        if ($r->successful() && $id) {
            return ['ok' => true, 'ref' => $id, 'error' => null, 'code' => null];
        }

        return ['ok' => false, 'ref' => null, 'error' => mb_substr((string) ($r->json('error.error_data.details') ?: $r->json('error.message') ?: 'WhatsApp refused the message.'), 0, 240), 'code' => $r->json('error.code')];
    }

    /** Send a PDF receipt as a WhatsApp document using a short-lived signed public URL. */
    public function sendDocument(string $to, string $documentUrl, string $filename, string $caption): array
    {
        if (! $this->configured()) return ['ok' => false, 'ref' => null, 'error' => 'WhatsApp is not set up (Communications > Settings).', 'code' => null];
        try {
            $r = Http::withToken($this->c['access_token'])->acceptJson()->timeout(25)->post($this->base().'/'.$this->c['phone_number_id'].'/messages', [
                'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'document',
                'document' => ['link' => $documentUrl, 'filename' => $filename, 'caption' => mb_substr($caption, 0, 1024)],
            ]);
        } catch (\Throwable) { return ['ok' => false, 'ref' => null, 'error' => 'No answer from WhatsApp.', 'code' => null]; }
        $id = $r->json('messages.0.id');
        if ($r->successful() && $id) return ['ok' => true, 'ref' => $id, 'error' => null, 'code' => null];
        return ['ok' => false, 'ref' => null, 'error' => mb_substr((string) ($r->json('error.error_data.details') ?: $r->json('error.message') ?: 'WhatsApp refused the document.'), 0, 240), 'code' => $r->json('error.code')];
    }

    /** Send a PDF through an approved Meta document-header template (works outside the 24-hour window). */
    public function sendDocumentTemplate(string $to, string $documentUrl, string $filename, string $templateName, string $language, array $bodyParams = []): array
    {
        if (! $this->configured()) return ['ok' => false, 'ref' => null, 'error' => 'WhatsApp is not set up (Communications > Settings).', 'code' => null];
        $components = [['type' => 'header', 'parameters' => [['type' => 'document', 'document' => ['link' => $documentUrl, 'filename' => $filename]]]]];
        if ($bodyParams) {
            $bodyParameters = [];
            foreach ($bodyParams as $name => $value) {
                $parameter = ['type' => 'text', 'text' => mb_substr((string) $value, 0, 900) ?: '-'];
                if (is_string($name)) $parameter['parameter_name'] = $name;
                $bodyParameters[] = $parameter;
            }
            $components[] = ['type' => 'body', 'parameters' => $bodyParameters];
        }
        try {
            $r = Http::withToken($this->c['access_token'])->acceptJson()->timeout(25)->post($this->base().'/'.$this->c['phone_number_id'].'/messages', [
                'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'template',
                'template' => ['name' => $templateName, 'language' => ['code' => $language ?: $this->language()], 'components' => $components],
            ]);
        } catch (\Throwable) { return ['ok' => false, 'ref' => null, 'error' => 'No answer from WhatsApp.', 'code' => null]; }
        $id = $r->json('messages.0.id');
        if ($r->successful() && $id) return ['ok' => true, 'ref' => $id, 'error' => null, 'code' => null];
        return ['ok' => false, 'ref' => null, 'error' => mb_substr((string) ($r->json('error.error_data.details') ?: $r->json('error.message') ?: 'WhatsApp refused the document template.'), 0, 240), 'code' => $r->json('error.code')];
    }

    /** Approved templates, for the mapping screen. */
    public function templates(): array
    {
        if (! $this->configured() || empty($this->c['waba_id'])) {
            return [];
        }
        try {
            $r = Http::withToken($this->c['access_token'])->acceptJson()->timeout(20)->get($this->base().'/'.$this->c['waba_id'].'/message_templates', ['fields' => 'name,language,status,category,components', 'limit' => 100]);

            return $r->successful() ? ($r->json('data') ?: []) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function test(): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'message' => 'Enter the access token and phone number ID first.'];
        }
        try {
            $r = Http::withToken($this->c['access_token'])->acceptJson()->timeout(15)->get($this->base().'/'.$this->c['phone_number_id'], ['fields' => 'display_phone_number,verified_name,quality_rating']);
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'No answer from Meta.'];
        }
        if (! $r->successful()) {
            return ['ok' => false, 'message' => (string) ($r->json('error.message') ?: 'Meta rejected the token or phone number ID.')];
        }

        return ['ok' => true, 'message' => 'Connected to '.($r->json('verified_name') ?: 'WhatsApp').' '.($r->json('display_phone_number') ?: '').' (quality '.($r->json('quality_rating') ?: '?').').'];
    }

    /** Meta signs every event with the app secret. */
    public function verifySignature(string $raw, ?string $header): bool
    {
        $secret = (string) ($this->c['app_secret'] ?? '');
        if ($secret === '' || ! $header || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $header);
    }

    public function verifyToken(): string
    {
        return (string) ($this->c['verify_token'] ?? '');
    }
}
