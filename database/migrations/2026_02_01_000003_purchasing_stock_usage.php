<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $t) {
            $t->string('whatsapp')->nullable();
            $t->string('kra_pin', 20)->nullable();
            $t->unsignedSmallInteger('payment_terms_days')->default(0);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('pack_size', 12, 3)->nullable();                          // units in one bought pack, e.g. 500 ml per bottle
        });
        Schema::table('service_consumables', function (Blueprint $t) {
            $t->boolean('scale_by_duration')->default(false);                      // a 90 minute session uses 1.5x the 60 minute amount
            $t->boolean('required')->default(true);
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->dateTime('usage_confirmed_at')->nullable();
        });

        // ---- what a treatment really used, per treatment and per therapist ------------------------------------
        Schema::create('order_item_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->decimal('standard_qty', 12, 3)->default(0);                         // what the recipe says
            $t->decimal('actual_qty', 12, 3)->default(0);                           // what the therapist recorded
            $t->boolean('extra')->default(false);                                   // added at the till, not in the recipe
            $t->unsignedBigInteger('unit_cost_cents')->default(0);                  // cost per unit when it was used
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('posted_at')->nullable();                                   // stock was taken off
            $t->timestamps();
            $t->index(['product_id', 'created_at']);
            $t->index(['staff_id', 'created_at']);
        });

        // ---- purchasing --------------------------------------------------------------------------------------
        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('supplier_id')->constrained();
            $t->string('status')->default('draft');                                 // draft | pending_approval | approved | sent | partial | received | cancelled
            $t->date('ordered_on');
            $t->date('expected_on')->nullable();
            $t->unsignedBigInteger('subtotal_cents')->default(0);
            $t->unsignedBigInteger('tax_cents')->default(0);
            $t->unsignedBigInteger('total_cents')->default(0);
            $t->string('reference')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('approved_at')->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->decimal('received_qty', 12, 3)->default(0);
            $t->unsignedBigInteger('unit_cost_cents');
            $t->decimal('tax_rate', 5, 2)->default(0);
        });
        Schema::create('goods_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->constrained();
            $t->string('delivery_note')->nullable();
            $t->string('invoice_no')->nullable();
            $t->date('received_on');
            $t->unsignedBigInteger('total_cents')->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('received_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('goods_receipt_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->unsignedBigInteger('unit_cost_cents');
        });
        Schema::create('supplier_bills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number');
            $t->date('bill_date');
            $t->date('due_date')->nullable();
            $t->unsignedBigInteger('amount_cents');
            $t->unsignedBigInteger('paid_cents')->default(0);
            $t->string('status')->default('open');                                   // open | partial | paid | void
            $t->string('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_bill_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->constrained();
            $t->unsignedBigInteger('amount_cents');
            $t->string('method')->default('bank');                                   // cash | mpesa | bank | cheque
            $t->string('reference')->nullable();
            $t->date('paid_on');
            $t->foreignId('paid_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
        });

        // ---- stock takes ---------------------------------------------------------------------------------------
        Schema::create('stock_takes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status')->default('counting');                                // counting | posted | cancelled
            $t->string('scope')->default('all');                                      // all | retail | consumable
            $t->foreignId('started_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->foreignId('posted_by')->nullable()->constrained('staff')->nullOnDelete();
            $t->dateTime('posted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('stock_take_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_take_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('expected_qty', 12, 3);
            $t->decimal('counted_qty', 12, 3)->nullable();
            $t->unsignedBigInteger('unit_cost_cents')->default(0);
            $t->string('note')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['stock_take_items', 'stock_takes', 'supplier_payments', 'supplier_bills', 'goods_receipt_items', 'goods_receipts', 'purchase_order_items', 'purchase_orders', 'order_item_usages'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('usage_confirmed_at'));
        Schema::table('service_consumables', fn (Blueprint $t) => $t->dropColumn(['scale_by_duration', 'required']));
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn(['whatsapp', 'kra_pin', 'payment_terms_days']));
    }
};
