<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeautyPreset extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'thumbnail',
        'settings',
        'is_default',
        'is_premium',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'settings'   => 'array',
        'is_default' => 'boolean',
        'is_premium' => 'boolean',
        'status'     => 'boolean',
        'sort_order' => 'integer',
    ];
}
