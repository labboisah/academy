<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionProgramme extends Model
{
    protected $fillable = [
        'name', 'code', 'summary', 'duration_months',
        'fee_amount', 'fee_currency', 'programme_family_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(ProgrammeFamily::class, 'programme_family_id');
    }
}
