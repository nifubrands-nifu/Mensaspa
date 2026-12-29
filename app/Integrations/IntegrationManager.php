<?php

namespace App\Integrations;

use App\Models\Integration;
use Illuminate\Support\Str;

/** Settings for the outside services that are not payment methods: Africa's Talking SMS, WhatsApp (Meta Cloud API) and KRA eTIMS. Stored encrypted. */
class IntegrationManager
{
    public const LABELS = ['africastalking' => "Africa's Talking SMS", 'whatsapp' => 'WhatsApp Business (Meta)', 'etims' => 'KRA eTIMS'];

    public static function schema(string $code): array
    {
        return match ($code) {
            'africastalking' => [
                ['key' => 'environment', 'label' => 'Environment', 'type' => 'select', 'options' => ['sandbox', 'live'], 'default' => 'sandbox'],
                ['key' => 'username', 'label' => 'Username (use "sandbox" for testing)', 'type' => 'text', 'required' => true],
                ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'required' => true],
                ['key' => 'sender_id', 'label' => 'Sender ID (approved alphanumeric, optional)', 'type' => 'text', 'help' => 'Leave empty to use the shared sender. A branded sender must be registered with Africa\'s Talking first.'],
                ['key' => 'cost_per_segment', 'label' => 'Your price per SMS segment (for cost estimates)', 'type' => 'text', 'default' => '0.80'],
            ],
            'whatsapp' => [
                ['key' => 'access_token', 'label' => 'Permanent access token (system user)', 'type' => 'secret', 'required' => true],
                ['key' => 'phone_number_id', 'label' => 'Phone number ID', 'type' => 'text', 'required' => true],
                ['key' => 'waba_id', 'label' => 'WhatsApp Business Account ID', 'type' => 'text', 'help' => 'Needed to list your approved templates.'],
                ['key' => 'app_secret', 'label' => 'App secret (verifies incoming webhooks)', 'type' => 'secret', 'required' => true],
                ['key' => 'verify_token', 'label' => 'Webhook verify token (you make it up; paste the same in Meta)', 'type' => 'text', 'required' => true],
                ['key' => 'api_version', 'label' => 'Graph API version', 'type' => 'text', 'default' => 'v25.0'],
                ['key' => 'default_language', 'label' => 'Default template language', 'type' => 'text', 'default' => 'en'],
            ],
            'etims' => [
                ['key' => 'environment', 'label' => 'Environment', 'type' => 'select', 'options' => ['sandbox', 'live'], 'default' => 'sandbox'],
                ['key' => 'tin', 'label' => 'Business KRA PIN', 'type' => 'text', 'required' => true],
                ['key' => 'bhf_id', 'label' => 'Branch ID (00 for head office)', 'type' => 'text', 'default' => '00', 'required' => true],
                ['key' => 'dvc_srl_no', 'label' => 'OSCU device serial number approved by KRA', 'type' => 'text', 'required' => true],
                ['key' => 'cmc_key', 'label' => 'Communication key (filled by "Initialise device")', 'type' => 'secret'],
                ['key' => 'trade_name', 'label' => 'Trade name on receipts (20 characters)', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Address on receipts', 'type' => 'text'],
                ['key' => 'top_message', 'label' => 'Receipt top message (20 characters)', 'type' => 'text'],
                ['key' => 'bottom_message', 'label' => 'Receipt bottom message (20 characters)', 'type' => 'text', 'default' => 'Asante sana'],
                ['key' => 'default_class_code', 'label' => 'Default item classification code (UNSPSC) for new items', 'type' => 'text', 'help' => 'Pick the code that matches your services from the list KRA sends (Sync codes). It must be a code KRA accepts.'],
                ['key' => 'auto_submit', 'label' => 'Send every paid sale to KRA automatically', 'type' => 'select', 'options' => ['yes', 'no'], 'default' => 'yes'],
            ],
            default => [],
        };
    }

    private bool $ensured = false;

    public function ensureRows(): void
    {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        foreach (array_keys(self::LABELS) as $code) {
            Integration::firstOrCreate(['code' => $code], ['enabled' => false, 'webhook_token' => Str::random(32)]);
        }
    }

    public function row(string $code): Integration
    {
        $this->ensureRows();

        return Integration::where('code', $code)->firstOrFail();
    }

    public function enabled(string $code): bool
    {
        try {
            return (bool) Integration::where('code', $code)->value('enabled');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Saved settings with the schema defaults filled in. */
    public function settings(string $code): array
    {
        $saved = $this->row($code)->settings();
        foreach (self::schema($code) as $f) {
            if (! isset($saved[$f['key']]) || $saved[$f['key']] === '') {
                if (isset($f['default'])) {
                    $saved[$f['key']] = $f['default'];
                }
            }
        }

        return $saved;
    }

    public function webhookBase(string $code): string
    {
        return url('/api/webhooks/comms/'.$code.'/'.$this->row($code)->webhook_token);
    }
}
