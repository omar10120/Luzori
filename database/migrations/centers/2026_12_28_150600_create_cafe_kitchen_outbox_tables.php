<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_kitchen_stations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('cafe_menu_item_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('cafe_menu_items')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('cafe_kitchen_stations')->cascadeOnDelete();
            $table->unique(['menu_item_id', 'station_id']);
        });

        Schema::create('cafe_preparation_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_order_id')->constrained('cafe_orders')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('cafe_kitchen_stations')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
            $table->unique(['cafe_order_id', 'station_id']);
        });

        Schema::create('cafe_preparation_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('cafe_preparation_tickets')->cascadeOnDelete();
            $table->foreignId('cafe_order_item_id')->constrained('cafe_order_items')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->unsignedInteger('remake_count')->default(0);
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cafe_event_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 60);
            $table->unsignedBigInteger('aggregate_id');
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('dedupe_key')->unique();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        $stations = [
            ['code' => 'coffee_bar', 'name' => 'Coffee Bar', 'name_ar' => 'بار القهوة', 'display_order' => 1],
            ['code' => 'cold_drinks', 'name' => 'Cold Drinks', 'name_ar' => 'المشروبات الباردة', 'display_order' => 2],
            ['code' => 'kitchen', 'name' => 'Kitchen', 'name_ar' => 'المطبخ', 'display_order' => 3],
            ['code' => 'desserts', 'name' => 'Desserts', 'name_ar' => 'الحلويات', 'display_order' => 4],
        ];
        foreach ($stations as $station) {
            DB::table('cafe_kitchen_stations')->insert($station + [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_event_outbox');
        Schema::dropIfExists('cafe_preparation_ticket_items');
        Schema::dropIfExists('cafe_preparation_tickets');
        Schema::dropIfExists('cafe_menu_item_stations');
        Schema::dropIfExists('cafe_kitchen_stations');
    }
};
