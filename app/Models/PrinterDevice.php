<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class PrinterDevice extends Model { use SoftDeletes; protected $guarded=[]; protected function casts(): array { return ['configuration'=>'array','is_default'=>'boolean','active'=>'boolean','last_tested_at'=>'datetime']; } }
