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
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('guardian_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('applicant_profile_id')
                ->nullable()
                ->after('guardian_user_id')
                ->constrained('applicant_profiles')
                ->restrictOnDelete();
            $table->index(['guardian_user_id', 'applicant_profile_id'], 'students_managed_guardian_index');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_managed_guardian_index');
            $table->dropConstrainedForeignId('guardian_user_id');
            $table->dropConstrainedForeignId('applicant_profile_id');
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
