<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonContent extends Model
{
    protected $fillable = [
        'course_module_id', 'title', 'content_type', 'body',
        'external_url', 'sort_order', 'status',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(LearningResource::class);
    }
}
