<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Immutable financial audit record for platform-sponsored promotional call costs.
 */
class PromotionalCallCost extends Model
{
    public $timestamps = false;

    protected $table = 'promotional_call_costs';

    protected $fillable = [
        'campaign_id',
        'call_session_id',
        'user_id',
        'host_id',
        'promotional_duration',
        'host_compensation',
        'platform_cost',
        'billing_notes',
        'created_at',
    ];

    protected $casts = [
        'campaign_id' => 'integer',
        'call_session_id' => 'integer',
        'user_id' => 'integer',
        'host_id' => 'integer',
        'promotional_duration' => 'integer',
        'host_compensation' => 'integer',
        'platform_cost' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('PromotionalCallCost records are immutable and cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('PromotionalCallCost records are immutable and cannot be deleted.');
        });
    }

    public function campaign()
    {
        return $this->belongsTo(PromotionalCallCampaign::class, 'campaign_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function callSession()
    {
        return $this->belongsTo(CallSession::class, 'call_session_id');
    }
}
