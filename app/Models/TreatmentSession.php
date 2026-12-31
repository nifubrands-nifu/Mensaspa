<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreatmentSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'planned_end_at' => 'datetime', 'ended_at' => 'datetime', 'reminder_sent_at' => 'datetime', 'due_alert_sent_at' => 'datetime', 'extension_requested_at' => 'datetime'];
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function remainingSeconds(): int
    {
        return $this->isRunning() ? (int) now()->diffInSeconds($this->planned_end_at, false) : 0;
    }

    public function toLite(): array
    {
        return [
            'id' => $this->id, 'order_item_id' => $this->order_item_id, 'order_id' => $this->order_id, 'status' => $this->status, 'room_id' => $this->room_id, 'room' => $this->room?->name, 'section' => $this->section?->name,
            'staff_id' => $this->staff_id, 'staff' => $this->staff?->name, 'staff_color' => $this->staff?->color, 'service' => $this->service?->name, 'client' => $this->order?->customer?->name ?? $this->order?->label,
            'started_at' => $this->started_at?->toIso8601String(), 'planned_end_at' => $this->planned_end_at?->toIso8601String(), 'remaining' => $this->remainingSeconds(), 'planned_minutes' => $this->planned_minutes + $this->extra_minutes,
            'extra_minutes' => (int) $this->extra_minutes, 'products' => $this->item?->usages?->map(fn ($u) => ['name' => $u->product?->name ?? 'Product', 'qty' => (float) ($u->actual_qty ?? $u->standard_qty), 'unit' => $u->product?->unit])->values()->all() ?? [], 'extension_requested_steps' => $this->extension_requested_steps, 'actual_minutes' => $this->actual_seconds ? (int) round($this->actual_seconds / 60) : null,
        ];
    }
}
