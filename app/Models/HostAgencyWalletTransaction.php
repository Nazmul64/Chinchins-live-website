<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostAgencyWalletTransaction extends Model
{
    use HasFactory;

    protected $table = 'host_agency_wallet_transactions';

    protected $fillable = [
        'wallet_id',
        'transaction_reference',
        'transaction_type',
        'source_type',
        'source_id',
        'credit',
        'debit',
        'balance_after',
        'status',
        'description',
        'created_by',
    ];

    protected $casts = [
        'credit'        => 'decimal:4',
        'debit'         => 'decimal:4',
        'balance_after' => 'decimal:4',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(HostAgencyWallet::class, 'wallet_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
