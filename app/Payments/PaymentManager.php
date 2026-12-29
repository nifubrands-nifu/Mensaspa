<?php

namespace App\Payments;

use App\Models\PaymentProvider as ProviderRow;
use App\Payments\Contracts\PaymentProvider;
use App\Payments\Providers\AirtelProvider;
use App\Payments\Providers\CardProvider;
use App\Payments\Providers\CashProvider;
use App\Payments\Providers\LoyaltyProvider;
use App\Payments\Providers\MpesaProvider;
use App\Payments\Providers\PesapalProvider;
use Illuminate\Support\Str;

/** Registry of payment methods. Adding one means writing a class and listing it here: the till and the reports pick it up from its tender() description. */
class PaymentManager
{
    /** @var array<string, class-string<PaymentProvider>> */
    public const PROVIDERS = [
        'cash' => CashProvider::class,
        'card' => CardProvider::class,
        'mpesa' => MpesaProvider::class,
        'pesapal' => PesapalProvider::class,
        'airtel' => AirtelProvider::class,
        'loyalty' => LoyaltyProvider::class,
    ];

    public function codes(): array
    {
        return array_keys(self::PROVIDERS);
    }

    public function class(string $code): ?string
    {
        return self::PROVIDERS[$code] ?? null;
    }

    /** Create the settings rows once, with cash, card and loyalty on by default. */
    private bool $ensured = false;

    public function ensureRows(): void
    {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        $i = 0;
        foreach (self::PROVIDERS as $code => $class) {
            ProviderRow::firstOrCreate(['code' => $code], [
                'enabled' => in_array($code, ['cash', 'card', 'loyalty'], true),
                'webhook_token' => Str::random(32),
                'sort' => $i++,
            ]);
        }
    }

    public function row(string $code): ?ProviderRow
    {
        $this->ensureRows();

        return ProviderRow::where('code', $code)->first();
    }

    public function make(string $code): ?PaymentProvider
    {
        $class = $this->class($code);
        if (! $class) {
            return null;
        }
        $row = $this->row($code);

        return new $class($row?->settings() ?? []);
    }

    /** Methods switched on, as the till shows them. */
    public function enabledForTill(bool $hasCustomer = false): array
    {
        $this->ensureRows();
        $out = [];
        foreach (ProviderRow::where('enabled', true)->orderBy('sort')->get() as $row) {
            $class = $this->class($row->code);
            if (! $class) {
                continue;
            }
            if ($row->code === 'loyalty' && ! setting('loyalty_enabled')) {
                continue;
            }
            $t = $class::tender();
            $out[] = ['code' => $row->code, 'label' => $class::label()] + $t;
        }

        return $out;
    }

    public function depositMethods(): array
    {
        return array_values(array_filter($this->enabledForTill(), fn ($m) => ! empty($m['deposit_ok'])));
    }

    public function webhookUrl(string $code): string
    {
        $row = $this->row($code);
        if ($code === 'mpesa') {
            return url('/api/cb/'.$row->webhook_token);   // Safaricom rejects callback addresses that contain the word mpesa
        }

        return url('/api/webhooks/payments/'.$code.'/'.$row->webhook_token);
    }
}
