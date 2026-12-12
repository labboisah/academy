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
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_programme_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('title', 160);
            $table->text('body_text');
            $table->string('signatory_name', 120);
            $table->string('signatory_title', 120);
            $table->decimal('passing_score', 5, 2)->default(50);
            $table->decimal('attendance_minimum', 5, 2)->nullable();
            $table->boolean('requires_financial_clearance')->default(true);
            $table->boolean('requires_graded_assignments')->default(true);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['admission_programme_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_templates');
    }
};
