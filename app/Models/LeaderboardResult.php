<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardResult extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'period_type',
        'period_start',
        'period_end',
        'final_rank',
        'final_score',
        'reward_amount',
        'reward_type',
        'badge_name',
        'reward_status',
    ];

    protected $casts = [
        'period_start'  => 'datetime',
        'period_end'    => 'datetime',
        'final_score'   => 'float',
        'reward_amount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function claim()
    {
        return $this->hasOne(LeaderboardRewardClaim::class, 'result_id');
    }
}
