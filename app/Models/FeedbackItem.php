<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function feedback()
    {
        return $this->belongsTo(Feedback::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
}
