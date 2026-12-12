<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentComponent extends Model
{
    protected $fillable = [
        'course_offering_id', 'name', 'component_type', 'weight',
        'maximum_score', 'sort_order', 'status',
    ];

    protected function casts(): array
    {
        return ['weight' => 'decimal:2', 'maximum_score' => 'decimal:2'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentComponentScore::class);
    }
}
