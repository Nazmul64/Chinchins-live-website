<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RelationshipGoal extends Model
{
    use HasFactory;

    protected $fillable = [
        'icon',
        'title',
        'description',
        'coin_cost',
        'gift_name',
        'center_media_path',
        'center_media_type',
        'gift_media_path',
        'gift_media_type',
        'sort_order',
        'is_active',
    ];

    protected $appends = ['center_media_url', 'gift_media_url'];

    public function getCenterMediaUrlAttribute(): ?string
    {
        if (empty($this->center_media_path)) return null;
        $clean = str_replace('\\', '/', trim($this->center_media_path));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        $origin = app()->runningInConsole()
            ? rtrim((string) config('app.url'), '/')
            : rtrim(request()->getSchemeAndHttpHost(), '/');
        return $origin . '/' . ltrim($clean, '/');
    }

    public function getGiftMediaUrlAttribute(): ?string
    {
        if (empty($this->gift_media_path)) return null;
        $clean = str_replace('\\', '/', trim($this->gift_media_path));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        $origin = app()->runningInConsole()
            ? rtrim((string) config('app.url'), '/')
            : rtrim(request()->getSchemeAndHttpHost(), '/');
        return $origin . '/' . ltrim($clean, '/');
    }

    protected $casts = [
        'coin_cost'  => 'integer',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'relationship_goal_id');
    }
}
