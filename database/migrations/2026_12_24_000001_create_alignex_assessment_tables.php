<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alignex_subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->string('external_id', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_key', 'external_id'], 'alignex_subject_tenant_external_unique');
            $table->index(['tenant_key', 'status']);
        });

        Schema::create('alignex_question_banks', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->foreignId('subject_id')->constrained('alignex_subjects')->cascadeOnDelete();
            $table->string('external_id', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_key', 'external_id'], 'alignex_bank_tenant_external_unique');
            $table->index(['tenant_key', 'subject_id', 'status'], 'alignex_bank_tenant_subject_status_idx');
        });

        Schema::create('alignex_candidates', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->string('external_id', 100);
            $table->string('candidate_number', 100);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_key', 'external_id'], 'alignex_candidate_tenant_external_unique');
            $table->unique(['tenant_key', 'candidate_number'], 'alignex_candidate_tenant_number_unique');
            $table->index(['tenant_key', 'status']);
        });

        Schema::create('alignex_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->foreignId('question_bank_id')->constrained('alignex_question_banks')->cascadeOnDelete();
            $table->string('external_id', 100);
            $table->string('question_type', 30);
            $table->longText('prompt');
            $table->decimal('marks', 8, 2);
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->unique(['question_bank_id', 'external_id'], 'alignex_question_bank_external_unique');
            $table->index(['tenant_key', 'question_bank_id', 'status'], 'alignex_question_tenant_bank_status_idx');
        });

        Schema::create('alignex_question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained('alignex_questions')->cascadeOnDelete();
            $table->string('external_id', 100);
            $table->longText('text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('display_order')->default(1);
            $table->timestamps();
            $table->unique(['question_id', 'external_id'], 'alignex_option_question_external_unique');
            $table->unique(['question_id', 'display_order'], 'alignex_option_question_order_unique');
        });

        Schema::create('alignex_exams', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->foreignId('question_bank_id')->constrained('alignex_question_banks')->restrictOnDelete();
            $table->string('external_id', 100);
            $table->string('title', 255);
            $table->string('category', 30);
            $table->string('delivery_mode', 20)->default('online');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('attempt_limit')->default(1);
            $table->decimal('pass_mark', 8, 2);
            $table->string('timezone', 100)->default('UTC');
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->unique(['tenant_key', 'external_id'], 'alignex_exam_tenant_external_unique');
            $table->index(['tenant_key', 'status', 'starts_at'], 'alignex_exam_tenant_status_start_idx');
        });

        Schema::create('alignex_exam_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->foreignId('exam_id')->constrained('alignex_exams')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('alignex_candidates')->restrictOnDelete();
            $table->string('status', 30)->default('assigned');
            $table->timestamps();
            $table->unique(['exam_id', 'candidate_id'], 'alignex_assignment_exam_candidate_unique');
            $table->index(['tenant_key', 'status']);
        });

        Schema::create('alignex_exam_assignment_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained('alignex_exam_assignments')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('alignex_questions')->restrictOnDelete();
            $table->unsignedSmallInteger('question_order');
            $table->json('option_order')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'question_id'], 'alignex_assignment_question_unique');
            $table->unique(['assignment_id', 'question_order'], 'alignex_assignment_question_order_unique');
        });

        Schema::create('alignex_exam_package_publications', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->foreignId('exam_id')->constrained('alignex_exams')->restrictOnDelete();
            $table->string('package_id', 100);
            $table->unsignedInteger('revision');
            $table->char('content_hash', 64);
            $table->string('alignex_exam_id', 100)->nullable();
            $table->string('status', 30)->default('pending');
            $table->json('response')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_key', 'package_id', 'revision'], 'alignex_publication_tenant_package_revision_unique');
            $table->index(['tenant_key', 'exam_id', 'status'], 'alignex_publication_tenant_exam_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alignex_exam_package_publications');
        Schema::dropIfExists('alignex_exam_assignment_questions');
        Schema::dropIfExists('alignex_exam_assignments');
        Schema::dropIfExists('alignex_exams');
        Schema::dropIfExists('alignex_question_options');
        Schema::dropIfExists('alignex_questions');
        Schema::dropIfExists('alignex_candidates');
        Schema::dropIfExists('alignex_question_banks');
        Schema::dropIfExists('alignex_subjects');
    }
};
