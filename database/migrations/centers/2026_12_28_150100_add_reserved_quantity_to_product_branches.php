<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_branches', function (Blueprint $table) {
            if (!Schema::hasColumn('product_branches', 'reserved_quantity')) {
                $table->decimal('reserved_quantity', 14, 3)->default(0)->after('stock_quantity');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_branches', function (Blueprint $table) {
            if (Schema::hasColumn('product_branches', 'reserved_quantity')) {
                $table->dropColumn('reserved_quantity');
            }
        });
    }
};
