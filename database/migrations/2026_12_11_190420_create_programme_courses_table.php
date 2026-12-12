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
        Schema::create('programme_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();
            $table->unique(['admission_programme_id', 'course_id'], 'programme_courses_unique');
            $table->index(['admission_programme_id', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programme_courses');
    }
};
