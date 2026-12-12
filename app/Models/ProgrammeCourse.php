<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
