<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostAgencyWallet extends Model
{
    use HasFactory;

    protected $table = 'host_agency_wallets';

    protected $fillable = [
        'owner_type',
        'owner_id',
        'currency',
        'total_earnings',
        'available_balance',
        'pending_balance',
        'locked_balance',
        'total_withdrawals',
        'total_bonuses',
        'total_adjustments',
    ];

    protected $casts = [
        'owner_id'          => 'integer',
        'total_earnings'    => 'decimal:4',
        'available_balance' => 'decimal:4',
        'pending_balance'   => 'decimal:4',
        'locked_balance'    => 'decimal:4',
        'total_withdrawals' => 'decimal:4',
        'total_bonuses'     => 'decimal:4',
        'total_adjustments' => 'decimal:4',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(HostAgencyWalletTransaction::class, 'wallet_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(HostAgencyWithdrawal::class, 'wallet_id');
    }
}
