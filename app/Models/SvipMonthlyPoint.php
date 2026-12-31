<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipMonthlyPoint extends Model
{
    protected $fillable = [
        'user_id',
        'month',
        'total_eligible_diamonds',
        'total_points',
        'spent_points',
        'current_level',
        'next_level',
    ];

    protected $casts = ['total_eligible_diamonds' => 'float'];
}
