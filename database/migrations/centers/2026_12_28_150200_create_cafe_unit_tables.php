<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('dimension', 20);
            $table->timestamps();
        });

        Schema::create('cafe_unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->string('from_unit', 20);
            $table->string('to_unit', 20);
            $table->decimal('factor', 18, 8);
            $table->timestamps();
            $table->unique(['from_unit', 'to_unit']);
        });

        $now = now();
        $units = [
            ['code' => 'g', 'dimension' => 'mass'],
            ['code' => 'kg', 'dimension' => 'mass'],
            ['code' => 'ml', 'dimension' => 'volume'],
            ['code' => 'l', 'dimension' => 'volume'],
            ['code' => 'piece', 'dimension' => 'count'],
            ['code' => 'whole', 'dimension' => 'count'],
        ];
        foreach ($units as $unit) {
            DB::table('cafe_units')->insert($unit + ['created_at' => $now, 'updated_at' => $now]);
        }

        $conversions = [
            ['from_unit' => 'g', 'to_unit' => 'g', 'factor' => 1],
            ['from_unit' => 'kg', 'to_unit' => 'kg', 'factor' => 1],
            ['from_unit' => 'g', 'to_unit' => 'kg', 'factor' => 0.001],
            ['from_unit' => 'kg', 'to_unit' => 'g', 'factor' => 1000],
            ['from_unit' => 'ml', 'to_unit' => 'ml', 'factor' => 1],
            ['from_unit' => 'l', 'to_unit' => 'l', 'factor' => 1],
            ['from_unit' => 'ml', 'to_unit' => 'l', 'factor' => 0.001],
            ['from_unit' => 'l', 'to_unit' => 'ml', 'factor' => 1000],
            ['from_unit' => 'piece', 'to_unit' => 'piece', 'factor' => 1],
            ['from_unit' => 'whole', 'to_unit' => 'whole', 'factor' => 1],
            ['from_unit' => 'piece', 'to_unit' => 'whole', 'factor' => 1],
            ['from_unit' => 'whole', 'to_unit' => 'piece', 'factor' => 1],
        ];
        foreach ($conversions as $row) {
            DB::table('cafe_unit_conversions')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_unit_conversions');
        Schema::dropIfExists('cafe_units');
    }
};
