<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alignex_result_events', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_key', 100)->default('default');
            $table->string('event_id', 100);
            $table->string('event_type', 100);
            $table->char('payload_hash', 64);
            $table->longText('raw_payload');
            $table->unsignedBigInteger('signature_timestamp');
            $table->boolean('signature_verified')->default(true);
            $table->unsignedInteger('processing_attempts')->default(0);
            $table->timestamp('available_at');
            $table->timestamp('dispatch_queued_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('last_processing_error')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique(['tenant_key', 'event_id'], 'alignex_result_event_tenant_id_unique');
            $table->index(
                ['tenant_key', 'dispatched_at', 'available_at'],
                'alignex_result_event_pending_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alignex_result_events');
    }
};
