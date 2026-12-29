<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class AttendanceDevice extends Model { use SoftDeletes; protected $guarded=[]; protected function casts(): array { return ['active'=>'boolean','last_synced_at'=>'datetime']; } public function mappings(){return $this->hasMany(AttendanceDeviceMapping::class);} public function punches(){return $this->hasMany(AttendanceDevicePunch::class);} }
