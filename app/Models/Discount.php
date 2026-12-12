<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['invoice_id', 'reason', 'discount_type', 'amount', 'approved_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
