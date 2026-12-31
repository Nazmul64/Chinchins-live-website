<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipBanner extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'button_text',
        'media_url',
        'media_type',
        'action_url',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'status'     => 'boolean',
        'sort_order' => 'integer',
    ];
}
