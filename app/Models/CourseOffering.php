<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseOffering extends Model
{
    protected $fillable = [
        'course_id', 'academic_batch_id', 'instructor_id',
        'delivery_mode', 'starts_on', 'ends_on', 'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(AcademicBatch::class, 'academic_batch_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CourseSchedule::class);
    }

    public function studentEnrolments(): HasMany
    {
        return $this->hasMany(StudentCourseEnrolment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function assessmentComponents(): HasMany
    {
        return $this->hasMany(AssessmentComponent::class);
    }

    public function examDefinitions(): HasMany
    {
        return $this->hasMany(ExamDefinition::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function hasAcademicRecords(): bool
    {
        return $this->schedules()->exists()
            || $this->studentEnrolments()->exists()
            || $this->assignments()->exists()
            || $this->assessmentComponents()->exists()
            || $this->examDefinitions()->exists()
            || $this->attendanceSessions()->exists();
    }
}
