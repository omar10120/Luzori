<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cafe_category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_category_id')->constrained('cafe_categories')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->unique(['cafe_category_id', 'locale']);
        });

        Schema::create('cafe_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('cafe_categories')->restrictOnDelete();
            $table->string('sku')->nullable();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->string('tax_mode', 20)->default('inclusive');
            $table->unsignedInteger('prep_seconds')->default(180);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cafe_menu_item_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->text('description')->nullable();
            $table->unique(['cafe_menu_item_id', 'locale']);
        });

        Schema::create('cafe_menu_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->string('code', 20);
            $table->decimal('price', 10, 2);
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('prep_seconds')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['menu_item_id', 'code']);
        });

        Schema::create('cafe_modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_select')->default(0);
            $table->unsignedInteger('max_select')->default(1);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cafe_modifier_group_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_modifier_group_id')->constrained('cafe_modifier_groups')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->unique(['cafe_modifier_group_id', 'locale'], 'cafe_mod_group_locale_unique');
        });

        Schema::create('cafe_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('cafe_modifier_groups')->cascadeOnDelete();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('cafe_modifier_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_modifier_id')->constrained('cafe_modifiers')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->unique(['cafe_modifier_id', 'locale']);
        });

        Schema::create('cafe_menu_item_modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained('cafe_modifier_groups')->cascadeOnDelete();
            $table->unique(['menu_item_id', 'modifier_group_id'], 'cafe_item_mod_group_unique');
        });

        Schema::create('cafe_branch_menu_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->timestamp('suspended_until')->nullable();
            $table->timestamps();
            $table->unique(['branch_id', 'menu_item_id']);
        });

        Schema::create('cafe_branch_variant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('cafe_menu_variants')->cascadeOnDelete();
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['branch_id', 'variant_id']);
        });

        Schema::create('cafe_branch_modifier_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('modifier_id')->constrained('cafe_modifiers')->cascadeOnDelete();
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['branch_id', 'modifier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_branch_modifier_settings');
        Schema::dropIfExists('cafe_branch_variant_settings');
        Schema::dropIfExists('cafe_branch_menu_settings');
        Schema::dropIfExists('cafe_menu_item_modifier_groups');
        Schema::dropIfExists('cafe_modifier_translations');
        Schema::dropIfExists('cafe_modifiers');
        Schema::dropIfExists('cafe_modifier_group_translations');
        Schema::dropIfExists('cafe_modifier_groups');
        Schema::dropIfExists('cafe_menu_variants');
        Schema::dropIfExists('cafe_menu_item_translations');
        Schema::dropIfExists('cafe_menu_items');
        Schema::dropIfExists('cafe_category_translations');
        Schema::dropIfExists('cafe_categories');
    }
};
