<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    protected $fillable = [
        'name', 'code', 'minimum_score', 'maximum_score', 'status',
    ];

    protected function casts(): array
    {
        return [
            'minimum_score' => 'decimal:2',
            'maximum_score' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(GradingScaleItem::class)->orderBy('sort_order');
    }
}
