<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademyProfile extends Model
{
    protected $fillable = [
        'name', 'short_name', 'email', 'phone', 'address',
        'logo_path', 'timezone', 'locale', 'currency',
    ];
}
