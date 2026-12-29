<?php

namespace App\Payments;

class PaymentResult
{
    public const PENDING = 'pending';
    public const SUCCEEDED = 'succeeded';
    public const FAILED = 'failed';

    public function __construct(
        public string $status,
        public ?string $reference = null,
        public ?string $message = null,
        public array $meta = [],
        public ?string $receipt = null,
        public ?string $link = null,
        public ?int $amountCents = null,   // set when a provider settles for a different amount than asked (points redemption)
    ) {}

    public static function pending(?string $reference, string $message, array $meta = [], ?string $link = null): self
    {
        return new self(self::PENDING, $reference, $message, $meta, null, $link);
    }

    public static function succeeded(?string $reference, string $message, array $meta = [], ?string $receipt = null, ?int $amountCents = null): self
    {
        return new self(self::SUCCEEDED, $reference, $message, $meta, $receipt, null, $amountCents);
    }

    public static function failed(string $message, ?string $reference = null, array $meta = []): self
    {
        return new self(self::FAILED, $reference, $message, $meta);
    }
}
