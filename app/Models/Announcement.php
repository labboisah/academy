<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    protected $fillable = [
        'author_id', 'title', 'body', 'audience_type', 'audience_value',
        'delivery_channel', 'message_format', 'sms_unreachable_count', 'published_at',
    ];

    protected $attributes = [
        'delivery_channel' => 'email',
        'message_format' => 'plain',
        'sms_unreachable_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sms_unreachable_count' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(CommunicationDelivery::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class);
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audience_value');
    }
}
