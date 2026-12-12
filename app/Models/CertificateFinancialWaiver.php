<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateFinancialWaiver extends Model
{
    protected $fillable = [
        'student_enrolment_id', 'authorized_by', 'reason', 'waived_at',
    ];

    protected function casts(): array
    {
        return ['waived_at' => 'datetime'];
    }

    public function studentEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrolment::class);
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }
}
