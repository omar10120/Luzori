<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_issues', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_issues', 'cafe_order_id')) {
                $table->unsignedBigInteger('cafe_order_id')->nullable()->after('branch_id');
            }
            if (!Schema::hasColumn('stock_issues', 'cafe_waste_reason')) {
                $table->string('cafe_waste_reason', 40)->nullable()->after('cafe_order_id');
            }
            if (!Schema::hasColumn('stock_issues', 'approval_status')) {
                $table->string('approval_status', 20)->nullable()->after('cafe_waste_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_issues', function (Blueprint $table) {
            foreach (['approval_status', 'cafe_waste_reason', 'cafe_order_id'] as $column) {
                if (Schema::hasColumn('stock_issues', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
