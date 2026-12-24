<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardRewardClaim extends Model
{
    protected $fillable = [
        'user_id',
        'result_id',
        'reward_type',
        'reward_amount',
        'status',
        'claimed_at',
    ];

    protected $casts = [
        'reward_amount' => 'float',
        'claimed_at'    => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function result()
    {
        return $this->belongsTo(LeaderboardResult::class, 'result_id');
    }
}
