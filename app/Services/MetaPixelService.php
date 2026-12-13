<?php

namespace App\Services;

use App\Models\FacebookLandingPage;
use App\Models\FacebookPixel;
use App\Models\LandingPageCampaign;
use App\Models\LandingPageEventLog;
use App\Models\LandingPageVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaPixelService
{
    public const GRAPH_API_VERSION = 'v21.0';

    public function __construct(
        protected CampaignTrackingService $campaignService
    ) {}

    /**
     * Return unique active operational pixels for browser initialization (never includes access_token).
     */
    public function getActiveBrowserPixels(FacebookLandingPage $page): Collection
    {
        return $page->activePixels()
            ->get()
            ->filter(fn (FacebookPixel $pixel) => $pixel->isOperational() && !empty($pixel->pixel_id))
            ->unique('pixel_id')
            ->values();
    }

    /**
     * Generate a deterministic-safe unique event_id for Browser <-> CAPI deduplication.
     */
    public function generateEventId(string $eventName = 'evt'): string
    {
        $prefix = preg_replace('/[^a-z0-9]/', '', strtolower($eventName)) ?: 'evt';
        return $prefix . '_' . Str::uuid()->toString();
    }

    /**
     * Record a landing page event in Laravel DB and dispatch Meta Conversions API (CAPI) if enabled.
     * Ensures deduplication by (landing_page_id, pixel_id, event_id).
     */
    public function trackEvent(
        Request $request,
        FacebookLandingPage $page,
        string $eventName,
        array $options = []
    ): array {
        $eventsConfig = $page->getEffectiveEventsConfig();
        $eventConfig  = $eventsConfig[$eventName] ?? null;

        if ($eventConfig && !$eventConfig['is_enabled']) {
            return [
                'tracked'  => false,
                'reason'   => 'Event disabled for this landing page.',
                'event_id' => $options['event_id'] ?? null,
            ];
        }

        $eventId = $this->sanitizeEventId($options['event_id'] ?? null) ?? $this->generateEventId($eventName);
        $eventType = $eventConfig['event_type'] ?? ($options['event_type'] ?? 'standard');
        $sendBrowser = $eventConfig['send_browser'] ?? true;
        $sendCapi = $eventConfig['send_capi'] ?? true;

        $visitorToken = $options['visitor_token'] ?? $this->campaignService->getOrCreateVisitorToken($request);
        $attribution  = $options['attribution'] ?? $this->campaignService->resolveAttribution($request);
        $deviceInfo   = $options['device'] ?? $this->campaignService->parseDeviceInfo($request->userAgent());
        $country      = $options['country'] ?? $this->campaignService->resolveCountry($request);
        $consent      = $options['consent'] ?? $this->campaignService->hasCookieConsent($request);

        /** @var LandingPageVisit|null $visit */
        $visit = $options['visit'] ?? LandingPageVisit::where('landing_page_id', $page->id)
            ->where('visitor_token', $visitorToken)
            ->latest('id')
            ->first();

        $campaignId = $options['campaign_id'] ?? $visit?->campaign_id;

        $eventSourceUrl = $options['event_source_url'] ?? $request->fullUrl();
        $browserFired   = (bool) ($options['browser_fired'] ?? $sendBrowser);
        $customData     = array_merge(
            $eventConfig['custom_params'] ?? [],
            $options['custom_data'] ?? [],
            array_filter([
                'utm_source'   => $attribution['utm_source'] ?? null,
                'utm_medium'   => $attribution['utm_medium'] ?? null,
                'utm_campaign' => $attribution['utm_campaign'] ?? null,
                'utm_content'  => $attribution['utm_content'] ?? null,
                'utm_term'     => $attribution['utm_term'] ?? null,
                'landing_slug' => $page->slug,
            ])
        );

        $activePixels = $this->getActiveBrowserPixels($page);
        $logs = [];

        if ($activePixels->isEmpty()) {
            // Still record in Laravel local analytics DB without any pixel script/CAPI
            $log = $this->upsertEventLog($page, null, $visit, $campaignId, [
                'visitor_token'     => $visitorToken,
                'event_id'          => $eventId,
                'event_name'        => $eventName,
                'event_type'        => $eventType,
                'source'            => 'browser',
                'browser_fired'     => false,
                'capi_sent'         => false,
                'capi_success'      => false,
                'event_source_url'  => $eventSourceUrl,
                'attribution'       => $attribution,
                'device'            => $deviceInfo,
                'country'           => $country,
                'client_ip'         => $request->ip(),
                'client_user_agent' => $request->userAgent(),
                'payload'           => $customData,
            ]);
            $logs[] = $log;
        } else {
            foreach ($activePixels as $pixel) {
                $capiResult = [
                    'sent'        => false,
                    'success'     => false,
                    'status_code' => null,
                    'response'    => null,
                ];

                if ($sendCapi && $pixel->canSendCapi() && ($options['dispatch_capi'] ?? true)) {
                    $capiResult = $this->dispatchCapiEvent(
                        $pixel,
                        $eventName,
                        $eventId,
                        $eventSourceUrl,
                        $request->ip(),
                        (string) $request->userAgent(),
                        $attribution,
                        $customData,
                        $options['user_data'] ?? [],
                        $consent
                    );
                }

                $source = match (true) {
                    $browserFired && $capiResult['sent'] => 'both',
                    $capiResult['sent'] => 'server',
                    default => 'browser',
                };

                $log = $this->upsertEventLog($page, $pixel, $visit, $campaignId, [
                    'visitor_token'     => $visitorToken,
                    'event_id'          => $eventId,
                    'event_name'        => $eventName,
                    'event_type'        => $eventType,
                    'source'            => $source,
                    'browser_fired'     => $browserFired,
                    'capi_sent'         => $capiResult['sent'],
                    'capi_success'      => $capiResult['success'],
                    'capi_status_code'  => $capiResult['status_code'],
                    'capi_response'     => $capiResult['response'],
                    'event_source_url'  => $eventSourceUrl,
                    'attribution'       => $attribution,
                    'device'            => $deviceInfo,
                    'country'           => $country,
                    'client_ip'         => $request->ip(),
                    'client_user_agent' => $request->userAgent(),
                    'payload'           => $customData,
                ]);
                $logs[] = $log;
            }
        }

        // Increment campaign aggregate counters on newly logged DownloadClick or Lead
        if ($campaignId && ($options['increment_campaign'] ?? true)) {
            $wasNewlyCreated = collect($logs)->contains(fn ($l) => $l && $l->wasRecentlyCreated);
            if ($wasNewlyCreated) {
                if ($eventName === 'DownloadClick') {
                    LandingPageCampaign::where('id', $campaignId)->increment('download_clicks_count');
                } elseif (in_array($eventName, ['Lead', 'CompleteRegistration'], true)) {
                    LandingPageCampaign::where('id', $campaignId)->increment('leads_count');
                }
            }
        }

        return [
            'tracked'  => true,
            'event_id' => $eventId,
            'logs'     => $logs,
        ];
    }

    /**
     * Send a test event from Admin Pixel Settings using the configured test_event_code.
     */
    public function sendTestCapiEvent(FacebookPixel $pixel, Request $request): array
    {
        $token = $pixel->decrypted_access_token;
        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Access Token is required to test Conversions API.',
            ];
        }

        $eventId = $this->generateEventId('test');
        $result = $this->dispatchCapiEvent(
            $pixel,
            'PageView',
            $eventId,
            url('/'),
            $request->ip(),
            (string) $request->userAgent(),
            [],
            ['content_name' => 'Admin CAPI Connection Test'],
            [],
            false
        );

        return [
            'success'     => $result['success'],
            'status_code' => $result['status_code'],
            'event_id'    => $eventId,
            'response'    => $result['response'],
            'message'     => $result['success']
                ? 'Test event delivered to Meta Conversions API! Check Events Manager -> Test Events.'
                : 'Meta CAPI returned an error. Verify Pixel ID, Access Token, and Test Event Code.',
        ];
    }

    /**
     * Dispatch a server-side Conversions API (CAPI) request to Meta Graph API.
     * Access token is kept strictly in memory and never logged.
     */
    protected function dispatchCapiEvent(
        FacebookPixel $pixel,
        string $eventName,
        string $eventId,
        string $eventSourceUrl,
        ?string $clientIp,
        string $clientUserAgent,
        array $attribution,
        array $customData,
        array $rawUserData,
        bool $cookieConsent
    ): array {
        $accessToken = $pixel->decrypted_access_token;
        if (empty($accessToken)) {
            return ['sent' => false, 'success' => false, 'status_code' => null, 'response' => null];
        }

        $userData = array_filter([
            'client_ip_address' => $clientIp,
            'client_user_agent' => $clientUserAgent ?: null,
            'fbp'               => $cookieConsent ? ($attribution['fbp'] ?? null) : null,
            'fbc'               => $cookieConsent ? ($attribution['fbc'] ?? null) : null,
        ]);

        // Only send hashed PII for Advanced Matching when explicitly enabled AND user consented
        if ($pixel->enable_advanced_matching && $cookieConsent) {
            if (!empty($rawUserData['email'])) {
                $userData['em'] = [hash('sha256', strtolower(trim((string) $rawUserData['email'])))];
            }
            if (!empty($rawUserData['phone'])) {
                $digits = preg_replace('/\D+/', '', (string) $rawUserData['phone']);
                if ($digits !== '') {
                    $userData['ph'] = [hash('sha256', $digits)];
                }
            }
            if (!empty($rawUserData['external_id'])) {
                $userData['external_id'] = [hash('sha256', (string) $rawUserData['external_id'])];
            }
        }

        $eventPayload = [
            'event_name'       => $eventName,
            'event_time'       => time(),
            'event_id'         => $eventId,
            'event_source_url' => $eventSourceUrl,
            'action_source'    => 'website',
            'user_data'        => $userData,
            'custom_data'      => $customData,
        ];

        $body = [
            'data' => [$eventPayload],
        ];

        if (!empty($pixel->test_event_code)) {
            $body['test_event_code'] = trim($pixel->test_event_code);
        }

        $endpoint = sprintf(
            'https://graph.facebook.com/%s/%s/events',
            self::GRAPH_API_VERSION,
            $pixel->pixel_id
        );

        try {
            $response = Http::timeout(4)
                ->withQueryParameters(['access_token' => $accessToken])
                ->acceptJson()
                ->post($endpoint, $body);

            $json = $response->json();
            $sanitizedResponse = is_array($json) ? $json : ['raw_status' => $response->status()];

            return [
                'sent'        => true,
                'success'     => $response->successful(),
                'status_code' => $response->status(),
                'response'    => $sanitizedResponse,
            ];
        } catch (\Throwable $e) {
            // Never log access token or full exception URL with query params
            Log::warning('Meta CAPI dispatch failed', [
                'pixel_id'   => $pixel->pixel_id,
                'event_name' => $eventName,
                'event_id'   => $eventId,
                'error'      => Str::limit($e->getMessage(), 200),
            ]);

            return [
                'sent'        => true,
                'success'     => false,
                'status_code' => 0,
                'response'    => ['error' => 'Network timeout or connection error'],
            ];
        }
    }

    /**
     * Upsert event log while guaranteeing deduplication on (landing_page_id, pixel_id, event_id).
     */
    protected function upsertEventLog(
        FacebookLandingPage $page,
        ?FacebookPixel $pixel,
        ?LandingPageVisit $visit,
        ?int $campaignId,
        array $data
    ): ?LandingPageEventLog {
        $existing = LandingPageEventLog::where('landing_page_id', $page->id)
            ->where('pixel_id', $pixel?->id)
            ->where('event_id', $data['event_id'])
            ->first();

        if ($existing) {
            // Merge browser/CAPI status without creating a duplicate row
            $updates = [];
            if ($data['browser_fired'] && !$existing->browser_fired) {
                $updates['browser_fired'] = true;
            }
            if ($data['capi_sent'] && !$existing->capi_sent) {
                $updates['capi_sent'] = true;
                $updates['capi_success'] = $data['capi_success'];
                $updates['capi_status_code'] = $data['capi_status_code'];
                $updates['capi_response'] = $data['capi_response'];
            }
            if (!empty($updates)) {
                $newBrowser = $updates['browser_fired'] ?? $existing->browser_fired;
                $newCapi    = $updates['capi_sent'] ?? $existing->capi_sent;
                $updates['source'] = ($newBrowser && $newCapi) ? 'both' : ($newCapi ? 'server' : 'browser');
                $existing->update($updates);
            }
            return $existing;
        }

        $attribution = $data['attribution'] ?? [];
        $device      = $data['device'] ?? [];

        return LandingPageEventLog::create([
            'landing_page_id'   => $page->id,
            'pixel_id'          => $pixel?->id,
            'visit_id'          => $visit?->id,
            'campaign_id'       => $campaignId,
            'visitor_token'     => $data['visitor_token'],
            'event_id'          => $data['event_id'],
            'event_name'        => $data['event_name'],
            'event_type'        => $data['event_type'],
            'source'            => $data['source'],
            'browser_fired'     => $data['browser_fired'],
            'capi_sent'         => $data['capi_sent'],
            'capi_success'      => $data['capi_success'],
            'capi_status_code'  => $data['capi_status_code'] ?? null,
            'capi_response'     => $data['capi_response'] ?? null,
            'event_source_url'  => Str::limit((string) ($data['event_source_url'] ?? ''), 1000, ''),
            'action_source'     => 'website',
            'utm_source'        => $attribution['utm_source'] ?? null,
            'utm_medium'        => $attribution['utm_medium'] ?? null,
            'utm_campaign'      => $attribution['utm_campaign'] ?? null,
            'utm_content'       => $attribution['utm_content'] ?? null,
            'utm_term'          => $attribution['utm_term'] ?? null,
            'fbclid'            => $attribution['fbclid'] ?? null,
            'device_type'       => $device['device_type'] ?? null,
            'country'           => $data['country'] ?? null,
            'browser'           => $device['browser'] ?? null,
            'client_ip'         => $data['client_ip'] ?? null,
            'client_user_agent' => Str::limit((string) ($data['client_user_agent'] ?? ''), 500, ''),
            'payload'           => $data['payload'] ?? [],
            'occurred_at'       => now(),
        ]);
    }

    protected function sanitizeEventId(?string $eventId): ?string
    {
        if (!is_string($eventId)) {
            return null;
        }
        $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', trim($eventId));
        return ($clean !== '' && strlen($clean) >= 6) ? Str::limit($clean, 100, '') : null;
    }
}
