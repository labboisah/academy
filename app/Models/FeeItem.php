<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeItem extends Model
{
    protected $fillable = ['fee_structure_id', 'name', 'fee_type', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
