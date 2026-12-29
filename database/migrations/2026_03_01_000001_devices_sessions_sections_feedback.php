<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- paired devices: only these may reach the system ---------------------------------------------------
        Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('kind')->default('till');                     // till | staff | full | display
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();   // a staff phone belongs to one person
            $t->string('token_hash', 64)->unique();
            $t->foreignId('paired_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('paired_at');
            $t->dateTime('last_seen_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->string('user_agent', 300)->nullable();
            $t->dateTime('revoked_at')->nullable();
            $t->foreignId('revoked_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('device_pairings', function (Blueprint $t) {
            $t->id();
            $t->string('code_hash', 64)->unique();
            $t->string('name');
            $t->string('kind')->default('till');
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('expires_at');
            $t->dateTime('used_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });

        // ---- sections of the spa, rooms inside them -------------------------------------------------------------
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('kind')->nullable();                          // massage | facial | nails | sauna | other
            $t->string('color', 9)->default('#00B8D9');
            $t->unsignedInteger('sort')->default(0);
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('rooms', function (Blueprint $t) {
            $t->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->unsignedInteger('sort')->default(0);
        });
        Schema::table('services', function (Blueprint $t) {
            $t->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();   // where it normally happens
            $t->boolean('is_timed')->default(true);                  // gets Start and Stop at the till
            $t->boolean('allow_extension')->default(true);
            $t->unsignedSmallInteger('extension_step_min')->default(15);
            $t->unsignedBigInteger('extension_price_cents')->nullable();   // per step; empty = in proportion to the price
            $t->unsignedSmallInteger('reminder_min')->default(10);   // warn the therapist this long before time is up
        });

        // ---- the clock on a treatment -----------------------------------------------------------------------------
        Schema::create('treatment_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->unique()->constrained('order_items')->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('appointment_item_id')->nullable()->constrained('appointment_items')->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $t->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->string('status')->default('running');                // running | done | cancelled
            $t->unsignedSmallInteger('planned_minutes');
            $t->unsignedSmallInteger('extra_minutes')->default(0);
            $t->dateTime('started_at');
            $t->dateTime('planned_end_at');
            $t->dateTime('ended_at')->nullable();
            $t->unsignedInteger('actual_seconds')->nullable();
            $t->dateTime('reminder_sent_at')->nullable();
            $t->dateTime('due_alert_sent_at')->nullable();
            $t->unsignedTinyInteger('extension_requested_steps')->nullable();
            $t->foreignId('extension_requested_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('extension_requested_at')->nullable();
            $t->foreignId('started_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('stopped_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'planned_end_at']);
            $t->index(['room_id', 'status']);
        });

        // ---- clocking: which device, breaks, lateness ---------------------------------------------------------------
        Schema::table('attendance_sessions', function (Blueprint $t) {
            $t->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->dateTime('break_started_at')->nullable();
            $t->unsignedInteger('break_minutes')->default(0);
            $t->unsignedInteger('late_minutes')->default(0);
            $t->dateTime('scheduled_start')->nullable();
        });

        // ---- customer feedback -------------------------------------------------------------------------------------
        Schema::table('orders', function (Blueprint $t) {
            $t->string('feedback_token', 40)->nullable()->unique();
        });
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('overall');                      // 1 to 5
            $t->text('comment')->nullable();
            $t->boolean('allow_contact')->default(false);            // the client agreed to be contacted about this
            $t->string('status')->default('new');                    // new | seen | resolved
            $t->text('response_note')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('handled_at')->nullable();
            $t->string('ip_hash', 64)->nullable();
            $t->dateTime('submitted_at');
            $t->timestamps();
            $t->index(['overall', 'submitted_at']);
        });
        Schema::create('feedback_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->string('kind');                                      // service | staff | room
            $t->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->string('comment', 500)->nullable();
            $t->index(['kind', 'staff_id']);
            $t->index(['kind', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_items');
        Schema::dropIfExists('feedback');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('feedback_token'));
        Schema::table('attendance_sessions', fn (Blueprint $t) => $t->dropColumn(['device_id', 'break_started_at', 'break_minutes', 'late_minutes', 'scheduled_start']));
        Schema::dropIfExists('treatment_sessions');
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn(['section_id', 'is_timed', 'allow_extension', 'extension_step_min', 'extension_price_cents', 'reminder_min']));
        Schema::table('rooms', fn (Blueprint $t) => $t->dropColumn(['section_id', 'sort']));
        Schema::dropIfExists('sections');
        Schema::dropIfExists('device_pairings');
        Schema::dropIfExists('devices');
    }
};
