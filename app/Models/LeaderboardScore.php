<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardScore extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'period_type',
        'period_start',
        'period_end',
        'total_score',
        'rank_position',
    ];

    protected $casts = [
        'period_start' => 'datetime',
        'period_end'   => 'datetime',
        'total_score'  => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
