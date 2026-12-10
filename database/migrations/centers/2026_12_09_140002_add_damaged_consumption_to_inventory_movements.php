<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE products_inventory_movements
            MODIFY COLUMN movement_type ENUM(
                'purchase',
                'stock_order',
                'sale',
                'sale_deleted',
                'adjustment',
                'transfer_out',
                'transfer_in',
                'initial',
                'damaged',
                'consumption'
            ) NOT NULL COMMENT 'Type of stock operation'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE products_inventory_movements
            MODIFY COLUMN movement_type ENUM(
                'purchase',
                'stock_order',
                'sale',
                'sale_deleted',
                'adjustment',
                'transfer_out',
                'transfer_in',
                'initial'
            ) NOT NULL COMMENT 'Type of stock operation'
        ");
    }
};
