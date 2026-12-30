<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->foreignId('gift_card_id')->nullable()->after('appointment_id')->constrained('gift_cards')->nullOnDelete();
            $t->index(['kind', 'gift_card_id', 'status']);
        });
        Schema::table('gift_card_transactions', function (Blueprint $t) {
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gift_card_transactions', function (Blueprint $t) {
            $t->dropForeign(['payment_id']);
            $t->dropUnique(['idempotency_key']);
            $t->dropColumn(['payment_id', 'idempotency_key']);
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex(['kind', 'gift_card_id', 'status']);
            $t->dropForeign(['gift_card_id']);
            $t->dropColumn('gift_card_id');
        });
    }
};
