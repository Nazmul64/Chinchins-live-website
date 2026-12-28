<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeautyEffect extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'banuba_effect_id',
        'effect_type',
        'sub_category',
        'thumbnail',
        'asset_path',
        'is_premium',
        'status',
        'sort_order',
        'min_value',
        'max_value',
        'default_value',
        'config',
    ];

    protected $casts = [
        'is_premium'    => 'boolean',
        'status'        => 'boolean',
        'sort_order'    => 'integer',
        'min_value'     => 'float',
        'max_value'     => 'float',
        'default_value' => 'float',
        'config'        => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(BeautyCategory::class, 'category_id');
    }
}
