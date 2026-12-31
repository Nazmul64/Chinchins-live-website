<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HostProfileCardBackground extends Model
{
    protected $table = 'host_profile_card_backgrounds';

    protected $fillable = [
        'card_key',
        'label',
        'recommended_size',
        'image_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) return null;
        $clean = str_replace('\\', '/', trim($this->image_path));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        $origin = app()->runningInConsole()
            ? rtrim((string) config('app.url'), '/')
            : rtrim(request()->getSchemeAndHttpHost(), '/');
        return $origin . '/' . ltrim($clean, '/');
    }
}
