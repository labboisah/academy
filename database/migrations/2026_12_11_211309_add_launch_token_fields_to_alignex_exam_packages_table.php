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
            if (! Schema::hasColumn('alignex_exam_packages', 'alignex_candidate_id')) {
                $table->string('alignex_candidate_id', 100)->nullable()->after('alignex_exam_id');
            }

            if (! Schema::hasColumn('alignex_exam_packages', 'launch_token_hash')) {
                $table->char('launch_token_hash', 64)->nullable();
            }

            if (! Schema::hasColumn('alignex_exam_packages', 'launch_token_expires_at')) {
                $table->timestamp('launch_token_expires_at')->nullable();
            }

            if (! Schema::hasColumn('alignex_exam_packages', 'launch_token_used_at')) {
                $table->timestamp('launch_token_used_at')->nullable();
            }
        });

        $launchTokenIndex = 'alignex_exam_packages_launch_token_hash_unique';
        $indexes = Schema::getIndexListing('alignex_exam_packages');

        if (! in_array($launchTokenIndex, $indexes, true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($launchTokenIndex): void {
                $table->unique('launch_token_hash', $launchTokenIndex);
            });
        }

        $enrolmentStatusIndex = 'alignex_exam_packages_exam_enrolment_status_index';
        $indexes = Schema::getIndexListing('alignex_exam_packages');

        if (! in_array($enrolmentStatusIndex, $indexes, true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($enrolmentStatusIndex): void {
                $table->index(
                    ['exam_definition_id', 'student_course_enrolment_id', 'status'],
                    $enrolmentStatusIndex,
                );
            });
        }

        $enrolmentUniqueIndex = 'alignex_exam_packages_exam_enrolment_unique';
        $indexes = Schema::getIndexListing('alignex_exam_packages');

        if (in_array($enrolmentUniqueIndex, $indexes, true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($enrolmentUniqueIndex): void {
                $table->dropUnique($enrolmentUniqueIndex);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $enrolmentUniqueIndex = 'alignex_exam_packages_exam_enrolment_unique';

        if (! in_array($enrolmentUniqueIndex, Schema::getIndexListing('alignex_exam_packages'), true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($enrolmentUniqueIndex): void {
                $table->unique(
                    ['exam_definition_id', 'student_course_enrolment_id'],
                    $enrolmentUniqueIndex,
                );
            });
        }

        $enrolmentStatusIndex = 'alignex_exam_packages_exam_enrolment_status_index';
        $indexes = Schema::getIndexListing('alignex_exam_packages');

        if (in_array($enrolmentStatusIndex, $indexes, true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($enrolmentStatusIndex): void {
                $table->dropIndex($enrolmentStatusIndex);
            });
        }

        $launchTokenIndex = 'alignex_exam_packages_launch_token_hash_unique';
        $indexes = Schema::getIndexListing('alignex_exam_packages');

        if (in_array($launchTokenIndex, $indexes, true)) {
            Schema::table('alignex_exam_packages', function (Blueprint $table) use ($launchTokenIndex): void {
                $table->dropUnique($launchTokenIndex);
            });
        }

        $columns = array_values(array_filter([
            'alignex_candidate_id',
            'launch_token_hash',
            'launch_token_expires_at',
            'launch_token_used_at',
        ], fn (string $column): bool => Schema::hasColumn('alignex_exam_packages', $column)));

        if ($columns === []) {
            return;
        }

        Schema::table('alignex_exam_packages', function (Blueprint $table) use ($columns): void {
            $table->dropColumn($columns);
        });
    }
};
