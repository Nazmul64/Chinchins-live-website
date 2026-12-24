<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardCategory extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'score_unit',
        'status',
        'auto_reward',
        'auto_claim',
        'exclude_blocked_users',
        'settings',
    ];

    protected $casts = [
        'status'                => 'boolean',
        'auto_reward'           => 'boolean',
        'auto_claim'            => 'boolean',
        'exclude_blocked_users' => 'boolean',
        'settings'              => 'array',
    ];
}
