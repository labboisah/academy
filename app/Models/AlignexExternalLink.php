<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlignexExternalLink extends Model
{
    protected $fillable = [
        'subject_type',
        'subject_id',
        'alignex_resource_type',
        'alignex_resource_id',
        'external_reference',
        'status',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }
}
