<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centers', function (Blueprint $table) {
            if (!Schema::hasColumn('centers', 'business_type')) {
                $table->string('business_type', 32)->default('salon')->after('currency');
                $table->index('business_type');
            }
        });

        DB::table('centers')
            ->where(function ($query) {
                $query->whereNull('business_type')->orWhere('business_type', '');
            })
            ->update(['business_type' => 'salon']);
    }

    public function down(): void
    {
        Schema::table('centers', function (Blueprint $table) {
            if (Schema::hasColumn('centers', 'business_type')) {
                $table->dropIndex(['business_type']);
                $table->dropColumn('business_type');
            }
        });
    }
};
