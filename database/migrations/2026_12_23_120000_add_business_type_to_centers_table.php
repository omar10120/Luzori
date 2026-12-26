<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->table('centers', function (Blueprint $table) {
            if (!Schema::connection('central')->hasColumn('centers', 'business_type')) {
                $table->enum('business_type', ['salon', 'cafe', 'restaurant', 'retail'])
                    ->default('salon')
                    ->after('database');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('centers', function (Blueprint $table) {
            if (Schema::connection('central')->hasColumn('centers', 'business_type')) {
                $table->dropColumn('business_type');
            }
        });
    }
};
