<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostAgencyWithdrawal extends Model
{
    use HasFactory;

    protected $table = 'host_agency_withdrawals';

    protected $fillable = [
        'withdrawal_reference',
        'owner_type',
        'owner_id',
        'user_id',
        'wallet_id',
        'amount',
        'currency',
        'payment_method',
        'account_number',
        'account_holder_name',
        'payment_details',
        'request_note',
        'status',
        'transaction_reference',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'paid_at',
    ];

    protected $casts = [
        'amount'          => 'decimal:4',
        'payment_details' => 'array',
        'reviewed_at'     => 'datetime',
        'paid_at'         => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(HostAgencyWallet::class, 'wallet_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class, 'owner_id');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class, 'owner_id');
    }
}
