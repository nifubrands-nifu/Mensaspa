<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gift_card_checkout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->text('gift_card_code')->nullable();
            $table->unsignedBigInteger('amount_cents')->nullable();
            $table->string('status', 24)->default('waiting');
            $table->timestamp('expires_at')->index();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('idempotency_key', 80)->unique();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('gift_card_checkout_sessions'); }
};
