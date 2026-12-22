<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'level_number',
        'title',
        'description',
        'required_coins',
        'required_stream_minutes',
        'badge_icon',
        'badge_color',
        'is_active',
    ];

    protected $casts = [
        'level_number'            => 'integer',
        'required_coins'          => 'integer',
        'required_stream_minutes' => 'integer',
        'is_active'               => 'boolean',
    ];

    protected $appends = ['badge_icon_url', 'formatted_duration'];

    public function getBadgeIconUrlAttribute(): ?string
    {
        return $this->badge_icon ? CoinPackage::resolveAssetUrl($this->badge_icon) : null;
    }

    public function getFormattedDurationAttribute(): string
    {
        $mins = (int) $this->required_stream_minutes;
        $hrs = intdiv($mins, 60);
        $rem = $mins % 60;
        if ($hrs > 0 && $rem > 0) return "{$hrs}h {$rem}m";
        if ($hrs > 0) return $hrs === 1 ? '1 hr' : "{$hrs} hrs";
        return "{$rem}m";
    }
}
