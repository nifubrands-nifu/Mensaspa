<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['fallback' => 'array', 'payload' => 'array', 'segments' => 'integer', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function sender()
    {
        return $this->belongsTo(Staff::class, 'sent_by');
    }
}
