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
        Schema::table('programme_skills', function (Blueprint $table) {
            $table->unsignedInteger('duration_weeks')->nullable();
        });

        Schema::table('application_skills', function (Blueprint $table) {
            $table->unsignedInteger('duration_weeks')->nullable();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedInteger('training_duration_weeks')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('training_duration_weeks');
        });

        Schema::table('application_skills', function (Blueprint $table) {
            $table->dropColumn('duration_weeks');
        });

        Schema::table('programme_skills', function (Blueprint $table) {
            $table->dropColumn('duration_weeks');
        });
    }
};
