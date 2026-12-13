<?php

namespace App\Services;

use App\Models\FacebookLandingPage;
use App\Models\LandingPageCampaign;
use App\Models\LandingPageVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class CampaignTrackingService
{
    public const VISITOR_COOKIE = 'ch_lp_visitor';
    public const ATTRIBUTION_COOKIE = 'ch_lp_utm';
    public const CONSENT_COOKIE = 'ch_lp_consent';

    /**
     * Resolve or create an anonymous first-party visitor token.
     */
    public function getOrCreateVisitorToken(Request $request): string
    {
        $existing = $request->cookie(self::VISITOR_COOKIE);
        if (is_string($existing) && preg_match('/^[a-zA-Z0-9\-_]{16,64}$/', $existing)) {
            return $existing;
        }

        return Str::uuid()->toString();
    }

    /**
     * Check whether the visitor accepted marketing/analytics cookies.
     */
    public function hasCookieConsent(Request $request): bool
    {
        return $request->cookie(self::CONSENT_COOKIE) === 'accepted';
    }

    /**
     * Resolve UTM & Facebook Click ID attribution from URL, session, or first-party cookie.
     */
    public function resolveAttribution(Request $request): array
    {
        $stored = [];
        $cookieRaw = $request->cookie(self::ATTRIBUTION_COOKIE);
        if (is_string($cookieRaw) && $cookieRaw !== '') {
            $decoded = json_decode($cookieRaw, true);
            if (is_array($decoded)) {
                $stored = $decoded;
            }
        }
        $sessionStored = $request->session()->get('lp_utm_attribution', []);
        if (is_array($sessionStored)) {
            $stored = array_merge($stored, $sessionStored);
        }

        $utmSource   = $this->cleanParam($request->query('utm_source')) ?? ($stored['utm_source'] ?? null);
        $utmMedium   = $this->cleanParam($request->query('utm_medium')) ?? ($stored['utm_medium'] ?? null);
        $utmCampaign = $this->cleanParam($request->query('utm_campaign')) ?? ($stored['utm_campaign'] ?? null);
        $utmContent  = $this->cleanParam($request->query('utm_content')) ?? ($stored['utm_content'] ?? null);
        $utmTerm     = $this->cleanParam($request->query('utm_term')) ?? ($stored['utm_term'] ?? null);
        $fbclid      = $this->cleanParam($request->query('fbclid')) ?? ($stored['fbclid'] ?? null);

        // If any new UTM/fbclid parameter arrived in the query string, override stored set cleanly
        $hasNewQueryUtm = $request->hasAny(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid']);
        if ($hasNewQueryUtm) {
            $utmSource   = $this->cleanParam($request->query('utm_source'));
            $utmMedium   = $this->cleanParam($request->query('utm_medium'));
            $utmCampaign = $this->cleanParam($request->query('utm_campaign'));
            $utmContent  = $this->cleanParam($request->query('utm_content'));
            $utmTerm     = $this->cleanParam($request->query('utm_term'));
            $fbclid      = $this->cleanParam($request->query('fbclid'));
        }

        $fbp = $this->cleanParam($request->cookie('_fbp')) ?? ($stored['fbp'] ?? null);
        $fbc = $this->cleanParam($request->cookie('_fbc')) ?? ($stored['fbc'] ?? null);
        if (!$fbc && $fbclid) {
            $fbc = 'fb.1.' . (int) round(microtime(true) * 1000) . '.' . $fbclid;
        }

        $attribution = [
            'utm_source'   => $utmSource,
            'utm_medium'   => $utmMedium,
            'utm_campaign' => $utmCampaign,
            'utm_content'  => $utmContent,
            'utm_term'     => $utmTerm,
            'fbclid'       => $fbclid,
            'fbp'          => $fbp,
            'fbc'          => $fbc,
            'referrer'     => $this->cleanReferrer($request->headers->get('referer')) ?? ($stored['referrer'] ?? null),
            'landing_url'  => $request->fullUrl(),
        ];

        $request->session()->put('lp_utm_attribution', $attribution);

        return $attribution;
    }

    /**
     * Record a landing page visit and return tracking context + cookies to queue.
     */
    public function recordVisit(Request $request, FacebookLandingPage $page): array
    {
        $visitorToken = $this->getOrCreateVisitorToken($request);
        $attribution  = $this->resolveAttribution($request);
        $deviceInfo   = $this->parseDeviceInfo($request->userAgent());
        $country      = $this->resolveCountry($request);
        $consent      = $this->hasCookieConsent($request);

        $isUnique = !LandingPageVisit::where('landing_page_id', $page->id)
            ->where('visitor_token', $visitorToken)
            ->exists();

        $campaign = $this->upsertCampaign($page, $attribution, $isUnique);

        $visit = LandingPageVisit::create([
            'landing_page_id'  => $page->id,
            'campaign_id'      => $campaign?->id,
            'visitor_token'    => $visitorToken,
            'session_id'       => $request->hasSession() ? $request->session()->getId() : null,
            'utm_source'       => $attribution['utm_source'],
            'utm_medium'       => $attribution['utm_medium'],
            'utm_campaign'     => $attribution['utm_campaign'],
            'utm_content'      => $attribution['utm_content'],
            'utm_term'         => $attribution['utm_term'],
            'fbclid'           => $attribution['fbclid'],
            'fbp'              => $attribution['fbp'],
            'fbc'              => $attribution['fbc'],
            'landing_page_url' => $request->fullUrl(),
            'referrer'         => $attribution['referrer'],
            'ip_address'       => $request->ip(),
            'country'          => $country,
            'device_type'      => $deviceInfo['device_type'],
            'browser'          => $deviceInfo['browser'],
            'os'               => $deviceInfo['os'],
            'user_agent'       => Str::limit((string) $request->userAgent(), 500, ''),
            'is_unique'        => $isUnique,
            'cookie_consent'   => $consent,
            'visited_at'       => now(),
        ]);

        // Queue first-party cookies for attribution persistence (7 days) & visitor identity (365 days)
        Cookie::queue(cookie(self::VISITOR_COOKIE, $visitorToken, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax'));
        Cookie::queue(cookie(self::ATTRIBUTION_COOKIE, json_encode($attribution), 60 * 24 * 7, '/', null, $request->isSecure(), true, false, 'Lax'));

        return [
            'visit'         => $visit,
            'campaign'      => $campaign,
            'visitor_token' => $visitorToken,
            'attribution'   => $attribution,
            'device'        => $deviceInfo,
            'country'       => $country,
            'consent'       => $consent,
        ];
    }

    /**
     * Create or update aggregated UTM campaign record.
     */
    public function upsertCampaign(FacebookLandingPage $page, array $attribution, bool $isUniqueVisit): ?LandingPageCampaign
    {
        $hasUtm = !empty($attribution['utm_source'])
            || !empty($attribution['utm_medium'])
            || !empty($attribution['utm_campaign'])
            || !empty($attribution['utm_content'])
            || !empty($attribution['utm_term']);

        if (!$hasUtm) {
            return null;
        }

        $keyPayload = implode('|', [
            $page->id,
            strtolower((string) ($attribution['utm_source'] ?? '')),
            strtolower((string) ($attribution['utm_medium'] ?? '')),
            strtolower((string) ($attribution['utm_campaign'] ?? '')),
            strtolower((string) ($attribution['utm_content'] ?? '')),
            strtolower((string) ($attribution['utm_term'] ?? '')),
        ]);
        $campaignKey = hash('sha256', $keyPayload);

        $now = now();
        $campaign = LandingPageCampaign::firstOrCreate(
            ['campaign_key' => $campaignKey],
            [
                'landing_page_id' => $page->id,
                'utm_source'      => $attribution['utm_source'],
                'utm_medium'      => $attribution['utm_medium'],
                'utm_campaign'    => $attribution['utm_campaign'],
                'utm_content'     => $attribution['utm_content'],
                'utm_term'        => $attribution['utm_term'],
                'first_seen_at'   => $now,
                'last_seen_at'    => $now,
            ]
        );

        $campaign->increment('visits_count');
        if ($isUniqueVisit) {
            $campaign->increment('unique_visitors_count');
        }
        $campaign->forceFill(['last_seen_at' => $now])->save();

        return $campaign;
    }

    /**
     * Parse Device Type, Browser, and OS from User-Agent.
     */
    public function parseDeviceInfo(?string $ua): array
    {
        $ua = (string) $ua;
        $lower = strtolower($ua);

        $deviceType = 'Desktop';
        if (preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobile))/i', $ua)) {
            $deviceType = 'Tablet';
        } elseif (preg_match('/(mobile|iphone|ipod|android.*mobile|blackberry|windows phone|iemobile|opera mini)/i', $ua)) {
            $deviceType = 'Mobile';
        }

        $browser = 'Other';
        if (str_contains($lower, 'fban') || str_contains($lower, 'fbav') || str_contains($lower, 'fb_iab')) {
            $browser = 'Facebook In-App';
        } elseif (str_contains($lower, 'instagram')) {
            $browser = 'Instagram In-App';
        } elseif (str_contains($lower, 'edg/') || str_contains($lower, 'edge/')) {
            $browser = 'Edge';
        } elseif (str_contains($lower, 'opr/') || str_contains($lower, 'opera')) {
            $browser = 'Opera';
        } elseif (str_contains($lower, 'chrome/') || str_contains($lower, 'crios/')) {
            $browser = 'Chrome';
        } elseif (str_contains($lower, 'firefox/') || str_contains($lower, 'fxios/')) {
            $browser = 'Firefox';
        } elseif (str_contains($lower, 'safari/')) {
            $browser = 'Safari';
        }

        $os = 'Other';
        if (str_contains($lower, 'android')) {
            $os = 'Android';
        } elseif (str_contains($lower, 'iphone') || str_contains($lower, 'ipad') || str_contains($lower, 'ipod')) {
            $os = 'iOS';
        } elseif (str_contains($lower, 'windows')) {
            $os = 'Windows';
        } elseif (str_contains($lower, 'mac os') || str_contains($lower, 'macintosh')) {
            $os = 'macOS';
        } elseif (str_contains($lower, 'linux')) {
            $os = 'Linux';
        }

        return [
            'device_type' => $deviceType,
            'browser'     => $browser,
            'os'          => $os,
        ];
    }

    /**
     * Resolve visitor country code/name from trusted proxy/CDN headers without leaking external calls.
     */
    public function resolveCountry(Request $request): string
    {
        $headerCountry = $request->headers->get('CF-IPCountry')
            ?? $request->headers->get('X-Country-Code')
            ?? $request->headers->get('X-AppEngine-Country');

        if ($headerCountry && strtoupper($headerCountry) !== 'XX') {
            return strtoupper(Str::limit(trim($headerCountry), 10, ''));
        }

        $ip = $request->ip();
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return 'Local';
        }

        return 'Unknown';
    }

    protected function cleanParam(mixed $val): ?string
    {
        if (!is_string($val)) {
            return null;
        }
        $clean = trim(strip_tags($val));
        return $clean !== '' ? Str::limit($clean, 200, '') : null;
    }

    protected function cleanReferrer(?string $referer): ?string
    {
        if (!$referer) {
            return null;
        }
        return Str::limit(trim($referer), 500, '');
    }
}
