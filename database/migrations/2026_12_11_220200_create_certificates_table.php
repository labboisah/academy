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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_template_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_enrolment_id')->constrained()->restrictOnDelete();
            $table->foreignId('active_student_enrolment_id')->nullable()->unique()->constrained('student_enrolments')->restrictOnDelete();
            $table->foreignId('reissued_from_id')->nullable()->constrained('certificates')->nullOnDelete();
            $table->string('certificate_number', 50)->unique();
            $table->string('verification_token_hash', 64)->unique();
            $table->string('status', 20)->default('issued');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->string('pdf_disk', 40)->default('private');
            $table->string('pdf_path');
            $table->timestamps();

            $table->index(['student_enrolment_id', 'status']);
            $table->index(['status', 'issued_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
