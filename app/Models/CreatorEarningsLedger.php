<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorEarningsLedger extends Model
{
    use HasFactory;

    protected $table = 'creator_earnings_ledger';

    protected $fillable = [
        'ledger_ref',
        'gift_transaction_id',
        'withdrawal_id',
        'sender_id',
        'recipient_id',
        'recipient_role',
        'gift_id',
        'quantity',
        'entry_type',
        'diamond_value',
        'commission_percent',
        'commission_diamonds',
        'net_diamonds',
        'conversion_rate',
        'rcoins_amount',
        'balance_after',
        'live_room_id',
        'note',
    ];

    protected $casts = [
        'quantity'            => 'integer',
        'diamond_value'       => 'decimal:2',
        'commission_percent'  => 'decimal:2',
        'commission_diamonds' => 'decimal:2',
        'net_diamonds'        => 'decimal:2',
        'conversion_rate'     => 'decimal:4',
        'rcoins_amount'       => 'decimal:2',
        'balance_after'       => 'decimal:2',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class, 'gift_id');
    }
}
