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
        Schema::create('alignex_result_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alignex_exam_package_id')
                ->nullable()
                ->unique()
                ->constrained('alignex_exam_packages')
                ->nullOnDelete();
            $table->foreignId('course_result_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_id', 150)->unique();
            $table->char('payload_hash', 64);
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['alignex_exam_package_id', 'received_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alignex_result_events');
    }
};
