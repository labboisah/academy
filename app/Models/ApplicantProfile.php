<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    protected $fillable = [
        'user_id', 'guardian_user_id', 'is_managed', 'first_name', 'last_name', 'email',
        'phone', 'date_of_birth', 'address',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_managed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
