<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('staff', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable()->unique();
            $t->string('phone')->nullable();
            $t->string('password')->nullable();
            $t->string('pin_index', 64)->nullable()->unique();   // HMAC of the PIN: lets a PIN find its owner without storing it
            $t->string('role')->default('therapist');
            $t->string('job_title')->nullable();
            $t->string('color', 9)->default('#00B8D9');           // colour in the appointment book
            $t->boolean('is_therapist')->default(true);          // appears in the appointment book and can be booked
            $t->boolean('bookable_online')->default(true);
            $t->boolean('active')->default(true);
            $t->string('pay_type')->default('commission');       // commission | salary | salary_commission | hourly
            $t->unsignedBigInteger('base_salary_cents')->default(0);   // per month
            $t->unsignedBigInteger('hourly_rate_cents')->default(0);
            $t->decimal('service_commission_rate', 5, 2)->nullable();  // percent; null = business default
            $t->decimal('product_commission_rate', 5, 2)->nullable();
            $t->date('hired_on')->nullable();
            $t->text('bio')->nullable();
            $t->string('payout_method')->nullable();             // mpesa | bank | cash
            $t->string('payout_account')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('staff_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday');                  // 0 = Sunday ... 6 = Saturday
            $t->time('starts_at');
            $t->time('ends_at');
            $t->timestamps();
            $t->index(['staff_id', 'weekday']);
        });

        Schema::create('staff_time_off', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('type')->default('leave');                // leave | sick | training | blocked
            $t->string('reason')->nullable();
            $t->timestamps();
        });

        Schema::create('attendance_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->dateTime('clock_in_at');
            $t->dateTime('clock_out_at')->nullable();
            $t->string('method')->default('pin');                // pin | pos | manual
            $t->string('note')->nullable();
            $t->foreignId('adjusted_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['staff_id', 'clock_in_at']);
        });

        Schema::create('loyalty_tiers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedBigInteger('min_lifetime_spend_cents')->default(0);
            $t->decimal('earn_multiplier', 4, 2)->default(1);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->string('color', 9)->default('#A58878');
            $t->string('perks')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable()->index();
            $t->string('email')->nullable()->index();
            $t->date('birthday')->nullable();
            $t->string('gender')->nullable();
            $t->text('notes')->nullable();                        // allergies, pressure preference, contraindications
            $t->string('source')->nullable();                     // walk-in | online | referral | instagram ...
            $t->string('card_number')->nullable()->unique();      // loyalty card / member number
            $t->integer('points_balance')->default(0);
            $t->unsignedBigInteger('lifetime_spend_cents')->default(0);
            $t->unsignedInteger('visits')->default(0);
            $t->foreignId('loyalty_tier_id')->nullable()->constrained('loyalty_tiers')->nullOnDelete();
            $t->foreignId('preferred_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->boolean('marketing_opt_in')->default(false);
            $t->boolean('active')->default(true);
            $t->dateTime('last_visit_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('loyalty_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('type');                                   // earn | redeem | bonus | adjust | reverse | expire
            $t->integer('points');
            $t->integer('balance_after');
            $t->string('note')->nullable();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->string('event')->index();
            $t->string('entity_type')->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'loyalty_transactions', 'customers', 'loyalty_tiers', 'attendance_sessions', 'staff_time_off', 'staff_schedules', 'staff', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
