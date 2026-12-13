@extends('layouts.admin')

@php $isEdit = $landingPage->exists; @endphp
@section('title', $isEdit ? 'Edit Landing Page: ' . $landingPage->title : 'Create Facebook Ads Landing Page')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.facebook-content.landing-pages.index') }}" class="text-muted text-decoration-none small">Landing Pages</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold small">{{ $isEdit ? 'Edit Page' : 'Create Page' }}</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-wand-magic-sparkles text-primary"></i>
                <span>{{ $isEdit ? 'Edit: ' . $landingPage->title : 'Create Facebook Ads Landing Page' }}</span>
            </h1>
            <p class="page-subtitle">Customize copy, branding, screenshots, Meta Pixels, tracking events, and SEO without touching code.</p>
        </div>
        <div class="d-flex gap-2">
            @if($isEdit)
                <a href="{{ $landingPage->status === 'active' ? $landingPage->public_url : $landingPage->public_url . '?preview=1' }}" target="_blank" class="btn btn-outline-info rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-eye me-1"></i> Preview Page
                </a>
            @endif
            <a href="{{ route('admin.facebook-content.landing-pages.index') }}" class="btn btn-light rounded-3 px-3 py-2 fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <form action="{{ $isEdit ? route('admin.facebook-content.landing-pages.update', $landingPage->id) : route('admin.facebook-content.landing-pages.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="row g-4">
            <!-- LEFT COLUMN: Main Content & Sections -->
            <div class="col-12 col-xl-8">
                <!-- 1. Identity & Hero Section -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-rocket text-primary me-2"></i> 1. Page Identity & Hero Section</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="lpTitleInput" class="form-control" value="{{ old('title', $landingPage->title) }}" placeholder="e.g. Chinchins Live Bangladesh Campaign" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Unique URL Slug <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text small text-muted">{{ url('/') }}/</span>
                                <input type="text" name="slug" id="lpSlugInput" class="form-control" value="{{ old('slug', $landingPage->slug) }}" placeholder="facebook-campaign" required>
                            </div>
                            <div class="form-text">Lowercase letters, numbers, hyphens only (e.g. <code>download</code> or <code>facebook-campaign</code>).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">App Name <span class="text-danger">*</span></label>
                            <input type="text" name="app_name" class="form-control" value="{{ old('app_name', $landingPage->app_name ?? 'Chinchins.live') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">CTA Button Text <span class="text-danger">*</span></label>
                            <input type="text" name="cta_button_text" class="form-control" value="{{ old('cta_button_text', $landingPage->cta_button_text ?? 'Download Now') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Main Heading <span class="text-danger">*</span></label>
                            <input type="text" name="heading" class="form-control" value="{{ old('heading', $landingPage->heading) }}" placeholder="Meet New People, Go Live & Make Friends!" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Subheading (Short Description)</label>
                            <textarea name="subheading" rows="2" class="form-control" placeholder="Short promotional tagline shown below the main heading...">{{ old('subheading', $landingPage->subheading) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">App Details / Description (Section 2 & ViewContent Trigger)</label>
                            <textarea name="description" rows="4" class="form-control" placeholder="Detailed overview of Chinchins Live features, community, and safety...">{{ old('description', $landingPage->description) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Google Play Store Download URL <span class="text-danger">*</span></label>
                            <input type="url" name="download_link" class="form-control" value="{{ old('download_link', $landingPage->download_link) }}" placeholder="https://play.google.com/store/apps/details?id=com.chinchins.live" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Final Download CTA Message (Section 5)</label>
                            <input type="text" name="cta_final_message" class="form-control" value="{{ old('cta_final_message', $landingPage->cta_final_message) }}" placeholder="Ready to Go Live? Download Chinchins Live free on Google Play!">
                        </div>
                    </div>
                </div>

                <!-- 2. Media: Logo, Banner, Video & Screenshots -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-images text-pink me-2" style="color:#ec4899;"></i> 2. Logo, Banner, Video & App Screenshots</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">App Logo (Upload or Path/URL)</label>
                            <input type="file" name="logo_file" class="form-control mb-2" accept="image/*">
                            <input type="text" name="logo_url" class="form-control form-control-sm" value="{{ old('logo_url', $landingPage->logo) }}" placeholder="uploads/landing-pages/defaults/chinchins-logo.svg">
                            @if($landingPage->logo)
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <img src="{{ asset($landingPage->logo) }}" alt="Logo preview" class="rounded-3 border" style="height:40px;">
                                    <span class="small text-muted">Current logo</span>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hero / Promotional Banner Image (Upload or Path/URL)</label>
                            <input type="file" name="banner_file" class="form-control mb-2" accept="image/*">
                            <input type="text" name="banner_image_url" class="form-control form-control-sm" value="{{ old('banner_image_url', $landingPage->banner_image) }}" placeholder="uploads/landing-pages/defaults/hero-preview.svg">
                            @if($landingPage->banner_image)
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <img src="{{ asset($landingPage->banner_image) }}" alt="Banner preview" class="rounded-3 border" style="height:40px;">
                                    <span class="small text-muted">Current hero preview</span>
                                </div>
                            @endif
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Promotional Video (YouTube/MP4 URL or Upload MP4)</label>
                            <div class="row g-2">
                                <div class="col-md-7">
                                    <input type="text" name="video_url" class="form-control" value="{{ old('video_url', $landingPage->video_url) }}" placeholder="https://www.youtube.com/embed/... or MP4 URL">
                                </div>
                                <div class="col-md-5">
                                    <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Screenshots Manager -->
                    <div class="border-top pt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0">App Screenshots (Section 3)</label>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addScreenshotUploadBtn">
                                <i class="fa-solid fa-plus me-1"></i> Add Screenshot Upload
                            </button>
                        </div>

                        @php $existingScreens = old('existing_screenshots') ? collect(old('existing_screenshots'))->map(fn($p, $i) => ['path' => $p, 'caption' => old('existing_screenshot_captions')[$i] ?? ''])->all() : ($landingPage->screenshots ?? []); @endphp
                        <div class="row g-2 mb-3" id="existingScreenshotsList">
                            @foreach($existingScreens as $idx => $scr)
                            <div class="col-12 col-md-6 screenshot-item">
                                <div class="border rounded-3 p-2 d-flex align-items-center gap-2 bg-light">
                                    <img src="{{ asset($scr['path'] ?? '') }}" class="rounded-2 border" style="width:48px;height:68px;object-fit:cover;" onerror="this.style.display='none'">
                                    <div class="flex-grow-1">
                                        <input type="text" name="existing_screenshots[]" class="form-control form-control-sm mb-1" value="{{ $scr['path'] ?? '' }}" placeholder="Path or URL">
                                        <input type="text" name="existing_screenshot_captions[]" class="form-control form-control-sm" value="{{ $scr['caption'] ?? '' }}" placeholder="Screenshot caption">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div id="newScreenshotsContainer" class="row g-2">
                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-2 bg-light-subtle">
                                    <input type="file" name="screenshot_files[]" class="form-control form-control-sm mb-1" accept="image/*">
                                    <input type="text" name="new_screenshot_captions[]" class="form-control form-control-sm" placeholder="Caption (e.g. Live Video Streaming)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. App Features Builder -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-sparkles text-warning me-2"></i> 3. App Features (Section 2)</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addFeatureBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Feature
                        </button>
                    </div>
                    <div id="featuresBuilder" class="d-flex flex-column gap-2">
                        @foreach(($landingPage->features ?? \App\Models\FacebookLandingPage::defaultFeatures()) as $feat)
                        <div class="feature-row border rounded-3 p-2 row g-2 align-items-center mx-0">
                            <div class="col-md-3">
                                <input type="text" name="feature_icon[]" class="form-control form-control-sm" value="{{ $feat['icon'] ?? 'fa-solid fa-star' }}" placeholder="fa-solid fa-video">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="feature_title[]" class="form-control form-control-sm fw-semibold" value="{{ $feat['title'] ?? '' }}" placeholder="Feature Title">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="feature_description[]" class="form-control form-control-sm" value="{{ $feat['description'] ?? '' }}" placeholder="Short description">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- 4. How It Works Steps Builder -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-ol text-success me-2"></i> 4. How It Works Steps (Section 4)</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addStepBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Step
                        </button>
                    </div>
                    <div id="stepsBuilder" class="d-flex flex-column gap-2">
                        @foreach(($landingPage->how_it_works ?? \App\Models\FacebookLandingPage::defaultHowItWorks()) as $step)
                        <div class="step-row border rounded-3 p-2 row g-2 align-items-center mx-0">
                            <div class="col-md-5">
                                <input type="text" name="step_title[]" class="form-control form-control-sm fw-semibold" value="{{ $step['title'] ?? '' }}" placeholder="Step Title">
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="step_description[]" class="form-control form-control-sm" value="{{ $step['description'] ?? '' }}" placeholder="Step Description">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Pixels, Events, Design & SEO -->
            <div class="col-12 col-xl-4">
                <!-- Publish & Status -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-toggle-on text-success me-2"></i> Publish & Status</h5>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Page Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $landingPage->status) === 'active' ? 'selected' : '' }}>Active (Publicly Accessible)</option>
                            <option value="inactive" {{ old('status', $landingPage->status) === 'inactive' ? 'selected' : '' }}>Inactive (Draft / Hidden)</option>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="enable_lead_form" value="1" id="enableLeadFormSwitch" {{ old('enable_lead_form', $landingPage->enable_lead_form) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="enableLeadFormSwitch">Show VIP Bonus / Quick Pre-Register Form</label>
                        <div class="form-text">Enables genuine <code>Lead</code> and <code>CompleteRegistration</code> tracking events.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-bold shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> {{ $isEdit ? 'Save Changes' : 'Create Landing Page' }}
                    </button>
                </div>

                <!-- Meta Pixel Selection (Multiple Pixels Supported) -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0"><i class="fa-brands fa-meta text-primary me-2"></i> Meta Pixels</h5>
                        <a href="{{ route('admin.facebook-content.pixels.index') }}" class="small text-decoration-none">+ Manage Pixels</a>
                    </div>
                    <p class="text-muted small mb-3">Attach one or multiple active Pixels. Inactive pixels never fire events.</p>

                    @forelse($pixels as $pixel)
                    <label class="d-flex align-items-start gap-2 border rounded-3 p-2 mb-2 cursor-pointer">
                        <input type="checkbox" name="pixel_ids[]" value="{{ $pixel->id }}" class="form-check-input mt-1"
                               {{ in_array($pixel->id, old('pixel_ids', $selectedPixelIds)) ? 'checked' : '' }}>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small d-flex justify-content-between">
                                <span>{{ $pixel->pixel_name }}</span>
                                <span class="badge {{ $pixel->isOperational() ? 'bg-success' : 'bg-secondary' }} rounded-pill" style="font-size:10px;">
                                    {{ $pixel->isOperational() ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div class="text-muted" style="font-size:11px;">
                                ID: <code>{{ $pixel->pixel_id }}</code>
                                @if($pixel->canSendCapi())
                                    <span class="badge bg-info-subtle text-info ms-1">CAPI Ready</span>
                                @endif
                            </div>
                        </div>
                    </label>
                    @empty
                    <div class="alert alert-warning small mb-0">
                        No Pixels configured yet. <a href="{{ route('admin.facebook-content.pixels.index') }}" class="fw-bold">Add a Meta Pixel</a> to track ads!
                    </div>
                    @endforelse
                </div>

                <!-- Event Tracking Controls -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-bolt text-warning me-2"></i> Page Tracking Events</h5>
                    <p class="text-muted small mb-3">Control which events fire on this landing page.</p>
                    @foreach($eventsConfig as $evtName => $evt)
                    <div class="border rounded-3 p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold small">{{ $evtName }}</span>
                                <span class="badge {{ ($evt['event_type'] ?? 'standard') === 'custom' ? 'bg-warning-subtle text-warning' : 'bg-primary-subtle text-primary' }}" style="font-size:10px;">
                                    {{ ucfirst($evt['event_type'] ?? 'standard') }}
                                </span>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input type="checkbox" class="form-check-input" name="events[{{ $evtName }}][is_enabled]" value="1" {{ ($evt['is_enabled'] ?? true) ? 'checked' : '' }}>
                            </div>
                        </div>
                        <div class="d-flex gap-3 mt-1 small text-muted">
                            <label class="form-check-label">
                                <input type="checkbox" name="events[{{ $evtName }}][send_browser]" value="1" class="form-check-input me-1" {{ ($evt['send_browser'] ?? true) ? 'checked' : '' }}> Browser
                            </label>
                            <label class="form-check-label">
                                <input type="checkbox" name="events[{{ $evtName }}][send_capi]" value="1" class="form-check-input me-1" {{ ($evt['send_capi'] ?? true) ? 'checked' : '' }}> Server CAPI
                            </label>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Theme & Design -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-palette text-info me-2"></i> Theme & Design</h5>
                    @php $theme = $landingPage->theme_config ?? []; @endphp
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Primary</label>
                            <input type="color" name="theme_primary_color" class="form-control form-control-color w-100" value="{{ old('theme_primary_color', $theme['primary_color'] ?? '#ec4899') }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Secondary</label>
                            <input type="color" name="theme_secondary_color" class="form-control form-control-color w-100" value="{{ old('theme_secondary_color', $theme['secondary_color'] ?? '#8b5cf6') }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Accent</label>
                            <input type="color" name="theme_accent_color" class="form-control form-control-color w-100" value="{{ old('theme_accent_color', $theme['accent_color'] ?? '#f59e0b') }}">
                        </div>
                    </div>
                </div>

                <!-- Footer Contact, Legal & SEO -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-magnifying-glass-chart text-secondary me-2"></i> SEO, Contact & Legal</h5>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">SEO Meta Title</label>
                        <input type="text" name="meta_title" class="form-control form-control-sm" value="{{ old('meta_title', $landingPage->meta_title) }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">SEO Meta Description</label>
                        <textarea name="meta_description" rows="2" class="form-control form-control-sm">{{ old('meta_description', $landingPage->meta_description) }}</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control form-control-sm" value="{{ old('contact_email', $landingPage->contact_email) }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Contact / WhatsApp Support URL</label>
                        <input type="text" name="contact_url" class="form-control form-control-sm" value="{{ old('contact_url', $landingPage->contact_url) }}" placeholder="https://wa.me/...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Custom Privacy Policy URL (optional)</label>
                        <input type="text" name="privacy_policy_url" class="form-control form-control-sm" value="{{ old('privacy_policy_url', $landingPage->privacy_policy_url) }}" placeholder="Leave blank to use built-in modal">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Custom Terms URL (optional)</label>
                        <input type="text" name="terms_url" class="form-control form-control-sm" value="{{ old('terms_url', $landingPage->terms_url) }}" placeholder="Leave blank to use built-in modal">
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const titleInput = document.getElementById('lpTitleInput');
    const slugInput = document.getElementById('lpSlugInput');
    let slugManuallyEdited = {{ $isEdit ? 'true' : 'false' }};

    slugInput?.addEventListener('input', () => { slugManuallyEdited = true; });
    titleInput?.addEventListener('input', () => {
        if (!slugManuallyEdited && slugInput) {
            slugInput.value = titleInput.value
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        }
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-row-btn');
        if (btn) {
            const row = btn.closest('.feature-row, .step-row, .screenshot-item');
            row?.remove();
        }
    });

    document.getElementById('addFeatureBtn')?.addEventListener('click', () => {
        const html = `
        <div class="feature-row border rounded-3 p-2 row g-2 align-items-center mx-0">
            <div class="col-md-3"><input type="text" name="feature_icon[]" class="form-control form-control-sm" value="fa-solid fa-star" placeholder="fa-solid fa-star"></div>
            <div class="col-md-4"><input type="text" name="feature_title[]" class="form-control form-control-sm fw-semibold" placeholder="Feature Title"></div>
            <div class="col-md-4"><input type="text" name="feature_description[]" class="form-control form-control-sm" placeholder="Short description"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="fa-solid fa-trash"></i></button></div>
        </div>`;
        document.getElementById('featuresBuilder')?.insertAdjacentHTML('beforeend', html);
    });

    document.getElementById('addStepBtn')?.addEventListener('click', () => {
        const html = `
        <div class="step-row border rounded-3 p-2 row g-2 align-items-center mx-0">
            <div class="col-md-5"><input type="text" name="step_title[]" class="form-control form-control-sm fw-semibold" placeholder="Step Title"></div>
            <div class="col-md-6"><input type="text" name="step_description[]" class="form-control form-control-sm" placeholder="Step Description"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="fa-solid fa-trash"></i></button></div>
        </div>`;
        document.getElementById('stepsBuilder')?.insertAdjacentHTML('beforeend', html);
    });

    document.getElementById('addScreenshotUploadBtn')?.addEventListener('click', () => {
        const html = `
        <div class="col-12 col-md-6 screenshot-item">
            <div class="border rounded-3 p-2 bg-light-subtle position-relative">
                <input type="file" name="screenshot_files[]" class="form-control form-control-sm mb-1" accept="image/*">
                <input type="text" name="new_screenshot_captions[]" class="form-control form-control-sm" placeholder="Screenshot caption">
            </div>
        </div>`;
        document.getElementById('newScreenshotsContainer')?.insertAdjacentHTML('beforeend', html);
    });
});
</script>
@endpush
