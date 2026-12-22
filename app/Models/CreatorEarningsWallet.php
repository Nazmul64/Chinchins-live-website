<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorEarningsWallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'available_rcoins',
        'pending_withdrawal_rcoins',
        'total_lifetime_rcoins',
        'total_withdrawn_rcoins',
        'total_gifts_received',
    ];

    protected $casts = [
        'available_rcoins'          => 'decimal:2',
        'pending_withdrawal_rcoins' => 'decimal:2',
        'total_lifetime_rcoins'     => 'decimal:2',
        'total_withdrawn_rcoins'    => 'decimal:2',
        'total_gifts_received'      => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
