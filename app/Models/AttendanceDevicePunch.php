<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AttendanceDevicePunch extends Model { protected $guarded=[]; protected function casts(): array {return ['punched_at'=>'datetime','imported_at'=>'datetime','raw_record'=>'array'];} public function staff(){return $this->belongsTo(Staff::class);} }
