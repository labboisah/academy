<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends Model
{
    protected $fillable = [
        'admission_programme_id', 'name', 'title', 'body_text',
        'signatory_name', 'signatory_title', 'passing_score',
        'attendance_minimum', 'requires_financial_clearance',
        'requires_graded_assignments', 'status',
    ];

    protected function casts(): array
    {
        return [
            'passing_score' => 'decimal:2',
            'attendance_minimum' => 'decimal:2',
            'requires_financial_clearance' => 'boolean',
            'requires_graded_assignments' => 'boolean',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgramme::class, 'admission_programme_id');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
