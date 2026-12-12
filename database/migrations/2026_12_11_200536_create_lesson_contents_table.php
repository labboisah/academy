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
        Schema::create('lesson_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_module_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('content_type', 20);
            $table->text('body')->nullable();
            $table->string('external_url')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->unique(['course_module_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_contents');
    }
};
