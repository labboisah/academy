<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentComponentScore extends Model
{
    protected $fillable = [
        'assessment_component_id', 'student_course_enrolment_id',
        'graded_by', 'raw_score', 'feedback',
    ];

    protected function casts(): array
    {
        return ['raw_score' => 'decimal:2'];
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }

    public function courseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class, 'student_course_enrolment_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
