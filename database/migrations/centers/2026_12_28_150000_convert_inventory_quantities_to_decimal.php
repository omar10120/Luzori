<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_branches', function (Blueprint $table) {
            $table->decimal('stock_quantity', 14, 3)->default(0)->change();
        });

        Schema::table('main_stocks', function (Blueprint $table) {
            $table->decimal('quantity', 14, 3)->default(0)->change();
            $table->decimal('reserved_quantity', 14, 3)->default(0)->change();
        });

        Schema::table('products_inventory_movements', function (Blueprint $table) {
            $table->decimal('quantity', 14, 3)->change();
        });

        Schema::table('stock_issue_items', function (Blueprint $table) {
            $table->decimal('quantity', 14, 3)->change();
        });

        Schema::table('stocktake_products', function (Blueprint $table) {
            $table->decimal('expected_qty', 14, 3)->default(0)->change();
            $table->decimal('counted_qty', 14, 3)->nullable()->change();
            $table->decimal('difference', 14, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_branches', function (Blueprint $table) {
            $table->integer('stock_quantity')->default(0)->change();
        });

        Schema::table('main_stocks', function (Blueprint $table) {
            $table->integer('quantity')->default(0)->change();
            $table->integer('reserved_quantity')->default(0)->change();
        });

        Schema::table('products_inventory_movements', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('stock_issue_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->change();
        });

        Schema::table('stocktake_products', function (Blueprint $table) {
            $table->integer('expected_qty')->default(0)->change();
            $table->integer('counted_qty')->nullable()->change();
            $table->integer('difference')->default(0)->change();
        });
    }
};
