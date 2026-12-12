<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicBatch extends Model
{
    protected $fillable = [
        'admission_programme_id', 'academic_session_id', 'name', 'code', 'capacity', 'status',
    ];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgramme::class, 'admission_programme_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }
}
