<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantProfile extends Model
{
    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'email',
        'phone', 'date_of_birth', 'address',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }
}
