<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorWithdrawal extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_code',
        'user_id',
        'rcoins_amount',
        'payout_amount',
        'currency_code',
        'payment_method',
        'account_holder_name',
        'account_number',
        'status',
        'admin_note',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'rcoins_amount' => 'decimal:2',
        'payout_amount' => 'decimal:2',
        'processed_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
