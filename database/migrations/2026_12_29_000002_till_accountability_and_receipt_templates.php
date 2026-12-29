<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('staff_adjustments', function (Blueprint $t) {
            $t->foreignId('shift_id')->nullable()->after('staff_id')->constrained('till_shifts')->nullOnDelete();
            $t->foreignId('order_id')->nullable()->after('shift_id')->constrained('orders')->nullOnDelete();
            $t->string('source_key', 100)->nullable()->unique();
            $t->json('metadata')->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dateTime('staff_charged_at')->nullable();
            $t->foreignId('charged_staff_id')->nullable()->constrained('staff')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('charged_staff_id');
            $t->dropColumn('staff_charged_at');
        });
        Schema::table('staff_adjustments', function (Blueprint $t) {
            $t->dropUnique(['source_key']);
            $t->dropConstrainedForeignId('shift_id');
            $t->dropConstrainedForeignId('order_id');
            $t->dropColumn(['source_key', 'metadata']);
        });
    }
};
