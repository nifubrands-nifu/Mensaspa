<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('printer_devices')) {
            Schema::create('printer_devices', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('device_uid')->unique();
            $t->string('driver', 40); $t->string('category', 40)->default('receipt'); $t->string('connection_type', 30);
            $t->json('configuration')->nullable(); $t->string('location')->nullable(); $t->string('department')->nullable();
            $t->string('status', 30)->default('unverified'); $t->boolean('is_default')->default(false); $t->boolean('active')->default(true);
            $t->timestamp('last_tested_at')->nullable(); $t->string('last_test_result', 30)->nullable(); $t->text('last_test_message')->nullable();
            $t->text('notes')->nullable(); $t->timestamps(); $t->softDeletes(); $t->index(['active','category']);
        });
        }
        if (!Schema::hasTable('attendance_devices')) {
            Schema::create('attendance_devices', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('manufacturer')->default('ZKTeco'); $t->string('model')->nullable();
            $t->string('device_uid')->unique(); $t->string('host')->nullable(); $t->unsignedInteger('port')->default(4370);
            $t->string('protocol', 40)->default('adms_push'); $t->string('push_token_hash', 64)->nullable()->unique();
            $t->string('location')->nullable(); $t->string('department')->nullable(); $t->boolean('active')->default(true);
            $t->unsignedInteger('sync_frequency_minutes')->default(5); $t->timestamp('last_synced_at')->nullable();
            $t->string('connection_status', 30)->default('unknown'); $t->text('last_error')->nullable(); $t->text('notes')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        }
        if (!Schema::hasTable('attendance_device_mappings')) {
            Schema::create('attendance_device_mappings', function (Blueprint $t) {
            $t->id(); $t->foreignId('attendance_device_id')->constrained()->cascadeOnDelete();
            $t->string('device_user_id'); $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->timestamps();
            // Explicit short names keep MySQL index identifiers within its 64-character limit.
            $t->unique(['attendance_device_id','device_user_id'], 'att_dev_user_unique');
            $t->unique(['attendance_device_id','staff_id'], 'att_dev_staff_unique');
        });
        }
        if (!Schema::hasTable('attendance_device_punches')) {
            Schema::create('attendance_device_punches', function (Blueprint $t) {
            $t->id(); $t->foreignId('attendance_device_id')->constrained()->cascadeOnDelete();
            $t->string('device_user_id'); $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('punched_at'); $t->string('original_timestamp')->nullable(); $t->string('punch_type')->nullable();
            $t->string('source_key', 191); $t->json('raw_record')->nullable(); $t->string('processing_status', 30)->default('unmapped');
            $t->text('processing_error')->nullable(); $t->timestamp('imported_at'); $t->timestamps();
            $t->unique(['attendance_device_id','source_key'], 'att_punch_source_unique'); $t->index(['staff_id','punched_at']); $t->index('processing_status');
        });
        }
        if (!Schema::hasTable('attendance_sync_logs')) {
            Schema::create('attendance_sync_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('attendance_device_id')->constrained()->cascadeOnDelete();
            $t->string('method', 30); $t->string('status', 30); $t->unsignedInteger('received_count')->default(0);
            $t->unsignedInteger('imported_count')->default(0); $t->unsignedInteger('duplicate_count')->default(0);
            $t->text('message')->nullable(); $t->timestamp('started_at'); $t->timestamp('finished_at')->nullable(); $t->timestamps();
        });
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('attendance_sync_logs'); Schema::dropIfExists('attendance_device_punches');
        Schema::dropIfExists('attendance_device_mappings'); Schema::dropIfExists('attendance_devices'); Schema::dropIfExists('printer_devices');
    }
};
