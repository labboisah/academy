<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityAuditLog extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('Audit logs are append-only.');
        });
        static::deleting(function () {
            throw new \LogicException('Audit logs are append-only.');
        });
    }

    protected $fillable = [
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
