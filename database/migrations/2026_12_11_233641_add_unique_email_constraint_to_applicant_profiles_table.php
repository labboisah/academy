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
        $duplicateEmail = DB::table('applicant_profiles')
            ->selectRaw('LOWER(TRIM(email)) AS normalized_email')
            ->groupByRaw('LOWER(TRIM(email))')
            ->havingRaw('COUNT(*) > 1')
            ->value('normalized_email');

        if ($duplicateEmail !== null) {
            throw new RuntimeException(
                'Cannot enforce unique applicant emails while duplicate addresses exist.',
            );
        }

        DB::table('applicant_profiles')
            ->select(['id', 'email'])
            ->orderBy('id')
            ->chunkById(500, function ($profiles): void {
                foreach ($profiles as $profile) {
                    DB::table('applicant_profiles')
                        ->where('id', $profile->id)
                        ->update(['email' => mb_strtolower(trim($profile->email))]);
                }
            });

        Schema::table('applicant_profiles', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicant_profiles', fn (Blueprint $table) => $table->dropUnique('applicant_profiles_email_unique'));
    }
};
