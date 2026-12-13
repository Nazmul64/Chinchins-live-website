<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\FacebookLandingPage;
use App\Models\LandingPageVisit;
use App\Services\CampaignTrackingService;
use App\Services\MetaPixelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LandingPageController extends Controller
{
    public function __construct(
        protected CampaignTrackingService $campaignService,
        protected MetaPixelService $metaPixelService
    ) {}

    /**
     * Render a dynamic public landing page by slug.
     */
    public function show(Request $request, string $slug)
    {
        $isAdminPreview = $request->boolean('preview') && auth()->check();

        $query = FacebookLandingPage::where('slug', $slug);
        if (!$isAdminPreview) {
            $query->where('status', 'active');
        }

        $landingPage = $query->first();
        if (!$landingPage) {
            return response()->view('frontend.landing-pages.not-found', ['slug' => $slug], 404);
        }

        // Record visit & UTM attribution
        $visitContext = $this->campaignService->recordVisit($request, $landingPage);

        // Load only active, operational, deduplicated pixels
        $activePixels = $this->metaPixelService->getActiveBrowserPixels($landingPage);
        $eventsConfig = $landingPage->getEffectiveEventsConfig();

        // Generate shared PageView event_id for Browser <-> CAPI deduplication
        $pageViewEventId = $this->metaPixelService->generateEventId('PageView');

        if ($eventsConfig['PageView']['is_enabled'] ?? true) {
            $this->metaPixelService->trackEvent($request, $landingPage, 'PageView', [
                'event_id'      => $pageViewEventId,
                'visit'         => $visitContext['visit'],
                'campaign_id'   => $visitContext['campaign']?->id,
                'visitor_token' => $visitContext['visitor_token'],
                'attribution'   => $visitContext['attribution'],
                'device'        => $visitContext['device'],
                'country'       => $visitContext['country'],
                'consent'       => $visitContext['consent'],
                'browser_fired' => $activePixels->isNotEmpty() && ($eventsConfig['PageView']['send_browser'] ?? true),
            ]);
        }

        $appSettings = AppSetting::getAllCached();

        return view('frontend.landing-pages.show', [
            'landingPage'     => $landingPage,
            'activePixels'    => $activePixels,
            'eventsConfig'    => $eventsConfig,
            'pageViewEventId' => $pageViewEventId,
            'attribution'     => $visitContext['attribution'],
            'cookieConsent'   => $request->cookie(CampaignTrackingService::CONSENT_COOKIE),
            'appSettings'     => $appSettings,
            'isAdminPreview'  => $isAdminPreview,
        ]);
    }

    /**
     * Track browser-triggered events (ViewContent, DownloadClick, Contact) with shared event_id + CAPI deduplication.
     */
    public function trackEvent(Request $request, string $slug): JsonResponse
    {
        $landingPage = FacebookLandingPage::where('slug', $slug)->where('status', 'active')->first();
        if (!$landingPage) {
            return response()->json(['success' => false, 'message' => 'Landing page not found'], 404);
        }

        // Support sendBeacon (text/plain JSON) as well as standard JSON/form POST
        $payload = $request->all();
        if (empty($payload) && $request->getContent()) {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
                $request->merge($payload);
            }
        }

        $validated = $request->validate([
            'event_name'       => ['required', Rule::in(['ViewContent', 'DownloadClick', 'Contact', 'Lead', 'CompleteRegistration'])],
            'event_id'         => ['nullable', 'string', 'max:100'],
            'event_source_url' => ['nullable', 'string', 'max:1000'],
            'custom_data'      => ['nullable', 'array'],
        ]);

        $result = $this->metaPixelService->trackEvent($request, $landingPage, $validated['event_name'], [
            'event_id'         => $validated['event_id'] ?? null,
            'event_source_url' => $validated['event_source_url'] ?? $request->headers->get('referer', $landingPage->public_url),
            'custom_data'      => $validated['custom_data'] ?? [],
            'browser_fired'    => true,
        ]);

        return response()->json([
            'success'  => $result['tracked'],
            'event_id' => $result['event_id'],
        ]);
    }

    /**
     * Handle genuine Lead or Website Pre-Registration completion before firing Lead / CompleteRegistration.
     */
    public function submitLead(Request $request, string $slug): JsonResponse
    {
        $landingPage = FacebookLandingPage::where('slug', $slug)->where('status', 'active')->first();
        if (!$landingPage) {
            return response()->json(['success' => false, 'message' => 'Landing page not found'], 404);
        }

        $validated = $request->validate([
            'action_type' => ['required', Rule::in(['lead', 'register'])],
            'name'        => ['required', 'string', 'min:2', 'max:100'],
            'contact'     => ['required', 'string', 'min:5', 'max:150'],
            'event_id'    => ['nullable', 'string', 'max:100'],
        ]);

        $eventName = $validated['action_type'] === 'register' ? 'CompleteRegistration' : 'Lead';
        $contactVal = trim($validated['contact']);
        $isEmail = filter_var($contactVal, FILTER_VALIDATE_EMAIL) !== false;

        $result = $this->metaPixelService->trackEvent($request, $landingPage, $eventName, [
            'event_id'      => $validated['event_id'] ?? null,
            'browser_fired' => true,
            'custom_data'   => [
                'action_type'  => $validated['action_type'],
                'lead_channel' => $isEmail ? 'email' : 'phone',
            ],
            'user_data'     => [
                'email'       => $isEmail ? $contactVal : null,
                'phone'       => !$isEmail ? $contactVal : null,
                'external_id' => $this->campaignService->getOrCreateVisitorToken($request),
            ],
        ]);

        $message = $validated['action_type'] === 'register'
            ? 'Pre-registration completed! Tap Download Now to install Chinchins Live and sign in.'
            : 'App download link & VIP bonus details are ready! Tap Download Now below.';

        return response()->json([
            'success'    => true,
            'event_name' => $eventName,
            'event_id'   => $result['event_id'],
            'message'    => $message,
        ]);
    }

    /**
     * Persist visitor cookie consent preference.
     */
    public function saveConsent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'consent' => ['required', Rule::in(['accepted', 'declined'])],
        ]);

        $consent = $validated['consent'];
        Cookie::queue(cookie(
            CampaignTrackingService::CONSENT_COOKIE,
            $consent,
            60 * 24 * 180,
            '/',
            null,
            $request->isSecure(),
            false,
            false,
            'Lax'
        ));

        $visitorToken = $request->cookie(CampaignTrackingService::VISITOR_COOKIE);
        if ($visitorToken && $consent === 'accepted') {
            LandingPageVisit::where('visitor_token', $visitorToken)
                ->latest('id')
                ->limit(1)
                ->update(['cookie_consent' => true]);
        }

        return response()->json([
            'success' => true,
            'consent' => $consent,
        ]);
    }
}
