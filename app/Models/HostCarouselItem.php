<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostCarouselItem extends Model
{
    use HasFactory;

    protected $table = 'host_carousel_items';

    protected $fillable = [
        'host_id',
        'campaign_id',
        'profile_image',
        'promotional_message',
        'display_priority',
        'start_at',
        'end_at',
        'status',
    ];

    protected $casts = [
        'host_id' => 'integer',
        'campaign_id' => 'integer',
        'display_priority' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function campaign()
    {
        return $this->belongsTo(PromotionalCallCampaign::class, 'campaign_id');
    }

    public function scopeActive($query)
    {
        $now = now();
        return $query->where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->whereNull('start_at')->orWhere('start_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', $now);
            })
            ->orderByDesc('display_priority')
            ->orderBy('id');
    }
}
