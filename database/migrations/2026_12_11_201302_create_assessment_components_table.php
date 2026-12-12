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
        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('component_type', 30);
            $table->decimal('weight', 5, 2);
            $table->decimal('maximum_score', 7, 2)->default(100);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['course_offering_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_components');
    }
};
