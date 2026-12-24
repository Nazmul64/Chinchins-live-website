<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipPackage extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'price',
        'duration_days',
        'svip_level',
        'svip_points',
        'badge_icon',
        'frame_url',
        'entry_effect_url',
        'nickname_color',
        'chat_bubble_style',
        'benefits',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'price'    => 'float',
        'benefits' => 'array',
        'status'   => 'boolean',
    ];
}
