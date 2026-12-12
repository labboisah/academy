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
        Schema::create('course_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_course_enrolment_id')->constrained()->restrictOnDelete();
            $table->foreignId('grading_scale_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('raw_score', 7, 2);
            $table->decimal('maximum_score', 7, 2)->default(100);
            $table->string('grade', 20)->nullable();
            $table->string('grade_snapshot', 100)->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('recalculated_at')->nullable();
            $table->timestamps();
            $table->unique(['student_course_enrolment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_results');
    }
};
