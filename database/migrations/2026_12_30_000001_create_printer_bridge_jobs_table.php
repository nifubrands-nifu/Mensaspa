<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('printer_bridge_jobs')) Schema::create('printer_bridge_jobs', function (Blueprint $t) {
            $t->id(); $t->foreignId('printer_device_id')->constrained('printer_devices')->cascadeOnDelete();
            $t->string('job_uid', 64)->unique(); $t->longText('payload_base64'); $t->string('status', 20)->default('queued');
            $t->unsignedInteger('attempts')->default(0); $t->timestamp('claimed_at')->nullable(); $t->timestamp('completed_at')->nullable();
            $t->text('last_error')->nullable(); $t->timestamps(); $t->index(['printer_device_id','status','created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('printer_bridge_jobs'); }
};
