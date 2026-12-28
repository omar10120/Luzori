<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('cafe_menu_variants')->cascadeOnDelete();
            $table->string('recipe_key', 50)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cafe_recipe_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('cafe_recipes')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 20)->default('draft');
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->timestamps();
            $table->unique(['recipe_id', 'version_no']);
        });

        Schema::create('cafe_recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_version_id')->constrained('cafe_recipe_versions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->string('unit', 20);
            $table->boolean('is_optional')->default(false);
            $table->timestamps();
        });

        Schema::create('cafe_modifier_recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_id')->constrained('cafe_modifiers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->string('unit', 20);
            $table->string('effect', 20)->default('add');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_modifier_recipe_items');
        Schema::dropIfExists('cafe_recipe_items');
        Schema::dropIfExists('cafe_recipe_versions');
        Schema::dropIfExists('cafe_recipes');
    }
};
