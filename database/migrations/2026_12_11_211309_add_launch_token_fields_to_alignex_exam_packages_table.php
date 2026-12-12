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
        Schema::table('alignex_exam_packages', function (Blueprint $table) {
            $table->string('alignex_candidate_id', 100)->nullable()->after('alignex_exam_id');
            $table->char('launch_token_hash', 64)->nullable()->unique();
            $table->timestamp('launch_token_expires_at')->nullable();
            $table->timestamp('launch_token_used_at')->nullable();
            $table->dropUnique('alignex_exam_packages_exam_enrolment_unique');
            $table->index(
                ['exam_definition_id', 'student_course_enrolment_id', 'status'],
                'alignex_exam_packages_exam_enrolment_status_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alignex_exam_packages', function (Blueprint $table) {
            $table->dropIndex('alignex_exam_packages_exam_enrolment_status_index');
            $table->unique(
                ['exam_definition_id', 'student_course_enrolment_id'],
                'alignex_exam_packages_exam_enrolment_unique',
            );
            $table->dropUnique(['launch_token_hash']);
            $table->dropColumn([
                'alignex_candidate_id',
                'launch_token_hash',
                'launch_token_expires_at',
                'launch_token_used_at',
            ]);
        });
    }
};
