<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionalCallUsage extends Model
{
    use HasFactory;

    protected $table = 'promotional_call_usage';

    protected $fillable = [
        'campaign_id',
        'user_id',
        'host_id',
        'call_session_id',
        'trial_duration',
        'usage_date',
        'status',
    ];

    protected $casts = [
        'campaign_id' => 'integer',
        'user_id' => 'integer',
        'host_id' => 'integer',
        'call_session_id' => 'integer',
        'trial_duration' => 'integer',
        'usage_date' => 'date',
    ];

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
