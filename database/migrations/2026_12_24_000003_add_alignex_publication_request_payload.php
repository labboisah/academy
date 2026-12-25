<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alignex_exam_package_publications', function (Blueprint $table): void {
            $table->json('request_payload')->nullable();
            $table->text('last_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('alignex_exam_package_publications', function (Blueprint $table): void {
            $table->dropColumn(['request_payload', 'last_error']);
        });
    }
};
