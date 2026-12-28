<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('center_users')->nullOnDelete();
            $table->string('order_type', 20)->default('takeaway');
            $table->string('status', 30)->default('draft');
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('processing_status', 30)->nullable();
            $table->foreignId('sale_id')->nullable()->unique()->constrained('sales')->nullOnDelete();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount_total', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('idempotency_key')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cafe_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('cafe_menu_items')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('cafe_menu_variants')->nullOnDelete();
            $table->foreignId('recipe_version_id')->nullable()->constrained('cafe_recipe_versions')->nullOnDelete();
            $table->string('item_name');
            $table->string('variant_name')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_item_id')->constrained('cafe_order_items')->cascadeOnDelete();
            $table->foreignId('modifier_id')->nullable()->constrained('cafe_modifiers')->nullOnDelete();
            $table->string('modifier_name');
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('cafe_order_recipe_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->foreignId('cafe_order_item_id')->constrained('cafe_order_items')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('stock_unit', 20)->nullable();
            $table->decimal('quantity', 14, 3);
            $table->decimal('conversion_factor', 18, 8)->default(1);
            $table->string('source', 30)->default('recipe');
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->timestamps();
        });

        Schema::create('cafe_order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('center_users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('method_name');
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending');
            $table->string('confirmation_reference')->nullable();
            $table->string('idempotency_key')->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->foreignId('cafe_order_item_id')->constrained('cafe_order_items')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->string('status', 20)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['cafe_order_item_id', 'product_id']);
        });

        Schema::create('cafe_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('pending');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('inventory_decision', 30)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('center_users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('center_users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_refund_id')->constrained('cafe_refunds')->cascadeOnDelete();
            $table->foreignId('cafe_order_item_id')->constrained('cafe_order_items')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('inventory_decision', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_refund_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_refund_id')->constrained('cafe_refunds')->cascadeOnDelete();
            $table->foreignId('cafe_order_payment_id')->constrained('cafe_order_payments')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('confirmation_reference')->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_refund_payments');
        Schema::dropIfExists('cafe_refund_items');
        Schema::dropIfExists('cafe_refunds');
        Schema::dropIfExists('cafe_stock_reservations');
        Schema::dropIfExists('cafe_order_payments');
        Schema::dropIfExists('cafe_order_status_histories');
        Schema::dropIfExists('cafe_order_recipe_snapshots');
        Schema::dropIfExists('cafe_order_item_modifiers');
        Schema::dropIfExists('cafe_order_items');
        Schema::dropIfExists('cafe_orders');
    }
};
