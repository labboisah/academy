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
        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_course_enrolment_id')->constrained()->restrictOnDelete();
            $table->text('answer_text')->nullable();
            $table->string('disk', 20)->default('private');
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->string('status', 20)->default('submitted');
            $table->timestamps();
            $table->unique(['assignment_id', 'student_course_enrolment_id'], 'assignment_submission_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
    }
};
