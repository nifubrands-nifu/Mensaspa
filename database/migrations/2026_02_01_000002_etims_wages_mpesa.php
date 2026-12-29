<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- KRA eTIMS ------------------------------------------------------------------------------------
        foreach (['services', 'products'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('etims_item_code', 20)->nullable()->unique();
                $t->string('etims_class_code', 12)->nullable();
                $t->string('etims_tax_code', 1)->default('B');                 // A exempt, B 16%, C zero rated, D non-VAT, E 8%
                $t->string('etims_pkg_unit', 4)->default('NT');
                $t->string('etims_qty_unit', 4)->default('U');
                $t->dateTime('etims_registered_at')->nullable();
                $t->string('etims_error')->nullable();
            });
        }
        Schema::create('etims_codes', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 30)->index();                                  // item_class | pkg_unit | qty_unit | tax | payment | refund_reason ...
            $t->string('code', 30);
            $t->string('name');
            $t->string('extra')->nullable();
            $t->unique(['kind', 'code']);
        });
        Schema::create('etims_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('invc_no')->unique();                       // gap-free KRA sequence for this branch
            $t->unsignedBigInteger('org_invc_no')->nullable();                 // original invoice when this is a credit note
            $t->string('type', 1)->default('S');                               // S sale | R credit note
            $t->string('status')->default('pending');                          // pending | sent | rejected | uncertain
            $t->json('request')->nullable();
            $t->json('response')->nullable();
            $t->string('rcpt_no')->nullable();
            $t->string('tot_rcpt_no')->nullable();
            $t->string('intrl_data')->nullable();
            $t->string('rcpt_sign')->nullable();
            $t->string('sdc_id')->nullable();
            $t->string('mrc_no')->nullable();
            $t->string('sdc_datetime')->nullable();
            $t->string('qr_url', 500)->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->string('last_error', 500)->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->timestamps();
        });

        // ---- wages: statutory and settlement ---------------------------------------------------------------
        Schema::table('payouts', function (Blueprint $t) {
            $t->bigInteger('gross_cents')->default(0);
            $t->bigInteger('taxable_cents')->default(0);
            $t->bigInteger('paye_cents')->default(0);
            $t->bigInteger('nssf_cents')->default(0);
            $t->bigInteger('shif_cents')->default(0);
            $t->bigInteger('ahl_cents')->default(0);
            $t->bigInteger('relief_cents')->default(0);
            $t->bigInteger('employer_nssf_cents')->default(0);
            $t->bigInteger('employer_ahl_cents')->default(0);
            $t->bigInteger('nita_cents')->default(0);
            $t->boolean('statutory_applied')->default(false);
            $t->foreignId('approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('approved_at')->nullable();
        });
        Schema::create('payout_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payout_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('staff');
            $t->string('method');                                              // mpesa_b2c | bank | cash | manual
            $t->bigInteger('amount_cents');
            $t->string('phone')->nullable();
            $t->string('status')->default('pending');                          // pending | succeeded | failed | timeout
            $t->string('originator_id')->nullable()->unique();                 // OriginatorConversationID, also protects against paying twice
            $t->string('conversation_id')->nullable()->index();
            $t->string('transaction_id')->nullable();                          // M-Pesa receipt
            $t->string('result_code')->nullable();
            $t->string('result_desc', 500)->nullable();
            $t->json('raw')->nullable();
            $t->unsignedTinyInteger('attempt')->default(1);
            $t->foreignId('initiated_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('mpesa_c2b_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('trans_id')->unique();
            $t->string('trans_type')->nullable();
            $t->bigInteger('amount_cents');
            $t->string('msisdn')->nullable();
            $t->string('bill_ref')->nullable()->index();
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('short_code')->nullable();
            $t->string('trans_time')->nullable();
            $t->string('status')->default('unmatched');                         // unmatched | matched | ignored
            $t->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->json('raw')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_c2b_transactions');
        Schema::dropIfExists('payout_payments');
        Schema::table('payouts', fn (Blueprint $t) => $t->dropColumn(['gross_cents', 'taxable_cents', 'paye_cents', 'nssf_cents', 'shif_cents', 'ahl_cents', 'relief_cents', 'employer_nssf_cents', 'employer_ahl_cents', 'nita_cents', 'statutory_applied', 'approved_by', 'approved_at']));
        Schema::dropIfExists('etims_invoices');
        Schema::dropIfExists('etims_codes');
    }
};
