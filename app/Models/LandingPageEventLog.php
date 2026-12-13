<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingPageEventLog extends Model
{
    use HasFactory;

    protected $table = 'landing_page_event_logs';

    protected $fillable = [
        'landing_page_id',
        'pixel_id',
        'visit_id',
        'campaign_id',
        'visitor_token',
        'event_id',
        'event_name',
        'event_type',
        'source',
        'browser_fired',
        'capi_sent',
        'capi_success',
        'capi_status_code',
        'capi_response',
        'event_source_url',
        'action_source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'fbclid',
        'device_type',
        'country',
        'browser',
        'client_ip',
        'client_user_agent',
        'payload',
        'occurred_at',
    ];

    protected $casts = [
        'browser_fired' => 'boolean',
        'capi_sent'     => 'boolean',
        'capi_success'  => 'boolean',
        'capi_response' => 'array',
        'payload'       => 'array',
        'occurred_at'   => 'datetime',
    ];

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(FacebookLandingPage::class, 'landing_page_id');
    }

    public function pixel(): BelongsTo
    {
        return $this->belongsTo(FacebookPixel::class, 'pixel_id');
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(LandingPageVisit::class, 'visit_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(LandingPageCampaign::class, 'campaign_id');
    }
}
