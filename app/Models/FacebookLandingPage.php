<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacebookLandingPage extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'facebook_landing_pages';

    protected $fillable = [
        'title',
        'slug',
        'app_name',
        'logo',
        'banner_image',
        'heading',
        'subheading',
        'description',
        'features',
        'screenshots',
        'how_it_works',
        'video_url',
        'download_link',
        'cta_button_text',
        'cta_final_message',
        'contact_email',
        'contact_url',
        'privacy_policy_url',
        'terms_url',
        'meta_title',
        'meta_description',
        'theme_config',
        'enable_lead_form',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'features'         => 'array',
        'screenshots'      => 'array',
        'how_it_works'     => 'array',
        'theme_config'     => 'array',
        'enable_lead_form' => 'boolean',
    ];

    public const RESERVED_SLUGS = [
        'login', 'logout', 'admin', 'api', 'dashboard', 'profile', 'reseller',
        'wallet', 'kyc', 'deposit', 'withdraw', 'payment-methods', 'coin-packages',
        'call', 'auth', 'up', 'storage', 'uploads', 'assets', 'lp-track', 'lp-consent',
    ];

    public function pixels(): BelongsToMany
    {
        return $this->belongsToMany(
            FacebookPixel::class,
            'facebook_landing_page_pixels',
            'landing_page_id',
            'pixel_id'
        )->withPivot(['is_primary', 'sort_order'])
         ->withTimestamps()
         ->orderBy('facebook_landing_page_pixels.sort_order');
    }

    public function activePixels(): BelongsToMany
    {
        return $this->pixels()
            ->where('facebook_pixels.status', 'active')
            ->where('facebook_pixels.enable_pixel', true);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(FacebookTrackingEvent::class, 'landing_page_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(LandingPageVisit::class, 'landing_page_id');
    }

    public function eventLogs(): HasMany
    {
        return $this->hasMany(LandingPageEventLog::class, 'landing_page_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(LandingPageCampaign::class, 'landing_page_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getPublicUrlAttribute(): string
    {
        return url('/' . ltrim($this->slug, '/'));
    }

    /**
     * Resolve effective tracking event configurations for this landing page,
     * falling back to system defaults for any missing event.
     */
    public function getEffectiveEventsConfig(): array
    {
        $defaults = FacebookTrackingEvent::defaultDefinitions();
        $configured = $this->trackingEvents()->get()->keyBy('event_name');

        $result = [];
        foreach ($defaults as $eventName => $def) {
            $row = $configured->get($eventName);
            $result[$eventName] = [
                'event_name'     => $eventName,
                'event_type'     => $row->event_type ?? $def['event_type'],
                'trigger_action' => $row->trigger_action ?? $def['trigger_action'],
                'is_enabled'     => $row ? (bool) $row->is_enabled : (bool) $def['is_enabled'],
                'send_browser'   => $row ? (bool) $row->send_browser : (bool) $def['send_browser'],
                'send_capi'      => $row ? (bool) $row->send_capi : (bool) $def['send_capi'],
                'custom_params'  => $row && is_array($row->custom_params) ? $row->custom_params : ($def['custom_params'] ?? []),
                'description'    => $row->description ?? $def['description'],
            ];
        }

        // Also include any extra custom events created for this page
        foreach ($configured as $eventName => $row) {
            if (!isset($result[$eventName])) {
                $result[$eventName] = [
                    'event_name'     => $row->event_name,
                    'event_type'     => $row->event_type,
                    'trigger_action' => $row->trigger_action,
                    'is_enabled'     => (bool) $row->is_enabled,
                    'send_browser'   => (bool) $row->send_browser,
                    'send_capi'      => (bool) $row->send_capi,
                    'custom_params'  => $row->custom_params ?? [],
                    'description'    => $row->description ?? '',
                ];
            }
        }

        return $result;
    }

    /**
     * Default feature list aligned with Chinchins Live SRS Section 3.
     */
    public static function defaultFeatures(): array
    {
        return [
            [
                'icon'        => 'fa-solid fa-video',
                'title'       => 'Live Video Streaming',
                'description' => 'Go live in HD anytime, showcase your talent, receive animated gifts, and climb the daily leaderboard.',
            ],
            [
                'icon'        => 'fa-solid fa-phone-volume',
                'title'       => 'One-to-One Video Call',
                'description' => 'Crystal-clear low-latency private video calls to connect face-to-face with verified hosts and friends.',
            ],
            [
                'icon'        => 'fa-solid fa-comments',
                'title'       => 'Live Chat & Messaging',
                'description' => 'Instant real-time messaging, voice notes, photo sharing, and interactive live room chat.',
            ],
            [
                'icon'        => 'fa-solid fa-user-group',
                'title'       => 'Make New Friends',
                'description' => 'Match with friendly people locally and globally who share your interests and energy.',
            ],
            [
                'icon'        => 'fa-solid fa-microphone-lines',
                'title'       => 'Party & Social Features',
                'description' => 'Join multi-guest voice & video party rooms, PK battles, VIP clubs, and luxury gift drops.',
            ],
            [
                'icon'        => 'fa-solid fa-compass',
                'title'       => 'Discover Online Users',
                'description' => 'Browse active hosts and creators online right now and start an instant conversation.',
            ],
        ];
    }

    /**
     * Default "How It Works" steps aligned with SRS Section 3.
     */
    public static function defaultHowItWorks(): array
    {
        return [
            ['step' => '01', 'title' => 'Download Chinchins Live', 'description' => 'Tap Download Now to install Chinchins Live safely from Google Play Store.'],
            ['step' => '02', 'title' => 'Create Your Account', 'description' => 'Sign up in seconds with your phone or social profile and customize your avatar.'],
            ['step' => '03', 'title' => 'Discover New Friends', 'description' => 'Explore live rooms, trending creators, and online users near you or worldwide.'],
            ['step' => '04', 'title' => 'Start Live Streaming', 'description' => 'Host your own live stream or multi-guest party room and earn virtual gifts.'],
            ['step' => '05', 'title' => 'Connect With People', 'description' => 'Enjoy 1-on-1 HD video calls, instant chat, and vibrant social communities 24/7.'],
        ];
    }
}
