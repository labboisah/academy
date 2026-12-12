<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseResult extends Model
{
    protected $fillable = [
        'student_course_enrolment_id', 'grading_scale_id', 'raw_score',
        'maximum_score', 'grade', 'grade_snapshot', 'status', 'submitted_by',
        'approved_by', 'approved_at', 'published_at', 'recalculated_at',
        'alignex_attempt_id', 'alignex_exam_id', 'alignex_result',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'decimal:2',
            'maximum_score' => 'decimal:2',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'recalculated_at' => 'datetime',
            'alignex_result' => 'array',
        ];
    }

    public function studentCourseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class);
    }
}
