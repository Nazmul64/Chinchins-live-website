<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPageVisit extends Model
{
    use HasFactory;

    protected $table = 'landing_page_visits';

    protected $fillable = [
        'landing_page_id',
        'campaign_id',
        'visitor_token',
        'session_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'fbclid',
        'fbp',
        'fbc',
        'landing_page_url',
        'referrer',
        'ip_address',
        'country',
        'device_type',
        'browser',
        'os',
        'user_agent',
        'is_unique',
        'cookie_consent',
        'visited_at',
    ];

    protected $casts = [
        'is_unique'      => 'boolean',
        'cookie_consent' => 'boolean',
        'visited_at'     => 'datetime',
    ];

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(FacebookLandingPage::class, 'landing_page_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(LandingPageCampaign::class, 'campaign_id');
    }

    public function eventLogs(): HasMany
    {
        return $this->hasMany(LandingPageEventLog::class, 'visit_id');
    }
}
