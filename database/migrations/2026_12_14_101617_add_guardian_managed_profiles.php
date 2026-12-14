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
        Schema::table('applicant_profiles', function (Blueprint $table) {
            $table->foreignId('guardian_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->boolean('is_managed')
                ->default(false)
                ->after('guardian_user_id');
            $table->index(['guardian_user_id', 'is_managed'], 'applicant_managed_guardian_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicant_profiles', function (Blueprint $table) {
            $table->dropIndex('applicant_managed_guardian_index');
            $table->dropConstrainedForeignId('guardian_user_id');
            $table->dropColumn('is_managed');
        });
    }
};
