<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attendance_record_id', 'from_status', 'to_status', 'reason', 'corrected_by', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
