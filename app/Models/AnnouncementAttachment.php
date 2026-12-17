<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AnnouncementAttachment extends Model
{
    protected $fillable = [
        'announcement_id', 'uuid', 'disk', 'path', 'original_name', 'mime_type', 'size',
    ];

    protected $hidden = [
        'disk', 'path',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        self::creating(fn (self $attachment) => $attachment->uuid ??= (string) Str::uuid());
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
