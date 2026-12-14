<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'gateway_charge_percentage',
        'gateway_vat_percentage',
        'academy_profit_percentage',
        'academy_vat_percentage',
    ];

    protected function casts(): array
    {
        return [
            'gateway_charge_percentage' => 'decimal:2',
            'gateway_vat_percentage' => 'decimal:2',
            'academy_profit_percentage' => 'decimal:2',
            'academy_vat_percentage' => 'decimal:2',
        ];
    }
}
