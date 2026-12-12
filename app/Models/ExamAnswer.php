<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAnswer extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'exam_question_id', 'exam_option_id',
        'text_answer', 'awarded_marks', 'answered_at',
    ];

    protected function casts(): array
    {
        return ['awarded_marks' => 'decimal:2', 'answered_at' => 'datetime'];
    }
}
