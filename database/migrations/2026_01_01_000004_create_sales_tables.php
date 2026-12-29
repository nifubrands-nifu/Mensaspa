<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('till_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff');
            $t->dateTime('opened_at');
            $t->dateTime('closed_at')->nullable();
            $t->bigInteger('opening_float_cents')->default(0);
            $t->bigInteger('expected_cash_cents')->nullable();
            $t->bigInteger('counted_cash_cents')->nullable();
            $t->bigInteger('variance_cents')->nullable();
            $t->string('status')->default('open');               // open | closed
            $t->text('note')->nullable();
            $t->json('summary')->nullable();                      // frozen Z report at close
            $t->foreignId('closed_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['staff_id', 'status']);
        });

        Schema::create('cash_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shift_id')->constrained('till_shifts')->cascadeOnDelete();
            $t->string('type');                                   // deposit | withdrawal | no_sale | expense | payout
            $t->bigInteger('amount_cents')->default(0);
            $t->string('reason')->nullable();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->timestamps();
        });

        Schema::create('discounts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('percent');               // percent | fixed
            $t->decimal('value', 10, 2);                          // percent, or major units for fixed
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 12)->unique();
            $t->string('token', 40)->unique();                    // lets a guest view or cancel their booking from the email link
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_name');
            $t->string('customer_phone')->nullable();
            $t->string('customer_email')->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('status')->default('booked');              // pending | booked | confirmed | checked_in | in_service | completed | cancelled | no_show
            $t->string('source')->default('pos');                 // pos | online | phone | walk_in
            $t->boolean('any_staff')->default(false);
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('deposit_cents')->default(0);
            $t->unsignedBigInteger('deposit_paid_cents')->default(0);
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->string('cancelled_reason')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->dateTime('reminder_sent_at')->nullable();
            $t->timestamps();
            $t->index(['starts_at', 'status']);
        });

        Schema::create('appointment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained();
            $t->foreignId('variant_id')->nullable()->constrained('service_variants')->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $t->string('name');
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedSmallInteger('duration_min');
            $t->unsignedBigInteger('price_cents');
            $t->timestamps();
            $t->index(['staff_id', 'starts_at']);
            $t->index(['room_id', 'starts_at']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->nullable()->unique();
            $t->string('status')->default('open');                // open | held | paid | void
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->constrained('staff');      // cashier who opened it
            $t->foreignId('assignee_id')->nullable()->constrained('staff')->nullOnDelete();   // default therapist for new lines
            $t->foreignId('shift_id')->nullable()->constrained('till_shifts')->nullOnDelete();
            $t->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('label')->nullable();                      // "Room 2 - Wanjiru"
            $t->bigInteger('subtotal_cents')->default(0);         // sum of lines before discounts
            $t->bigInteger('discount_cents')->default(0);         // line + order discounts
            $t->string('discount_type')->nullable();              // order-level: percent | fixed
            $t->decimal('discount_value', 10, 2)->nullable();
            $t->string('discount_reason')->nullable();
            $t->bigInteger('tier_discount_cents')->default(0);    // loyalty tier discount, included in discount_cents
            $t->boolean('service_charge_on')->default(true);
            $t->bigInteger('service_charge_cents')->default(0);
            $t->bigInteger('tax_cents')->default(0);
            $t->bigInteger('rounding_cents')->default(0);
            $t->bigInteger('total_cents')->default(0);            // what the bill comes to, tip not included
            $t->bigInteger('tip_cents')->default(0);
            $t->foreignId('tip_staff_id')->nullable()->constrained('staff')->nullOnDelete();   // empty: shared by who served
            $t->bigInteger('paid_cents')->default(0);             // successful payments incl. tip
            $t->integer('points_earned')->default(0);
            $t->integer('points_redeemed')->default(0);
            $t->text('notes')->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->string('source')->default('pos');
            $t->dateTime('opened_at');
            $t->dateTime('closed_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->string('void_reason')->nullable();
            $t->timestamps();
            $t->index(['status', 'opened_at']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('type');                                   // service | product
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('service_variants')->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('appointment_item_id')->nullable()->constrained('appointment_items')->nullOnDelete();
            $t->string('name');
            $t->string('variant_name')->nullable();
            $t->unsignedInteger('qty')->default(1);
            $t->bigInteger('unit_price_cents');                   // snapshot
            $t->string('discount_type')->nullable();              // percent | fixed (whole line)
            $t->decimal('discount_value', 10, 2)->nullable();
            $t->bigInteger('discount_cents')->default(0);
            $t->bigInteger('line_cents')->default(0);             // qty * unit - discount
            $t->boolean('tax_exempt')->default(false);
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();   // therapist or seller: earns the commission
            $t->unsignedSmallInteger('duration_min')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('shift_id')->nullable()->constrained('till_shifts')->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->string('kind')->default('sale');                  // sale | deposit
            $t->string('provider');                               // cash | card | mpesa | pesapal | airtel | loyalty
            $t->bigInteger('amount_cents');
            $t->bigInteger('tendered_cents')->nullable();         // cash handed over
            $t->bigInteger('change_cents')->default(0);
            $t->string('status')->default('pending');             // pending | succeeded | failed | cancelled
            $t->string('merchant_ref')->unique();
            $t->string('reference')->nullable()->index();         // provider's id (CheckoutRequestID, OrderTrackingId...)
            $t->string('receipt')->nullable();                    // provider's receipt (MpesaReceiptNumber)
            $t->string('phone')->nullable();
            $t->string('message')->nullable();
            $t->string('redirect_url', 1000)->nullable();
            $t->json('meta')->nullable();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->dateTime('completed_at')->nullable();
            $t->unsignedInteger('checks')->default(0);
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });

        Schema::create('payment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('event');
            $t->json('payload')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('shift_id')->nullable()->constrained('till_shifts')->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->bigInteger('amount_cents');
            $t->string('method')->default('manual');              // cash | manual (paid back outside the system)
            $t->string('reason');
            $t->timestamps();
        });

        Schema::create('payment_providers', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->boolean('enabled')->default(false);
            $t->text('config')->nullable();                       // encrypted JSON
            $t->string('webhook_token', 40);
            $t->boolean('last_test_ok')->nullable();
            $t->string('last_test_message')->nullable();
            $t->timestamp('last_test_at')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payment_providers', 'refunds', 'payment_events', 'payments', 'order_items', 'orders', 'appointment_items', 'appointments', 'discounts', 'cash_movements', 'till_shifts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
