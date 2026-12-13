<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPageCampaign extends Model
{
    use HasFactory;

    protected $table = 'landing_page_campaigns';

    protected $fillable = [
        'landing_page_id',
        'campaign_key',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'visits_count',
        'unique_visitors_count',
        'download_clicks_count',
        'leads_count',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
    ];

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(FacebookLandingPage::class, 'landing_page_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(LandingPageVisit::class, 'campaign_id');
    }

    public function eventLogs(): HasMany
    {
        return $this->hasMany(LandingPageEventLog::class, 'campaign_id');
    }
}
