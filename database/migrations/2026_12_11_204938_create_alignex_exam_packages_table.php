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
        Schema::create('alignex_exam_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_definition_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_course_enrolment_id')->constrained()->restrictOnDelete();
            $table->string('package_id', 100)->unique();
            $table->char('package_hash', 64);
            $table->string('alignex_exam_id', 100)->nullable();
            $table->string('alignex_attempt_id', 100)->nullable();
            $table->string('launch_url')->nullable();
            $table->string('return_url');
            $table->string('status', 20)->default('prepared');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(
                ['exam_definition_id', 'student_course_enrolment_id'],
                'alignex_exam_packages_exam_enrolment_unique',
            );
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alignex_exam_packages');
    }
};
