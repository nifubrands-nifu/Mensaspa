<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function log(string $event, ?Model $entity = null, array $meta = [], ?int $staffId = null): void
    {
        try {
            AuditLog::create([
                'staff_id' => $staffId ?? auth()->id(),
                'event' => $event,
                'entity_type' => $entity ? class_basename($entity) : null,
                'entity_id' => $entity?->getKey(),
                'meta' => $meta ?: null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e); // an audit write must never break a sale
        }
    }
}
