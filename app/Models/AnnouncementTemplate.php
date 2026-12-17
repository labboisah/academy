<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementTemplate extends Model
{
    protected $fillable = [
        'created_by', 'name', 'title', 'body', 'message_format',
    ];

    protected $attributes = [
        'message_format' => 'html',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
