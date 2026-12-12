<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionProgramme extends Model
{
    protected $fillable = [
        'name', 'code', 'summary', 'duration_months',
        'fee_amount', 'fee_currency', 'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'fee_amount' => 'decimal:2',
        ];
    }
}
