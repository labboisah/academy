<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admission_programmes', function (Blueprint $table) {
            $table->foreignId('programme_family_id')
                ->nullable()
                ->constrained('programme_families')
                ->restrictOnDelete();
        });

        Schema::table('course_modules', function (Blueprint $table) {
            $table->decimal('tuition_fee', 15, 2)->nullable();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('programme_family_id')
                ->nullable()
                ->constrained('programme_families')
                ->restrictOnDelete();
            $table->decimal('application_fee', 15, 2)->nullable();
            $table->string('fee_currency', 3)->nullable();
            $table->json('personal_information')->nullable();
            $table->json('contact_information')->nullable();
            $table->json('education_background')->nullable();
            $table->json('experience_interest_outcome')->nullable();
            $table->json('guardian_information')->nullable();
            $table->string('module_selection_mode', 10)->nullable();
            $table->decimal('tuition_total', 15, 2)->nullable();
            $table->boolean('student_consent')->default(false);
            $table->boolean('guardian_consent')->default(false);
            $table->string('consent_version', 30)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unique(
                ['user_id', 'admission_programme_id', 'academic_session_id'],
                'applications_user_programme_session_unique',
            );
            $table->index(['user_id', 'status', 'created_at'], 'applications_user_status_created_index');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('applicant_profile_id')->nullable()->change();
        });

        Schema::create('application_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_module_id')->constrained()->restrictOnDelete();
            $table->decimal('tuition_amount', 15, 2);
            $table->timestamps();
            $table->unique(['application_id', 'course_module_id'], 'application_modules_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_modules');

        if (DB::table('applications')->whereNull('applicant_profile_id')->exists()) {
            throw new RuntimeException('Cannot roll back admissions fields while unpaid application drafts exist.');
        }

        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique('applications_user_programme_session_unique');
            $table->dropIndex('applications_user_status_created_index');
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('programme_family_id');
            $table->dropColumn([
                'application_fee',
                'fee_currency',
                'personal_information',
                'contact_information',
                'education_background',
                'experience_interest_outcome',
                'guardian_information',
                'module_selection_mode',
                'tuition_total',
                'student_consent',
                'guardian_consent',
                'consent_version',
                'consented_at',
                'paid_at',
            ]);
            $table->foreignId('applicant_profile_id')->nullable(false)->change();
        });

        Schema::table('course_modules', function (Blueprint $table) {
            $table->dropColumn('tuition_fee');
        });

        Schema::table('admission_programmes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('programme_family_id');
        });
    }
};
