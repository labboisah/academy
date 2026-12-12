<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    protected $fillable = ['name', 'code', 'capacity', 'location', 'status'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }
}
