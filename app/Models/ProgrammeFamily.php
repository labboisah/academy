<?php

namespace App\Models;

use Database\Factories\ProgrammeFamilyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeFamily extends Model
{
    /** @use HasFactory<ProgrammeFamilyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'application_fee',
        'fee_currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'application_fee' => 'decimal:2',
        ];
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(AdmissionProgramme::class);
    }
}
