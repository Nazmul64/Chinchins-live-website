<?php

namespace Database\Seeders;

use App\Models\FacebookLandingPage;
use App\Models\FacebookPixel;
use App\Models\FacebookTrackingEvent;
use Illuminate\Database\Seeder;

class FacebookLandingPageSeeder extends Seeder
{
    /**
     * Seed default Chinchins Live Facebook Ads landing pages & demo inactive pixel template.
     */
    public function run(): void
    {
        $screenshots = [
            ['path' => 'uploads/landing-pages/chinchins/screen-live-feed.jpg', 'caption' => 'Live Rooms & Discover'],
            ['path' => 'uploads/landing-pages/chinchins/screen-video-call.png', 'caption' => '1-on-1 HD Video Call'],
            ['path' => 'uploads/landing-pages/chinchins/screen-host-profile.jpg', 'caption' => 'Host Profiles & VIP'],
            ['path' => 'uploads/landing-pages/chinchins/screen-live-chat.png', 'caption' => 'Live Chat & Inbox'],
        ];

        $pages = [
            [
                'title'              => 'Chinchins Live — Official App Download',
                'slug'               => 'download',
                'app_name'           => 'Chinchins.live',
                'logo'               => 'uploads/landing-pages/defaults/chinchins-logo.svg',
                'banner_image'       => 'uploads/landing-pages/chinchins/hero-promo-banner.jpg',
                'heading'            => 'Meet New People, Go Live & Make Friends!',
                'subheading'         => 'Join Chinchins Live for crystal-clear HD live video streaming, 1-on-1 private video calls, multi-guest party rooms, and real-time social chat.',
                'description'        => 'Chinchins Live connects you with exciting streamers and real friends worldwide. Go live in 1 tap, enjoy zero-latency 1-on-1 video calls, send 160+ animated luxury gifts, and hang out in lively voice & video party rooms 24/7.',
                'features'           => FacebookLandingPage::defaultFeatures(),
                'screenshots'        => $screenshots,
                'how_it_works'       => FacebookLandingPage::defaultHowItWorks(),
                'download_link'      => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
                'cta_button_text'    => 'Download Now',
                'cta_final_message'  => 'Ready to Go Live & Meet Amazing Friends? Download Chinchins Live Free on Google Play!',
                'contact_email'      => 'support@chinchins.live',
                'meta_title'         => 'Chinchins Live — Live Video Streaming, 1-on-1 Video Calls & Social Chat',
                'meta_description'   => 'Meet new people, go live, and make friends on Chinchins Live! Download free on Google Play Store.',
                'theme_config'       => [
                    'primary_color'   => '#ec4899',
                    'secondary_color' => '#8b5cf6',
                    'accent_color'    => '#f59e0b',
                    'style'           => 'vibrant-dark',
                ],
                'enable_lead_form'   => true,
                'status'             => 'active',
            ],
            [
                'title'              => 'Chinchins Live — Facebook Ads Campaign',
                'slug'               => 'facebook-campaign',
                'app_name'           => 'Chinchins.live',
                'logo'               => 'uploads/landing-pages/defaults/chinchins-logo.svg',
                'banner_image'       => 'uploads/landing-pages/chinchins/hero-promo-banner.jpg',
                'heading'            => 'Meet New People, Go Live & Make Friends!',
                'subheading'         => 'Watch live streams, join fun party rooms, and connect face-to-face on Chinchins Live — free on Google Play.',
                'description'        => 'Experience real-time HD video streaming, instant messaging, animated gifts, and verified 1-on-1 video calls on Chinchins Live.',
                'features'           => FacebookLandingPage::defaultFeatures(),
                'screenshots'        => $screenshots,
                'how_it_works'       => FacebookLandingPage::defaultHowItWorks(),
                'download_link'      => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
                'cta_button_text'    => 'Download Now',
                'cta_final_message'  => 'Join 100K+ users streaming live right now — Download Chinchins Live on Google Play!',
                'contact_email'      => 'support@chinchins.live',
                'meta_title'         => 'Download Chinchins Live — Go Live & Video Chat Free',
                'meta_description'   => 'Install Chinchins Live on Android to watch live streams, join party rooms, and make new friends.',
                'theme_config'       => [
                    'primary_color'   => '#ec4899',
                    'secondary_color' => '#8b5cf6',
                    'accent_color'    => '#f59e0b',
                    'style'           => 'vibrant-dark',
                ],
                'enable_lead_form'   => true,
                'status'             => 'active',
            ],
        ];

        foreach ($pages as $pageData) {
            $page = FacebookLandingPage::updateOrCreate(
                ['slug' => $pageData['slug']],
                $pageData
            );

            foreach (FacebookTrackingEvent::defaultDefinitions() as $eventName => $def) {
                FacebookTrackingEvent::firstOrCreate(
                    ['landing_page_id' => $page->id, 'event_name' => $eventName],
                    [
                        'event_type'     => $def['event_type'],
                        'trigger_action' => $def['trigger_action'],
                        'is_enabled'     => $def['is_enabled'],
                        'send_browser'   => $def['send_browser'],
                        'send_capi'      => $def['send_capi'],
                        'custom_params'  => $def['custom_params'],
                        'description'    => $def['description'],
                    ]
                );
            }
        }

        // Seed one clearly labeled INACTIVE demo Pixel template (never fires until admin replaces ID & activates)
        FacebookPixel::firstOrCreate(
            ['pixel_id' => '123456789012345'],
            [
                'pixel_name'               => 'Chinchins Main Pixel (Demo Template)',
                'enable_pixel'             => false,
                'enable_advanced_matching' => true,
                'enable_capi'              => false,
                'status'                   => 'inactive',
                'notes'                    => 'Replace with your real Meta Pixel ID from Events Manager and set status to Active.',
            ]
        );
    }
}
