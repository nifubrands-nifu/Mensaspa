<?php

namespace App\Payments;

use App\Models\Customer;
use App\Models\Order;

class PaymentRequest
{
    public function __construct(
        public string $merchantRef,
        public int $amountCents,
        public string $currency,
        public string $description,
        public string $webhookUrl,
        public array $fields = [],
        public ?int $dueCents = null,
        public ?Order $order = null,
        public ?Customer $customer = null,
    ) {}

    public function amount(): float
    {
        return $this->amountCents / 100;
    }

    public function field(string $key, mixed $default = null): mixed
    {
        $v = $this->fields[$key] ?? null;

        return $v === null || $v === '' ? $default : $v;
    }
}
