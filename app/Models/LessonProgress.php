<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    protected $fillable = [
        'student_course_enrolment_id', 'lesson_content_id', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function studentCourseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class);
    }
}
