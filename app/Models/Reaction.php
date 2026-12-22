<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reaction extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'image_url', 'format', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $appends = ['full_image_url'];

    public function getFullImageUrlAttribute(): ?string
    {
        return $this->image_url ? CoinPackage::resolveAssetUrl($this->image_url) : null;
    }
}
