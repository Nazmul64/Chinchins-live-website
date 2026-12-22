<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstantBonus extends Model
{
    use HasFactory;

    protected $table = 'instant_bonuses';

    protected $fillable = [
        'deposit_amount',
        'bonus_amount',
        'title',
        'status',
    ];

    protected $casts = [
        'deposit_amount' => 'decimal:2',
        'bonus_amount'   => 'decimal:2',
    ];

    /**
     * Scope active bonus tiers.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Get highest matching bonus tier for a given deposit amount.
     */
    public static function getEligibleBonus(float $depositAmount): ?self
    {
        return self::active()
            ->where('deposit_amount', '<=', $depositAmount)
            ->orderBy('deposit_amount', 'desc')
            ->first();
    }
}
