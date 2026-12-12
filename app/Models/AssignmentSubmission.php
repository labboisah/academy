<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    protected $fillable = [
        'assignment_id', 'student_course_enrolment_id', 'answer_text',
        'disk', 'file_path', 'original_name', 'submitted_at', 'status',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(AssignmentFeedback::class)->latest('id');
    }

    public function courseEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentCourseEnrolment::class, 'student_course_enrolment_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }
}
