<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('result_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_result_id')->constrained()->cascadeOnDelete();
            $table->decimal('from_score', 7, 2);
            $table->decimal('to_score', 7, 2);
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->text('reason');
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['course_result_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('result_corrections');
    }
};
