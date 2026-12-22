<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonetizationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_commission_percent',
        'diamond_to_rcoin_rate',
        'rcoin_to_currency_rate',
        'min_withdrawal_rcoins',
        'max_withdrawal_rcoins',
        'allow_cohost_direct_gifts',
        'updated_by',
    ];

    protected $casts = [
        'platform_commission_percent' => 'decimal:2',
        'diamond_to_rcoin_rate'       => 'decimal:4',
        'rcoin_to_currency_rate'      => 'decimal:4',
        'min_withdrawal_rcoins'       => 'integer',
        'max_withdrawal_rcoins'       => 'integer',
        'allow_cohost_direct_gifts'   => 'boolean',
    ];

    public static function current(): self
    {
        return self::first() ?? self::create([
            'platform_commission_percent' => 30.00,
            'diamond_to_rcoin_rate'       => 1.0000,
            'rcoin_to_currency_rate'      => 0.0100,
            'min_withdrawal_rcoins'       => 1000,
            'max_withdrawal_rcoins'       => 5000000,
            'allow_cohost_direct_gifts'   => true,
        ]);
    }
}
