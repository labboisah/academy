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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('provider_reference')->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('currency', 3)->default('NGN');
            $table->decimal('amount', 15, 2);
            $table->string('status', 20)->default('pending');
            $table->foreignId('student_enrolment_id')->nullable()->constrained()->nullOnDelete();
            $table->json('provider_metadata')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_reference']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
