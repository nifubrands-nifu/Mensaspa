<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $table = 'feedback';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['allow_contact' => 'boolean', 'submitted_at' => 'datetime', 'handled_at' => 'datetime'];
    }

    public function items()
    {
        return $this->hasMany(FeedbackItem::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function handler()
    {
        return $this->belongsTo(Staff::class, 'handled_by');
    }
}
