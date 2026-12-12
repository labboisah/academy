<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultCorrection extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'course_result_id', 'from_score', 'to_score', 'from_status',
        'to_status', 'reason', 'corrected_by', 'approved_by', 'created_at',
    ];
}
