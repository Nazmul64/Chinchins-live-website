<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardRankMedal extends Model
{
    protected $fillable = [
        'rank_position',
        'title',
        'image_path',
        'is_active',
    ];

    protected $casts = [
        'rank_position' => 'integer',
        'is_active'     => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }
        return asset(ltrim($this->image_path, '/'));
    }
}
