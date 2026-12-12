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
        Schema::table('exam_definitions', function (Blueprint $table) {
            $table->string('alignex_exam_id', 100)->nullable()->unique();
            $table->string('alignex_launch_url')->nullable();
            $table->string('alignex_sync_status', 20)->nullable();
            $table->timestamp('alignex_synced_at')->nullable();
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->string('alignex_attempt_id', 100)->nullable()->unique();
            $table->json('alignex_result')->nullable();
        });

        Schema::table('course_results', function (Blueprint $table) {
            $table->string('alignex_attempt_id', 100)->nullable()->index();
            $table->string('alignex_exam_id', 100)->nullable()->index();
            $table->json('alignex_result')->nullable();
        });

        Schema::create('alignex_external_links', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('alignex_resource_type', 30);
            $table->string('alignex_resource_id', 100);
            $table->string('external_reference')->nullable();
            $table->string('status', 20)->default('synced');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['subject_type', 'subject_id', 'alignex_resource_type'], 'alignex_external_link_unique');
            $table->unique(['alignex_resource_type', 'alignex_resource_id'], 'alignex_resource_unique');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alignex_external_links');

        Schema::table('course_results', function (Blueprint $table) {
            $table->dropColumn(['alignex_attempt_id', 'alignex_exam_id', 'alignex_result']);
        });
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['alignex_attempt_id', 'alignex_result']);
        });
        Schema::table('exam_definitions', function (Blueprint $table) {
            $table->dropColumn(['alignex_exam_id', 'alignex_launch_url', 'alignex_sync_status', 'alignex_synced_at']);
        });
    }
};
