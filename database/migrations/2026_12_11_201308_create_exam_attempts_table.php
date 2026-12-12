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
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_definition_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_course_enrolment_id')->constrained()->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at');
            $table->string('status', 20)->default('in_progress');
            $table->decimal('score', 7, 2)->nullable();
            $table->timestamps();
            $table->index(
                ['exam_definition_id', 'student_course_enrolment_id', 'status'],
                'exam_attempts_exam_enrolment_status_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
