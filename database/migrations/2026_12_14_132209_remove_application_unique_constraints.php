<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            Schema::table('applications', function (Blueprint $table) {
                $table->index('applicant_profile_id', 'applications_applicant_profile_lookup_index');
                $table->index('user_id', 'applications_user_lookup_index');
            });

            Schema::table('applications', function (Blueprint $table) {
                $table->dropUnique('applications_user_programme_session_unique');
                $table->dropUnique('applications_applicant_programme_session_unique');
            });

            return;
        }

        $indexes = collect(DB::select('SHOW INDEX FROM `applications`'))
            ->pluck('Key_name')
            ->all();

        if (! in_array('applications_applicant_profile_lookup_index', $indexes, true)) {
            DB::statement(
                'ALTER TABLE `applications` ADD INDEX `applications_applicant_profile_lookup_index` (`applicant_profile_id`)'
            );
        }
        if (! in_array('applications_user_lookup_index', $indexes, true)) {
            DB::statement(
                'ALTER TABLE `applications` ADD INDEX `applications_user_lookup_index` (`user_id`)'
            );
        }

        foreach ([
            'applications_user_programme_session_unique',
            'applications_applicant_programme_session_unique',
        ] as $indexName) {
            $indexExists = in_array(
                $indexName,
                collect(DB::select('SHOW INDEX FROM `applications`'))
                    ->pluck('Key_name')
                    ->all(),
                true,
            );

            if ($indexExists) {
                DB::statement(
                    'ALTER TABLE `applications` DROP INDEX `'.$indexName.'`'
                );
            }
        }
    }

    public function down(): void
    {
        // The conditional application uniqueness is intentionally handled outside the database.
    }
};
