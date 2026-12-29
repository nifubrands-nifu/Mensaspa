<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->string('wallet_phone', 20)->nullable()->unique();
            $t->string('wallet_token_hash', 64)->nullable()->unique();
            $t->text('wallet_token')->nullable();
            $t->dateTime('loyalty_enrolled_at')->nullable();
            $t->string('wallet_otp_hash', 64)->nullable();
            $t->dateTime('wallet_otp_expires_at')->nullable();
        });

        Schema::create('gift_cards', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->foreignId('buyer_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->foreignId('recipient_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('recipient_name')->nullable();
            $t->string('recipient_phone', 20)->index();
            $t->text('message')->nullable();
            $t->unsignedBigInteger('initial_value_cents');
            $t->unsignedBigInteger('balance_cents')->default(0);
            $t->string('status')->default('pending_payment'); // pending_payment | active | redeemed | cancelled | expired
            $t->dateTime('expires_at')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->string('payment_provider')->nullable();
            $t->string('payment_reference')->nullable()->index();
            $t->timestamps();
            $t->index(['recipient_customer_id', 'status']);
        });

        Schema::create('gift_card_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
            $t->string('type'); // issue | redeem | refund | adjustment
            $t->unsignedBigInteger('amount_cents');
            $t->unsignedBigInteger('balance_after_cents');
            $t->string('reference')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['gift_card_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
        Schema::table('customers', function (Blueprint $t) {
            $t->dropUnique(['wallet_phone']);
            $t->dropUnique(['wallet_token_hash']);
            $t->dropColumn(['wallet_phone', 'wallet_token_hash', 'wallet_token', 'loyalty_enrolled_at', 'wallet_otp_hash', 'wallet_otp_expires_at']);
        });
    }
};
