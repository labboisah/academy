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
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_definition_id')->constrained()->cascadeOnDelete();
            $table->string('question_type', 20);
            $table->text('prompt');
            $table->decimal('marks', 7, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->json('answer_key')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_questions');
    }
};
