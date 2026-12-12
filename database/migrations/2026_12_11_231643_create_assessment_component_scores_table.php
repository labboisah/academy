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
        Schema::create('assessment_component_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_component_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_course_enrolment_id')->constrained()->restrictOnDelete();
            $table->foreignId('graded_by')->constrained('users')->restrictOnDelete();
            $table->decimal('raw_score', 15, 2);
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(
                ['assessment_component_id', 'student_course_enrolment_id'],
                'assessment_component_scores_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_component_scores');
    }
};
