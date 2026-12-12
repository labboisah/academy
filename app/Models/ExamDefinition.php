<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamDefinition extends Model
{
    protected $fillable = [
        'course_offering_id', 'title', 'duration_minutes', 'starts_at',
        'ends_at', 'attempt_limit', 'randomize', 'status',
        'alignex_exam_id', 'alignex_launch_url', 'alignex_sync_status', 'alignex_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'attempt_limit' => 'integer',
            'randomize' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'alignex_synced_at' => 'datetime',
        ];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class);
    }
}
