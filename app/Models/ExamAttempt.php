<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    protected $fillable = [
        'exam_definition_id', 'student_course_enrolment_id', 'started_at',
        'submitted_at', 'expires_at', 'status', 'score',
        'alignex_attempt_id', 'alignex_result',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
            'score' => 'decimal:2',
            'alignex_result' => 'array',
        ];
    }

    public function examDefinition(): BelongsTo
    {
        return $this->belongsTo(ExamDefinition::class);
    }

    public function studentCourseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class);
    }
}
