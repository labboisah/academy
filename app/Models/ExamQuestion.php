<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamQuestion extends Model
{
    protected $fillable = [
        'exam_definition_id', 'question_type', 'prompt', 'marks',
        'sort_order', 'answer_key',
    ];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'answer_key' => 'array'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(ExamOption::class);
    }
}
