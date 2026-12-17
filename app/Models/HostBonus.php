<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostBonus extends Model
{
    use HasFactory;

    protected $table = 'host_bonuses';

    protected $fillable = [
        'host_id',
        'agency_id',
        'bonus_type',
        'title',
        'period_key',
        'target_value',
        'achieved_value',
        'bonus_amount',
        'currency',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'target_value'   => 'decimal:2',
        'achieved_value' => 'decimal:2',
        'bonus_amount'   => 'decimal:4',
        'approved_at'    => 'datetime',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
