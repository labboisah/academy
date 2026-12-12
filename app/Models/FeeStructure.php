<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    protected $fillable = ['admission_programme_id', 'academic_session_id', 'name', 'status'];

    public function items(): HasMany
    {
        return $this->hasMany(FeeItem::class);
    }
}
