<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeCourse extends Model
{
    protected $fillable = [
        'admission_programme_id', 'course_id', 'sequence', 'is_mandatory',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'is_mandatory' => 'boolean',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgramme::class, 'admission_programme_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
