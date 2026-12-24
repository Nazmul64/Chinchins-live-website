<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardReward extends Model
{
    protected $fillable = [
        'category',
        'period_type',
        'rank_from',
        'rank_to',
        'reward_type',
        'reward_value',
        'badge_id',
        'badge_name',
        'frame_url',
        'title',
        'status',
    ];

    protected $casts = [
        'reward_value' => 'float',
        'status'       => 'boolean',
    ];
}
