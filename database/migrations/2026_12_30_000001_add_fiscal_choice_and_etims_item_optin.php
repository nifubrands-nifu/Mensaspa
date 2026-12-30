<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) { $t->string('etims_mode', 12)->default('non_fiscal')->after('source'); });
        foreach (['services', 'products'] as $table) { Schema::table($table, function (Blueprint $t) { $t->boolean('etims_enabled')->default(true)->after('etims_tax_code'); }); }
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $t) { $t->dropColumn('etims_mode'); });
        foreach (['services', 'products'] as $table) { Schema::table($table, function (Blueprint $t) { $t->dropColumn('etims_enabled'); }); }
    }
};
