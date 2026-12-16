<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProgrammeSkill extends Model
{
    protected $fillable = [
        'admission_programme_id', 'name', 'description', 'fee_amount', 'duration_weeks', 'status',
    ];

    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'duration_weeks' => 'integer',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgramme::class, 'admission_programme_id');
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(Application::class, 'application_skills')
            ->withPivot('fee_amount', 'duration_weeks')
            ->withTimestamps();
    }
}
