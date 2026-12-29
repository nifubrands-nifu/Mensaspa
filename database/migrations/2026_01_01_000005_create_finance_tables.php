<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 16)->unique();
            $t->foreignId('staff_id')->constrained('staff');
            $t->date('period_start');
            $t->date('period_end');
            $t->decimal('hours_worked', 8, 2)->default(0);
            $t->bigInteger('base_cents')->default(0);
            $t->bigInteger('hourly_cents')->default(0);
            $t->bigInteger('commission_cents')->default(0);
            $t->bigInteger('tips_cents')->default(0);
            $t->bigInteger('service_charge_cents')->default(0);
            $t->bigInteger('bonus_cents')->default(0);
            $t->bigInteger('deduction_cents')->default(0);
            $t->bigInteger('net_cents')->default(0);
            $t->string('status')->default('draft');              // draft | paid | void
            $t->string('method')->nullable();                     // cash | mpesa | bank
            $t->string('reference')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->foreignId('paid_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['staff_id', 'period_start']);
        });

        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff');
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $t->string('kind');                                   // service | product | tip | service_charge
            $t->bigInteger('base_cents')->default(0);
            $t->string('rate_type')->nullable();                  // percent | fixed | share
            $t->decimal('rate_value', 10, 2)->nullable();
            $t->bigInteger('amount_cents');                       // negative on refunds
            $t->string('status')->default('pending');             // pending | paid | void
            $t->foreignId('payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $t->unsignedBigInteger('reverses_id')->nullable()->index();   // set on the negative row a refund creates
            $t->string('note')->nullable();
            $t->dateTime('earned_at');
            $t->timestamps();
            $t->index(['staff_id', 'status', 'earned_at']);
        });

        Schema::create('staff_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff');
            $t->string('type');                                   // bonus | deduction | advance
            $t->bigInteger('amount_cents');
            $t->string('reason')->nullable();
            $t->date('date');
            $t->foreignId('payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('kind')->default('operating');             // operating | stock | utilities | rent | marketing | other
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->foreignId('category_id')->constrained('expense_categories');
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->string('payee')->nullable();
            $t->string('description');
            $t->unsignedBigInteger('amount_cents');
            $t->string('method')->default('cash');               // cash | mpesa | bank | card | credit
            $t->string('reference')->nullable();
            $t->string('receipt_path')->nullable();
            $t->string('status')->default('approved');            // pending | approved | rejected
            $t->boolean('from_till')->default(false);             // paid from the open till (cash)
            $t->foreignId('shift_id')->nullable()->constrained('till_shifts')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('approved_at')->nullable();
            $t->timestamps();
            $t->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'expense_categories', 'staff_adjustments', 'commissions', 'payouts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
