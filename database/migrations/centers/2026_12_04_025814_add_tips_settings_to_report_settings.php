<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_settings', function (Blueprint $table) {
            // Tips Report Settings
            $table->boolean('tips_show_total')->default(true);
            $table->boolean('tips_show_percentage')->default(true);
            $table->decimal('tips_percentage', 5, 2)->default(7.50);
        });
    }

    public function down(): void
    {
        Schema::table('report_settings', function (Blueprint $table) {
            $table->dropColumn(['tips_show_total', 'tips_show_percentage', 'tips_percentage']);
        });
    }
};