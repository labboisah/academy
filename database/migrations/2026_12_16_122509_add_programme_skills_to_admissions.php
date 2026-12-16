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
        Schema::table('admission_programmes', function (Blueprint $table) {
            $table->string('skills_mode', 20)->default('general');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('skill_selection_mode', 10)->nullable();
            $table->string('tuition_currency', 3)->nullable();
        });

        Schema::create('programme_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_programme_id')
                ->constrained('admission_programmes')
                ->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('fee_amount', 15, 2);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['admission_programme_id', 'status', 'name'], 'programme_skills_programme_status_name_index');
        });

        Schema::create('application_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_skill_id')->constrained()->restrictOnDelete();
            $table->decimal('fee_amount', 15, 2);
            $table->timestamps();
            $table->unique(['application_id', 'programme_skill_id'], 'application_skills_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_skills');
        Schema::dropIfExists('programme_skills');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['skill_selection_mode', 'tuition_currency']);
        });

        Schema::table('admission_programmes', function (Blueprint $table) {
            $table->dropColumn('skills_mode');
        });
    }
};
