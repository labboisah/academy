<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlignexExamPackage extends Model
{
    public function examDefinition(): BelongsTo
    {
        return $this->belongsTo(ExamDefinition::class);
    }

    public function studentCourseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class);
    }

    protected $fillable = [
        'exam_definition_id',
        'student_course_enrolment_id',
        'package_id',
        'package_hash',
        'alignex_exam_id',
        'alignex_candidate_id',
        'alignex_attempt_id',
        'launch_url',
        'return_url',
        'status',
        'acknowledged_at',
        'started_at',
        'submitted_at',
        'expires_at',
        'launch_token_hash',
        'launch_token_expires_at',
        'launch_token_used_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
            'launch_token_expires_at' => 'datetime',
            'launch_token_used_at' => 'datetime',
        ];
    }
}
