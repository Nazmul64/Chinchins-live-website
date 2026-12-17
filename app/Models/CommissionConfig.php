<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionConfig extends Model
{
    use HasFactory;

    protected $table = 'commission_configs';

    protected $fillable = [
        'name',
        'scope',
        'host_type',
        'host_percentage',
        'agency_percentage',
        'platform_percentage',
        'coin_to_currency_rate',
        'currency',
        'country_code',
        'effective_from',
        'effective_until',
        'is_default',
        'status',
        'created_by',
    ];

    protected $casts = [
        'host_percentage'       => 'decimal:2',
        'agency_percentage'     => 'decimal:2',
        'platform_percentage'   => 'decimal:2',
        'coin_to_currency_rate' => 'decimal:4',
        'effective_from'        => 'datetime',
        'effective_until'       => 'datetime',
        'is_default'            => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
            });
    }
}
