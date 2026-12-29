<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- roles you can edit, and per-person exceptions -------------------------------------------
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->json('perms');                                     // ["pos.sell", ...] or ["*"]
            $t->decimal('max_discount_percent', 5, 2)->nullable(); // above this a supervisor PIN is needed; null = no limit
            $t->unsignedBigInteger('max_refund_cents')->nullable();
            $t->unsignedBigInteger('max_price_override_cents')->nullable();
            $t->boolean('needs_clock_in')->default(true);          // must be clocked in to use the till
            $t->boolean('backoffice')->default(false);             // may open /admin from the till menu
            $t->boolean('is_system')->default(false);              // owner cannot be edited or deleted
            $t->timestamps();
        });
        Schema::create('staff_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->string('perm');
            $t->string('effect');                                   // allow | deny
            $t->unique(['staff_id', 'perm']);
        });
        Schema::table('staff', function (Blueprint $t) {
            $t->string('kra_pin', 20)->nullable();
            $t->string('national_id', 30)->nullable();
            $t->string('nssf_no', 30)->nullable();
            $t->string('shif_no', 30)->nullable();
            $t->boolean('statutory_enabled')->default(false);       // payroll deducts PAYE, NSSF, SHIF, housing levy
            $t->boolean('whatsapp_opt_in')->default(true);          // staff notifications
            $t->unsignedTinyInteger('failed_logins')->default(0);
            $t->dateTime('locked_until')->nullable();
            $t->dateTime('last_login_at')->nullable();
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->string('kra_pin', 20)->nullable();
            $t->boolean('sms_opt_out')->default(false);
            $t->boolean('whatsapp_opt_in')->default(false);
            $t->string('preferred_channel')->default('auto');       // auto | whatsapp | sms | none
            $t->dateTime('opted_out_at')->nullable();
            $t->dateTime('last_inbound_at')->nullable();            // opens the 24 hour WhatsApp window
        });

        // ---- communications hub -----------------------------------------------------------------------
        Schema::create('integrations', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();                           // africastalking | whatsapp | etims
            $t->boolean('enabled')->default(false);
            $t->text('config')->nullable();                         // encrypted JSON
            $t->string('webhook_token', 40);
            $t->boolean('last_test_ok')->nullable();
            $t->string('last_test_message')->nullable();
            $t->timestamp('last_test_at')->nullable();
            $t->timestamps();
        });
        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->string('event');                                    // booking_confirmed, booking_reminder ...
            $t->string('audience')->default('customer');            // customer | staff | supplier | manager
            $t->string('name');
            $t->text('sms_body')->nullable();
            $t->text('whatsapp_body')->nullable();                  // free-form text when the 24 hour window is open
            $t->string('wa_template')->nullable();                  // the name Meta approved
            $t->string('wa_language', 10)->default('en');
            $t->json('wa_params')->nullable();                      // ["first_name","date","time"] in the order the template expects
            $t->json('channels')->nullable();                       // ["whatsapp","sms"] tried in order
            $t->boolean('is_marketing')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['event', 'audience']);
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('channel')->default('sms');                 // sms | whatsapp | both
            $t->json('segment');
            $t->text('body');
            $t->string('wa_template')->nullable();
            $t->string('wa_language', 10)->default('en');
            $t->json('wa_params')->nullable();
            $t->string('status')->default('draft');                // draft | scheduled | sending | done | cancelled
            $t->dateTime('scheduled_at')->nullable();
            $t->unsignedInteger('total')->default(0);
            $t->unsignedInteger('sent')->default(0);
            $t->unsignedInteger('failed')->default(0);
            $t->unsignedInteger('delivered')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->string('channel');                                  // sms | whatsapp | email
            $t->string('direction')->default('out');                // out | in
            $t->string('contact', 30)->index();                     // digits only: 254712345678
            $t->string('contact_name')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();   // when the recipient is staff
            $t->unsignedBigInteger('appointment_id')->nullable()->index();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('purchase_order_id')->nullable();
            $t->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event')->nullable();
            $t->text('body');
            $t->string('wa_template')->nullable();
            $t->string('status')->default('queued');                // queued | sent | delivered | read | failed | received
            $t->string('provider_ref')->nullable()->index();
            $t->string('error')->nullable();
            $t->unsignedInteger('cost_cents')->default(0);
            $t->unsignedTinyInteger('segments')->default(1);
            $t->json('fallback')->nullable();                       // channels still to try if this one fails
            $t->json('payload')->nullable();                        // template id, variables and the WhatsApp template parameters
            $t->dateTime('sent_at')->nullable();
            $t->dateTime('delivered_at')->nullable();
            $t->dateTime('read_at')->nullable();                    // staff opened an inbound message
            $t->foreignId('sent_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('integrations');
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['kra_pin', 'sms_opt_out', 'whatsapp_opt_in', 'preferred_channel', 'opted_out_at', 'last_inbound_at']));
        Schema::table('staff', fn (Blueprint $t) => $t->dropColumn(['kra_pin', 'national_id', 'nssf_no', 'shif_no', 'statutory_enabled', 'whatsapp_opt_in', 'failed_logins', 'locked_until', 'last_login_at']));
        Schema::dropIfExists('staff_permissions');
        Schema::dropIfExists('roles');
    }
};
