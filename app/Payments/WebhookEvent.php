<?php

namespace App\Payments;

class WebhookEvent
{
    public function __construct(public string $reference, public ?PaymentResult $result = null, public array $raw = []) {}
}
