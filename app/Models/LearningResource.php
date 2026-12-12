<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningResource extends Model
{
    protected $fillable = [
        'lesson_content_id', 'title', 'disk', 'path', 'original_name',
        'mime_type', 'size', 'download_allowed',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'download_allowed' => 'boolean',
        ];
    }
}
