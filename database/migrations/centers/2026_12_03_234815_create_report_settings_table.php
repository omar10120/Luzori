<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_settings', function (Blueprint $table) {
            $table->id();
            
            // Staff Report Settings
            $table->boolean('staff_show_price_percentage')->default(true);
            $table->decimal('staff_price_percentage', 5, 2)->default(5.00);
            
            $table->boolean('staff_show_total_tips')->default(true);
            
            $table->boolean('staff_show_tips_percentage')->default(true);
            $table->decimal('staff_tips_percentage', 5, 2)->default(7.50);
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_settings');
    }
};