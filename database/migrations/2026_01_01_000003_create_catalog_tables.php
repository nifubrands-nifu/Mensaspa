<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('kind')->default('service');               // service | retail
            $t->string('color', 9)->default('#00B8D9');
            $t->string('icon')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->nullable();                       // massage | facial | couples | sauna | nails ...
            $t->unsignedTinyInteger('capacity')->default(1);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('service_categories')->cascadeOnDelete();
            $t->string('name');
            $t->string('code')->nullable();
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('duration_min')->default(60);
            $t->unsignedSmallInteger('buffer_min')->default(10);   // clean-up time after the session
            $t->unsignedBigInteger('price_cents')->default(0);
            $t->unsignedBigInteger('deposit_cents')->default(0);
            $t->string('commission_type')->nullable();             // percent | fixed ; null = use the staff or business rate
            $t->decimal('commission_value', 10, 2)->nullable();    // percent, or amount (major units) for fixed
            $t->boolean('tax_exempt')->default(false);
            $t->boolean('is_addon')->default(false);               // add-on: no time of its own, sold on top of another service
            $t->boolean('online_bookable')->default(true);
            $t->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();   // required room (leave empty = any)
            $t->string('room_type')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('service_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->string('name');                                   // "90 min", "Couples"
            $t->unsignedSmallInteger('duration_min');
            $t->unsignedBigInteger('price_cents');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('staff_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->string('commission_type')->nullable();            // overrides the service rate for this person
            $t->decimal('commission_value', 10, 2)->nullable();
            $t->unsignedBigInteger('price_cents')->nullable();    // senior therapist price
            $t->unique(['staff_id', 'service_id']);
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();   // retail tiles on the POS
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->string('name');
            $t->string('sku')->nullable()->unique();
            $t->string('barcode')->nullable()->index();
            $t->string('kind')->default('retail');                // retail (sold) | consumable (used in treatments) | both
            $t->string('unit')->default('pc');                    // pc | ml | g | bottle | roll ...
            $t->unsignedBigInteger('price_cents')->default(0);
            $t->unsignedBigInteger('cost_cents')->default(0);     // per unit
            $t->decimal('stock_qty', 12, 3)->default(0);
            $t->decimal('reorder_level', 12, 3)->default(0);
            $t->decimal('reorder_qty', 12, 3)->default(0);
            $t->boolean('track_stock')->default(true);
            $t->boolean('tax_exempt')->default(false);
            $t->string('commission_type')->nullable();
            $t->decimal('commission_value', 10, 2)->nullable();
            $t->string('location')->nullable();                   // shelf / store room
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('service_consumables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 12, 3);                            // per session, in the product's unit
            $t->unique(['service_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('type');                                   // purchase | sale | usage | adjustment | damage | return | opening
            $t->decimal('qty', 12, 3);                            // signed: + in, - out
            $t->unsignedBigInteger('unit_cost_cents')->default(0);
            $t->decimal('balance_after', 12, 3)->default(0);
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $t->timestamps();
            $t->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'service_consumables', 'products', 'suppliers', 'staff_services', 'service_variants', 'services', 'rooms', 'service_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
