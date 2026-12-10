<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_number')->unique();
            $table->enum('issue_type', ['damaged', 'consumption']);
            $table->enum('source_type', ['main_stock', 'branch']);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->date('issue_date');
            $table->enum('status', ['draft', 'posted', 'reversed'])->default('draft');
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->foreignId('worker_id')->nullable()->constrained('workers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('center_users')->nullOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('center_users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('center_users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['issue_type', 'status', 'issue_date']);
            $table->index(['source_type', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_issues');
    }
};
