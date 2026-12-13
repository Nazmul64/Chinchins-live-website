<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookTrackingEvent extends Model
{
    use HasFactory;

    protected $table = 'facebook_tracking_events';

    protected $fillable = [
        'landing_page_id',
        'event_name',
        'event_type',
        'trigger_action',
        'is_enabled',
        'send_browser',
        'send_capi',
        'custom_params',
        'description',
    ];

    protected $casts = [
        'is_enabled'    => 'boolean',
        'send_browser'  => 'boolean',
        'send_capi'     => 'boolean',
        'custom_params' => 'array',
    ];

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(FacebookLandingPage::class, 'landing_page_id');
    }

    /**
     * Standard + Custom tracking events defined in SRS Section 6.
     */
    public static function defaultDefinitions(): array
    {
        return [
            'PageView' => [
                'event_type'     => 'standard',
                'trigger_action' => 'page_load',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['content_category' => 'App Landing Page'],
                'description'    => 'Fires automatically when a visitor opens the landing page.',
            ],
            'ViewContent' => [
                'event_type'     => 'standard',
                'trigger_action' => 'section_view',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['content_type' => 'product', 'content_category' => 'Mobile App Details'],
                'description'    => 'Fires once when the visitor views the App Details / Features section.',
            ],
            'DownloadClick' => [
                'event_type'     => 'custom',
                'trigger_action' => 'download_click',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['content_name' => 'Google Play Download Button', 'platform' => 'android'],
                'description'    => 'Custom event fired when clicking the Google Play Download / Install CTA button (distinct from actual store install).',
            ],
            'Lead' => [
                'event_type'     => 'standard',
                'trigger_action' => 'lead_submit',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['content_name' => 'App Early Access / Link Request'],
                'description'    => 'Fires only when a verified lead action (such as requesting an app link or VIP bonus) is completed.',
            ],
            'CompleteRegistration' => [
                'event_type'     => 'standard',
                'trigger_action' => 'registration_complete',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['status' => 'completed'],
                'description'    => 'Fires ONLY when a real website pre-registration or account registration completes successfully.',
            ],
            'Contact' => [
                'event_type'     => 'standard',
                'trigger_action' => 'contact_click',
                'is_enabled'     => true,
                'send_browser'   => true,
                'send_capi'      => true,
                'custom_params'  => ['content_name' => 'Contact Support Button'],
                'description'    => 'Fires when the visitor clicks the Contact Us / Support action button.',
            ],
        ];
    }
}
