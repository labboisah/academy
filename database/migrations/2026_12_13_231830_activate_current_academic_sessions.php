<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('academic_sessions')
            ->where('is_current', true)
            ->where('status', 'draft')
            ->update(['status' => 'active', 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            // Data repair: do not revert repaired session visibility on rollback.
        });
    }
};
