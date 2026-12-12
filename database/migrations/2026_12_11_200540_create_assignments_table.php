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
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_content_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->timestamp('due_at')->nullable();
            $table->boolean('allow_late')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['course_offering_id', 'status', 'due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
