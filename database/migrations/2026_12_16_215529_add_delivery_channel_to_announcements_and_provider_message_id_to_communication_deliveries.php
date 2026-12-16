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
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('delivery_channel', 20)->default('email');
            $table->unsignedInteger('sms_unreachable_count')->default(0);
        });

        Schema::table('communication_deliveries', function (Blueprint $table) {
            $table->string('provider_message_id', 191)->nullable();
            $table->timestamp('accepted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('communication_deliveries', function (Blueprint $table) {
            $table->dropColumn(['provider_message_id', 'accepted_at']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['delivery_channel', 'sms_unreachable_count']);
        });
    }
};
