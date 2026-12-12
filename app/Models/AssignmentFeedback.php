<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentFeedback extends Model
{
    protected $fillable = [
        'assignment_submission_id', 'instructor_id', 'feedback',
        'grade', 'maximum_grade',
    ];

    protected function casts(): array
    {
        return [
            'grade' => 'decimal:2',
            'maximum_grade' => 'decimal:2',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id');
    }
}
