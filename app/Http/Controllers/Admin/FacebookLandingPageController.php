<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\FacebookLandingPage;
use App\Models\FacebookPixel;
use App\Models\FacebookTrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FacebookLandingPageController extends Controller
{
    /**
     * List all Facebook Ads landing pages.
     */
    public function index(Request $request)
    {
        $query = FacebookLandingPage::with(['pixels'])
            ->withCount(['visits', 'visits as unique_visits_count' => fn ($q) => $q->where('is_unique', true)]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'LIKE', "%{$s}%")
                  ->orWhere('slug', 'LIKE', "%{$s}%")
                  ->orWhere('heading', 'LIKE', "%{$s}%");
            });
        }

        $landingPages = $query->latest()->paginate(12)->withQueryString();

        // Attach deduplicated DownloadClick counts per page
        $pageIds = $landingPages->pluck('id')->all();
        $clickCounts = [];
        if (!empty($pageIds)) {
            $clickCounts = DB::table('landing_page_event_logs')
                ->whereIn('landing_page_id', $pageIds)
                ->where('event_name', 'DownloadClick')
                ->select('landing_page_id', DB::raw('COUNT(DISTINCT event_id) as clicks'))
                ->groupBy('landing_page_id')
                ->pluck('clicks', 'landing_page_id')
                ->toArray();
        }

        $stats = [
            'total'    => FacebookLandingPage::count(),
            'active'   => FacebookLandingPage::where('status', 'active')->count(),
            'inactive' => FacebookLandingPage::where('status', 'inactive')->count(),
            'pixels'   => FacebookPixel::where('status', 'active')->count(),
        ];

        return view('admin.facebook-content.landing-pages.index', compact('landingPages', 'clickCounts', 'stats'));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        $landingPage = new FacebookLandingPage([
            'app_name'          => AppSetting::get('app_name', 'Chinchins.live'),
            'heading'           => 'Meet New People, Go Live & Make Friends!',
            'subheading'        => 'Join millions on Chinchins Live for HD live video streaming, 1-on-1 private video calls, party rooms, and real-time social fun.',
            'description'       => "Chinchins Live is your all-in-one live video streaming and social discovery app. Broadcast your moments in crystal-clear HD, connect face-to-face through 1-on-1 video calls, send animated luxury gifts, and join vibrant multi-guest voice & video party rooms anytime.",
            'download_link'     => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text'   => 'Download Now',
            'cta_final_message' => 'Ready to Go Live & Meet Amazing Friends? Download Chinchins Live Free on Google Play!',
            'contact_email'     => AppSetting::get('support_email', 'support@chinchins.live'),
            'features'          => FacebookLandingPage::defaultFeatures(),
            'how_it_works'      => FacebookLandingPage::defaultHowItWorks(),
            'theme_config'      => [
                'primary_color'   => '#ec4899',
                'secondary_color' => '#8b5cf6',
                'accent_color'    => '#f59e0b',
                'style'           => 'vibrant-dark',
            ],
            'enable_lead_form'  => true,
            'status'            => 'active',
        ]);

        $pixels = FacebookPixel::orderBy('pixel_name')->get();
        $selectedPixelIds = [];
        $eventsConfig = FacebookTrackingEvent::defaultDefinitions();

        return view('admin.facebook-content.landing-pages.form', compact(
            'landingPage',
            'pixels',
            'selectedPixelIds',
            'eventsConfig'
        ));
    }

    /**
     * Store a new landing page.
     */
    public function store(Request $request)
    {
        $data = $this->validateLandingPage($request);
        $payload = $this->buildPayload($request, $data);
        $payload['created_by'] = auth()->id();
        $payload['updated_by'] = auth()->id();

        $landingPage = FacebookLandingPage::create($payload);

        $this->syncPixels($landingPage, $request->input('pixel_ids', []));
        $this->syncEvents($landingPage, $request->input('events', []));

        ActivityLog::record(
            'facebook_content',
            'create',
            "Created Facebook Landing Page: {$landingPage->title} (/{$landingPage->slug})",
            ['landing_page_id' => $landingPage->id, 'slug' => $landingPage->slug]
        );

        return redirect()
            ->route('admin.facebook-content.landing-pages.index')
            ->with('success', "Landing Page '{$landingPage->title}' created! Live URL: {$landingPage->public_url}");
    }

    /**
     * Show edit form.
     */
    public function edit(FacebookLandingPage $landingPage)
    {
        $landingPage->load('pixels', 'trackingEvents');
        $pixels = FacebookPixel::orderBy('pixel_name')->get();
        $selectedPixelIds = $landingPage->pixels->pluck('id')->toArray();
        $eventsConfig = $landingPage->getEffectiveEventsConfig();

        return view('admin.facebook-content.landing-pages.form', compact(
            'landingPage',
            'pixels',
            'selectedPixelIds',
            'eventsConfig'
        ));
    }

    /**
     * Update an existing landing page.
     */
    public function update(Request $request, FacebookLandingPage $landingPage)
    {
        $data = $this->validateLandingPage($request, $landingPage->id);
        $payload = $this->buildPayload($request, $data, $landingPage);
        $payload['updated_by'] = auth()->id();

        $landingPage->update($payload);

        $this->syncPixels($landingPage, $request->input('pixel_ids', []));
        $this->syncEvents($landingPage, $request->input('events', []));

        ActivityLog::record(
            'facebook_content',
            'update',
            "Updated Facebook Landing Page: {$landingPage->title} (/{$landingPage->slug})",
            ['landing_page_id' => $landingPage->id, 'slug' => $landingPage->slug]
        );

        return redirect()
            ->route('admin.facebook-content.landing-pages.edit', $landingPage->id)
            ->with('success', "Landing Page '{$landingPage->title}' updated successfully!");
    }

    /**
     * Quick toggle Active/Inactive status.
     */
    public function toggleStatus(FacebookLandingPage $landingPage)
    {
        $newStatus = $landingPage->status === 'active' ? 'inactive' : 'active';
        $landingPage->update([
            'status'     => $newStatus,
            'updated_by' => auth()->id(),
        ]);

        ActivityLog::record(
            'facebook_content',
            'toggle_status',
            "Changed Landing Page '{$landingPage->title}' status to {$newStatus}",
            ['landing_page_id' => $landingPage->id, 'status' => $newStatus]
        );

        return back()->with('success', "Landing Page '{$landingPage->title}' is now " . strtoupper($newStatus) . ".");
    }

    /**
     * Duplicate an existing landing page for rapid A/B campaign testing.
     */
    public function duplicate(FacebookLandingPage $landingPage)
    {
        $copy = $landingPage->replicate(['slug']);
        $copy->title = $landingPage->title . ' (Copy)';
        $baseSlug = Str::slug($landingPage->slug . '-copy');
        $slug = $baseSlug;
        $counter = 2;
        while (FacebookLandingPage::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }
        $copy->slug = $slug;
        $copy->status = 'inactive';
        $copy->created_by = auth()->id();
        $copy->updated_by = auth()->id();
        $copy->save();

        $this->syncPixels($copy, $landingPage->pixels()->pluck('facebook_pixels.id')->toArray());

        foreach ($landingPage->trackingEvents as $evt) {
            FacebookTrackingEvent::create([
                'landing_page_id' => $copy->id,
                'event_name'      => $evt->event_name,
                'event_type'      => $evt->event_type,
                'trigger_action'  => $evt->trigger_action,
                'is_enabled'      => $evt->is_enabled,
                'send_browser'    => $evt->send_browser,
                'send_capi'       => $evt->send_capi,
                'custom_params'   => $evt->custom_params,
                'description'     => $evt->description,
            ]);
        }

        return redirect()
            ->route('admin.facebook-content.landing-pages.edit', $copy->id)
            ->with('success', "Cloned '{$landingPage->title}' as '{$copy->title}'. Activate it when ready.");
    }

    /**
     * Soft-delete a landing page.
     */
    public function destroy(FacebookLandingPage $landingPage)
    {
        $title = $landingPage->title;
        $landingPage->delete();

        ActivityLog::record(
            'facebook_content',
            'delete',
            "Deleted Facebook Landing Page: {$title}",
            ['landing_page_id' => $landingPage->id]
        );

        return redirect()
            ->route('admin.facebook-content.landing-pages.index')
            ->with('success', "Landing Page '{$title}' deleted.");
    }

    /**
     * Tracking Events management view (Content -> Facebook Content -> Tracking Events).
     */
    public function eventsIndex(Request $request)
    {
        $landingPages = FacebookLandingPage::orderBy('title')->get();
        $selectedPageId = $request->integer('landing_page_id') ?: ($landingPages->first()?->id);
        $selectedPage = $selectedPageId ? FacebookLandingPage::find($selectedPageId) : null;

        $eventsConfig = $selectedPage
            ? $selectedPage->getEffectiveEventsConfig()
            : FacebookTrackingEvent::defaultDefinitions();

        return view('admin.facebook-content.events.index', compact(
            'landingPages',
            'selectedPage',
            'eventsConfig'
        ));
    }

    /**
     * Save per-landing-page Tracking Events configuration.
     */
    public function eventsUpdate(Request $request, FacebookLandingPage $landingPage)
    {
        $eventsInput = $request->input('events', []);
        $this->syncEvents($landingPage, $eventsInput);

        ActivityLog::record(
            'facebook_content',
            'update_events',
            "Updated Tracking Events configuration for Landing Page '{$landingPage->title}'",
            ['landing_page_id' => $landingPage->id]
        );

        return redirect()
            ->route('admin.facebook-content.events.index', ['landing_page_id' => $landingPage->id])
            ->with('success', "Tracking Events updated for '{$landingPage->title}'.");
    }

    /**
     * Validate landing page form input including slug normalization & reserved slug check.
     */
    protected function validateLandingPage(Request $request, ?int $ignoreId = null): array
    {
        $rawSlug = trim((string) $request->input('slug'));
        $normalizedSlug = Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title'));
        $request->merge(['slug' => $normalizedSlug]);

        return $request->validate([
            'title'              => ['required', 'string', 'max:180'],
            'slug'               => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9][a-z0-9\-]*$/',
                Rule::notIn(FacebookLandingPage::RESERVED_SLUGS),
                Rule::unique('facebook_landing_pages', 'slug')->ignore($ignoreId),
            ],
            'app_name'           => ['required', 'string', 'max:120'],
            'heading'            => ['required', 'string', 'max:255'],
            'subheading'         => ['nullable', 'string', 'max:500'],
            'description'        => ['nullable', 'string'],
            'video_url'          => ['nullable', 'string', 'max:500'],
            'download_link'      => ['required', 'url', 'max:500'],
            'cta_button_text'    => ['required', 'string', 'max:100'],
            'cta_final_message'  => ['nullable', 'string', 'max:500'],
            'contact_email'      => ['nullable', 'email', 'max:150'],
            'contact_url'        => ['nullable', 'string', 'max:500'],
            'privacy_policy_url' => ['nullable', 'string', 'max:500'],
            'terms_url'          => ['nullable', 'string', 'max:500'],
            'meta_title'         => ['nullable', 'string', 'max:255'],
            'meta_description'   => ['nullable', 'string', 'max:500'],
            'status'             => ['required', Rule::in(['active', 'inactive'])],
            'enable_lead_form'   => ['nullable', 'boolean'],
            'logo_url'           => ['nullable', 'string', 'max:500'],
            'banner_image_url'   => ['nullable', 'string', 'max:500'],
            'logo_file'          => ['nullable', 'image', 'max:5120'],
            'banner_file'        => ['nullable', 'image', 'max:8192'],
            'video_file'         => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
            'screenshot_files.*' => ['nullable', 'image', 'max:5120'],
            'pixel_ids'          => ['nullable', 'array'],
            'pixel_ids.*'        => ['integer', 'exists:facebook_pixels,id'],
        ]);
    }

    /**
     * Build sanitized model payload & process uploaded assets.
     */
    protected function buildPayload(Request $request, array $data, ?FacebookLandingPage $existing = null): array
    {
        $uploadDir = public_path('uploads/landing-pages');
        if (!File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0775, true, true);
        }

        // Logo
        $logo = $existing?->logo;
        if ($request->hasFile('logo_file')) {
            $logo = $this->storePublicFile($request->file('logo_file'), $uploadDir, 'logo');
        } elseif ($request->filled('logo_url')) {
            $logo = trim((string) $request->input('logo_url'));
        }

        // Banner Image
        $banner = $existing?->banner_image;
        if ($request->hasFile('banner_file')) {
            $banner = $this->storePublicFile($request->file('banner_file'), $uploadDir, 'banner');
        } elseif ($request->filled('banner_image_url')) {
            $banner = trim((string) $request->input('banner_image_url'));
        }

        // Promo Video
        $videoUrl = $data['video_url'] ?? $existing?->video_url;
        if ($request->hasFile('video_file')) {
            $videoUrl = $this->storePublicFile($request->file('video_file'), $uploadDir, 'promo_video');
        }

        // Features array
        $features = [];
        $featureTitles = $request->input('feature_title', []);
        $featureIcons  = $request->input('feature_icon', []);
        $featureDescs  = $request->input('feature_description', []);
        foreach ($featureTitles as $idx => $title) {
            $t = trim((string) $title);
            if ($t === '') {
                continue;
            }
            $features[] = [
                'icon'        => trim((string) ($featureIcons[$idx] ?? 'fa-solid fa-star')) ?: 'fa-solid fa-star',
                'title'       => $t,
                'description' => trim((string) ($featureDescs[$idx] ?? '')),
            ];
        }
        if (empty($features) && !$existing) {
            $features = FacebookLandingPage::defaultFeatures();
        }

        // How It Works steps
        $howItWorks = [];
        $stepTitles = $request->input('step_title', []);
        $stepDescs  = $request->input('step_description', []);
        foreach ($stepTitles as $idx => $title) {
            $t = trim((string) $title);
            if ($t === '') {
                continue;
            }
            $howItWorks[] = [
                'step'        => str_pad((string) (count($howItWorks) + 1), 2, '0', STR_PAD_LEFT),
                'title'       => $t,
                'description' => trim((string) ($stepDescs[$idx] ?? '')),
            ];
        }
        if (empty($howItWorks) && !$existing) {
            $howItWorks = FacebookLandingPage::defaultHowItWorks();
        }

        // Screenshots (existing kept + URLs + newly uploaded)
        $screenshots = [];
        $keptPaths = $request->input('existing_screenshots', []);
        $keptCaptions = $request->input('existing_screenshot_captions', []);
        if (is_array($keptPaths)) {
            foreach ($keptPaths as $idx => $path) {
                $clean = trim((string) $path);
                if ($clean !== '') {
                    $screenshots[] = [
                        'path'    => $clean,
                        'caption' => trim((string) ($keptCaptions[$idx] ?? '')),
                    ];
                }
            }
        }
        if ($request->hasFile('screenshot_files')) {
            $newCaptions = $request->input('new_screenshot_captions', []);
            foreach ($request->file('screenshot_files') as $idx => $file) {
                if ($file && $file->isValid()) {
                    $screenshots[] = [
                        'path'    => $this->storePublicFile($file, $uploadDir, 'screen_' . $idx),
                        'caption' => trim((string) ($newCaptions[$idx] ?? 'Chinchins Live App')),
                    ];
                }
            }
        }

        $themeConfig = [
            'primary_color'   => $request->input('theme_primary_color', '#ec4899'),
            'secondary_color' => $request->input('theme_secondary_color', '#8b5cf6'),
            'accent_color'    => $request->input('theme_accent_color', '#f59e0b'),
            'style'           => $request->input('theme_style', 'vibrant-dark'),
        ];

        return [
            'title'              => $data['title'],
            'slug'               => $data['slug'],
            'app_name'           => $data['app_name'],
            'logo'               => $logo,
            'banner_image'       => $banner,
            'heading'            => $data['heading'],
            'subheading'         => $data['subheading'] ?? null,
            'description'        => $data['description'] ?? null,
            'features'           => $features,
            'screenshots'        => $screenshots,
            'how_it_works'       => $howItWorks,
            'video_url'          => $videoUrl,
            'download_link'      => $data['download_link'],
            'cta_button_text'    => $data['cta_button_text'],
            'cta_final_message'  => $data['cta_final_message'] ?? null,
            'contact_email'      => $data['contact_email'] ?? null,
            'contact_url'        => $data['contact_url'] ?? null,
            'privacy_policy_url' => $data['privacy_policy_url'] ?? null,
            'terms_url'          => $data['terms_url'] ?? null,
            'meta_title'         => ($data['meta_title'] ?? null) ?: $data['heading'],
            'meta_description'   => ($data['meta_description'] ?? null) ?: Str::limit((string) ($data['subheading'] ?? ''), 155),
            'theme_config'       => $themeConfig,
            'enable_lead_form'   => $request->boolean('enable_lead_form'),
            'status'             => $data['status'],
        ];
    }

    protected function storePublicFile($file, string $uploadDir, string $prefix): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix . '_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($uploadDir, $filename);
        return 'uploads/landing-pages/' . $filename;
    }

    protected function syncPixels(FacebookLandingPage $landingPage, array $pixelIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $pixelIds)));
        $syncData = [];
        foreach ($uniqueIds as $index => $pid) {
            if ($pid > 0) {
                $syncData[$pid] = [
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ];
            }
        }
        $landingPage->pixels()->sync($syncData);
    }

    protected function syncEvents(FacebookLandingPage $landingPage, array $eventsInput): void
    {
        $defaults = FacebookTrackingEvent::defaultDefinitions();
        foreach ($defaults as $eventName => $def) {
            $input = $eventsInput[$eventName] ?? null;
            if (!is_array($input)) {
                // Ensure default row exists if not submitted
                FacebookTrackingEvent::firstOrCreate(
                    ['landing_page_id' => $landingPage->id, 'event_name' => $eventName],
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
                continue;
            }

            FacebookTrackingEvent::updateOrCreate(
                ['landing_page_id' => $landingPage->id, 'event_name' => $eventName],
                [
                    'event_type'     => $def['event_type'],
                    'trigger_action' => $def['trigger_action'],
                    'is_enabled'     => !empty($input['is_enabled']),
                    'send_browser'   => !empty($input['send_browser']),
                    'send_capi'      => !empty($input['send_capi']),
                    'custom_params'  => $def['custom_params'],
                    'description'    => $def['description'],
                ]
            );
        }
    }
}
