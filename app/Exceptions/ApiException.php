<?php

namespace App\Exceptions;

use RuntimeException;

/** A business-rule refusal that the till can show to a person: { ok:false, error, code }. */
class ApiException extends RuntimeException
{
    public function __construct(string $message, public string $codeName = 'REFUSED', public int $status = 422, public array $extra = [])
    {
        parent::__construct($message);
    }

    public function body(): array
    {
        return ['ok' => false, 'error' => $this->getMessage(), 'code' => $this->codeName] + $this->extra;
    }
}
