@extends('layouts.landing')

@php
    $theme = $landingPage->theme_config ?? [];
    $primary   = $theme['primary_color'] ?? '#ec4899';
    $secondary = $theme['secondary_color'] ?? '#8b5cf6';
    $accent    = $theme['accent_color'] ?? '#f59e0b';

    $logoSrc = $landingPage->logo
        ? asset($landingPage->logo)
        : asset('uploads/landing-pages/defaults/chinchins-logo.svg');

    $heroImgSrc = $landingPage->banner_image
        ? asset($landingPage->banner_image)
        : asset('uploads/landing-pages/defaults/hero-preview.svg');

    $features = !empty($landingPage->features)
        ? $landingPage->features
        : \App\Models\FacebookLandingPage::defaultFeatures();

    $howItWorks = !empty($landingPage->how_it_works)
        ? $landingPage->how_it_works
        : \App\Models\FacebookLandingPage::defaultHowItWorks();

    $screenshots = !empty($landingPage->screenshots)
        ? $landingPage->screenshots
        : [
            ['path' => 'uploads/landing-pages/defaults/screen-live-stream.svg', 'caption' => 'HD Live Video Streaming'],
            ['path' => 'uploads/landing-pages/defaults/screen-video-call.svg', 'caption' => '1-on-1 Private Video Call'],
            ['path' => 'uploads/landing-pages/defaults/screen-party-room.svg', 'caption' => 'Multi-Guest Party Rooms'],
            ['path' => 'uploads/landing-pages/defaults/screen-gifts-vip.svg', 'caption' => 'Animated Gifts & VIP'],
            ['path' => 'uploads/landing-pages/defaults/screen-discover.svg', 'caption' => 'Discover Online Friends'],
        ];

    $privacyText = $appSettings['privacy_policy'] ?? 'We respect your privacy and protect your data.';
    $termsText   = $appSettings['terms_of_service'] ?? 'By using Chinchins Live, you agree to our community guidelines and terms.';
    $contactHref = $landingPage->contact_url
        ?: ($landingPage->contact_email ? 'mailto:' . $landingPage->contact_email : 'mailto:' . ($appSettings['support_email'] ?? 'support@chinchins.live'));
@endphp

@push('styles')
<style>
    :root {
        --lp-primary: {{ $primary }};
        --lp-secondary: {{ $secondary }};
        --lp-accent: {{ $accent }};
        --lp-bg: #080714;
        --lp-surface: rgba(255, 255, 255, 0.05);
        --lp-border: rgba(255, 255, 255, 0.12);
    }
    html { scroll-behavior: smooth; }
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: var(--lp-bg);
        color: #f8fafc;
        overflow-x: hidden;
    }
    h1, h2, h3, h4, h5, .brand-font {
        font-family: 'Outfit', sans-serif;
    }

    /* Animated Live Streaming Aurora Backdrop */
    .hero-section {
        position: relative;
        background:
            radial-gradient(circle at 15% 20%, color-mix(in srgb, var(--lp-primary) 32%, transparent) 0%, transparent 45%),
            radial-gradient(circle at 85% 25%, color-mix(in srgb, var(--lp-secondary) 35%, transparent) 0%, transparent 45%),
            radial-gradient(circle at 50% 90%, color-mix(in srgb, var(--lp-accent) 18%, transparent) 0%, transparent 50%),
            linear-gradient(160deg, #090818 0%, #150d2b 55%, #090818 100%);
        overflow: hidden;
    }
    .live-pulse-dot {
        width: 9px;
        height: 9px;
        background: #ef4444;
        border-radius: 50%;
        display: inline-block;
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.8);
        animation: livePulse 1.8s infinite;
    }
    @keyframes livePulse {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.75); }
        70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
    .gradient-text {
        background: linear-gradient(90deg, #ffffff 0%, #f9a8d4 45%, #fde047 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .btn-download-glow {
        background: linear-gradient(135deg, var(--lp-primary) 0%, var(--lp-secondary) 60%, var(--lp-accent) 100%);
        border: none;
        color: #ffffff !important;
        box-shadow: 0 12px 32px -6px color-mix(in srgb, var(--lp-primary) 65%, transparent);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-download-glow:hover {
        transform: translateY(-2px) scale(1.015);
        box-shadow: 0 18px 40px -6px color-mix(in srgb, var(--lp-primary) 85%, transparent);
    }
    .glass-card {
        background: var(--lp-surface);
        border: 1px solid var(--lp-border);
        backdrop-filter: blur(16px);
        transition: transform 0.25s ease, border-color 0.25s ease;
    }
    .glass-card:hover {
        transform: translateY(-4px);
        border-color: color-mix(in srgb, var(--lp-primary) 55%, transparent);
    }
    .feature-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, color-mix(in srgb, var(--lp-primary) 26%, transparent), color-mix(in srgb, var(--lp-secondary) 26%, transparent));
        border: 1px solid rgba(255,255,255,0.14);
        color: #f9a8d4;
        font-size: 22px;
    }
    .hero-mockup-wrap {
        position: relative;
        max-width: 340px;
        margin: 0 auto;
        filter: drop-shadow(0 25px 50px rgba(236, 72, 153, 0.35));
        animation: floatSlow 5s ease-in-out infinite;
    }
    @keyframes floatSlow {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    .floating-chip {
        position: absolute;
        background: rgba(15, 23, 42, 0.86);
        border: 1px solid rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(12px);
        border-radius: 14px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 10px 25px rgba(0,0,0,0.4);
    }
    .screenshots-rail {
        display: flex;
        gap: 20px;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        padding-bottom: 14px;
        scrollbar-width: thin;
    }
    .screenshot-card {
        flex: 0 0 230px;
        scroll-snap-align: center;
    }
    @media (min-width: 1200px) {
        .screenshots-rail {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            overflow-x: visible;
        }
        .screenshot-card { flex: unset; }
    }
    .step-badge {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--lp-primary), var(--lp-secondary));
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        font-size: 16px;
        flex-shrink: 0;
    }
    .google-play-pill {
        background: #0f172a;
        border: 1px solid rgba(255,255,255,0.22);
        border-radius: 14px;
        padding: 10px 20px;
        display: inline-flex;
        align-items: center;
        gap: 12px;
        color: #ffffff;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .google-play-pill:hover {
        background: #1e293b;
        border-color: var(--lp-primary);
        color: #ffffff;
        transform: translateY(-2px);
    }
    .cookie-banner {
        position: fixed;
        bottom: 18px;
        left: 50%;
        transform: translateX(-50%);
        width: min(94%, 760px);
        z-index: 1055;
        background: rgba(15, 23, 42, 0.96);
        border: 1px solid rgba(255,255,255,0.16);
        backdrop-filter: blur(18px);
        border-radius: 18px;
        padding: 14px 20px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.55);
    }
</style>
@endpush

@section('content')
@if(!empty($isAdminPreview))
<div class="bg-warning text-dark text-center py-2 px-3 small fw-bold">
    <i class="fa-solid fa-eye me-1"></i> Admin Preview Mode — This page is currently <strong>{{ strtoupper($landingPage->status) }}</strong>.
    <a href="{{ route('admin.facebook-content.landing-pages.edit', $landingPage->id) }}" class="text-dark text-decoration-underline ms-2">Back to Editor</a>
</div>
@endif

<!-- Top Nav -->
<header class="hero-section">
    <nav class="navbar navbar-expand-lg navbar-dark py-3 border-bottom border-white border-opacity-10">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold brand-font fs-4" href="#top">
                <img src="{{ $logoSrc }}" alt="{{ $landingPage->app_name }}" style="width: 40px; height: 40px; border-radius: 12px; object-fit: cover;">
                <span>{{ $landingPage->app_name }}</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="#features" class="btn btn-sm btn-link text-white-50 text-decoration-none d-none d-md-inline-block">Features</a>
                <a href="#screenshots" class="btn btn-sm btn-link text-white-50 text-decoration-none d-none d-md-inline-block">Screenshots</a>
                <a href="#how-it-works" class="btn btn-sm btn-link text-white-50 text-decoration-none d-none d-md-inline-block">How It Works</a>
                <a href="{{ $landingPage->download_link }}"
                   target="_blank"
                   rel="noopener"
                   data-track-download="nav-cta"
                   class="btn btn-download-glow rounded-pill px-4 py-2 fw-bold btn-sm js-download-cta">
                    <i class="fa-brands fa-google-play me-1"></i> {{ $landingPage->cta_button_text }}
                </a>
            </div>
        </div>
    </nav>

    <!-- SECTION 1: HERO SECTION -->
    <section id="top" class="py-5 py-lg-6">
        <div class="container py-lg-4">
            <div class="row align-items-center g-5">
                <div class="col-12 col-lg-6 text-center text-lg-start">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill glass-card mb-4 small fw-semibold">
                        <span class="live-pulse-dot"></span>
                        <span>LIVE STREAMING &amp; 1-ON-1 VIDEO CALLS</span>
                        <span class="badge rounded-pill" style="background: rgba(245,158,11,0.2); color: #fde047;">4.8 ★ Play Store</span>
                    </div>

                    <h1 class="display-4 fw-bold mb-3 gradient-text lh-sm">
                        {{ $landingPage->heading }}
                    </h1>

                    @if($landingPage->subheading)
                        <p class="lead text-white-50 mb-4 fs-5">
                            {{ $landingPage->subheading }}
                        </p>
                    @endif

                    <!-- Primary Download CTA -->
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-3 mb-4">
                        <a href="{{ $landingPage->download_link }}"
                           target="_blank"
                           rel="noopener"
                           data-track-download="hero-primary"
                           class="btn btn-download-glow btn-lg rounded-pill px-5 py-3 fw-bold fs-5 js-download-cta">
                            <i class="fa-brands fa-google-play me-2"></i> {{ $landingPage->cta_button_text }}
                        </a>

                        <a href="{{ $landingPage->download_link }}"
                           target="_blank"
                           rel="noopener"
                           data-track-download="hero-google-play-badge"
                           class="google-play-pill js-download-cta">
                            <i class="fa-brands fa-google-play fs-3 text-info"></i>
                            <div class="text-start lh-1">
                                <div style="font-size:10px;opacity:0.75;">GET IT ON</div>
                                <div class="fw-bold fs-6">Google Play</div>
                            </div>
                        </a>
                    </div>

                    <!-- Trust & Social Proof Counters -->
                    <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-4 pt-2 small text-white-50">
                        <div><strong class="text-white fs-5 d-block brand-font">100K+</strong>Active Streamers</div>
                        <div><strong class="text-white fs-5 d-block brand-font">HD 60fps</strong>Video &amp; Audio</div>
                        <div><strong class="text-white fs-5 d-block brand-font">24/7</strong>Live Party Rooms</div>
                        <div><strong class="text-white fs-5 d-block brand-font">100% Free</strong>Download &amp; Join</div>
                    </div>
                </div>

                <!-- Right: App Preview Mockup + Floating Live Badges -->
                <div class="col-12 col-lg-6">
                    <div class="hero-mockup-wrap">
                        <img src="{{ $heroImgSrc }}" alt="{{ $landingPage->app_name }} Preview" class="img-fluid rounded-5">

                        <div class="floating-chip d-none d-sm-flex align-items-center gap-2" style="top: 14%; left: -24px;">
                            <span class="live-pulse-dot"></span>
                            <span>2,840 Live Now</span>
                        </div>
                        <div class="floating-chip d-none d-sm-flex align-items-center gap-2" style="bottom: 18%; right: -22px;">
                            <span class="text-warning">🎁</span>
                            <span>Luxury Gifts &amp; VIP</span>
                        </div>
                    </div>

                    @if($landingPage->video_url)
                        <div class="text-center mt-4">
                            <button type="button" class="btn btn-outline-light rounded-pill px-4 py-2 small" data-bs-toggle="modal" data-bs-target="#promoVideoModal">
                                <i class="fa-solid fa-play me-2 text-warning"></i> Watch Promo Video
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</header>

<!-- SECTION 2: APP FEATURES & DETAILS (Triggers ViewContent when scrolled into view) -->
<section id="features" class="py-5 py-lg-6 border-top border-white border-opacity-10">
    <div class="container py-4">
        <div class="text-center mx-auto mb-5" style="max-width: 720px;">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(236,72,153,0.16); color: #f9a8d4;">
                <i class="fa-solid fa-sparkles me-1"></i> WHY CHINCHINS LIVE
            </span>
            <h2 class="display-6 fw-bold mb-3">Everything You Need to Go Live &amp; Connect</h2>
            @if($landingPage->description)
                <p class="text-white-50 mb-0">{{ $landingPage->description }}</p>
            @endif
        </div>

        <div class="row g-4">
            @foreach($features as $feat)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="glass-card rounded-4 p-4 h-100">
                    <div class="feature-icon-box mb-3">
                        <i class="{{ $feat['icon'] ?? 'fa-solid fa-star' }}"></i>
                    </div>
                    <h5 class="fw-bold mb-2">{{ $feat['title'] ?? '' }}</h5>
                    <p class="text-white-50 small mb-0">{{ $feat['description'] ?? '' }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- SECTION 3: APP SCREENSHOTS -->
<section id="screenshots" class="py-5 py-lg-6" style="background: rgba(255,255,255,0.02);">
    <div class="container py-4">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(139,92,246,0.2); color: #c4b5fd;">
                <i class="fa-solid fa-mobile-screen-button me-1"></i> INSIDE THE APP
            </span>
            <h2 class="display-6 fw-bold mb-2">Experience Chinchins Live</h2>
            <p class="text-white-50 mb-0">Swipe through live video rooms, 1-on-1 calls, multi-guest party stages, and VIP gifts.</p>
        </div>

        <div class="screenshots-rail">
            @foreach($screenshots as $scr)
            <div class="screenshot-card">
                <div class="glass-card rounded-4 p-2 text-center h-100">
                    <img src="{{ asset($scr['path'] ?? '') }}" alt="{{ $scr['caption'] ?? 'App Screenshot' }}" class="img-fluid rounded-4 mb-2" style="width:100%;aspect-ratio:9/17;object-fit:cover;">
                    @if(!empty($scr['caption']))
                        <div class="small fw-semibold py-1 text-white-75">{{ $scr['caption'] }}</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- SECTION 4: HOW IT WORKS -->
<section id="how-it-works" class="py-5 py-lg-6 border-top border-white border-opacity-10">
    <div class="container py-4">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(16,185,129,0.18); color: #6ee7b7;">
                <i class="fa-solid fa-bolt me-1"></i> QUICK START GUIDE
            </span>
            <h2 class="display-6 fw-bold mb-2">How It Works in 5 Easy Steps</h2>
            <p class="text-white-50 mb-0">Start streaming and meeting new friends in less than 60 seconds.</p>
        </div>

        <div class="row g-3 justify-content-center">
            @foreach($howItWorks as $idx => $step)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="glass-card rounded-4 p-4 h-100 d-flex align-items-start gap-3">
                    <div class="step-badge">{{ $step['step'] ?? str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</div>
                    <div>
                        <h6 class="fw-bold mb-1 fs-5">{{ $step['title'] ?? '' }}</h6>
                        <p class="text-white-50 small mb-0">{{ $step['description'] ?? '' }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- SECTION 5: DOWNLOAD CTA (+ Optional Genuine Lead / Pre-Registration) -->
<section id="download" class="py-5 py-lg-6">
    <div class="container py-3">
        <div class="glass-card rounded-5 p-4 p-lg-5 text-center position-relative overflow-hidden"
             style="background: linear-gradient(135deg, color-mix(in srgb, var(--lp-primary) 22%, #0f172a) 0%, color-mix(in srgb, var(--lp-secondary) 24%, #0f172a) 100%);">
            <img src="{{ $logoSrc }}" alt="{{ $landingPage->app_name }}" class="mb-3" style="width:72px;height:72px;border-radius:20px;">
            <h2 class="display-6 fw-bold mb-3">
                {{ $landingPage->cta_final_message ?: 'Download Chinchins Live & Go Live Today!' }}
            </h2>
            <p class="text-white-50 mx-auto mb-4" style="max-width: 620px;">
                Free to download on Android. Meet real people, host live rooms, and connect face-to-face anytime.
            </p>

            <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 mb-4">
                <a href="{{ $landingPage->download_link }}"
                   target="_blank"
                   rel="noopener"
                   data-track-download="footer-cta-primary"
                   class="btn btn-download-glow btn-lg rounded-pill px-5 py-3 fw-bold fs-5 js-download-cta">
                    <i class="fa-solid fa-download me-2"></i> {{ $landingPage->cta_button_text }}
                </a>

                <a href="{{ $landingPage->download_link }}"
                   target="_blank"
                   rel="noopener"
                   data-track-download="footer-google-play-badge"
                   class="google-play-pill js-download-cta">
                    <i class="fa-brands fa-google-play fs-3 text-info"></i>
                    <div class="text-start lh-1">
                        <div style="font-size:10px;opacity:0.75;">ANDROID APP ON</div>
                        <div class="fw-bold fs-6">Google Play</div>
                    </div>
                </a>
            </div>

            @if($landingPage->enable_lead_form)
            <div class="mx-auto mt-4 pt-4 border-top border-white border-opacity-10" style="max-width: 560px;">
                <p class="small text-white-50 mb-3">
                    <i class="fa-solid fa-gift text-warning me-1"></i>
                    Want an instant SMS/Email app link or VIP welcome bonus pre-registration?
                </p>
                <form id="lpLeadForm" class="row g-2 justify-content-center">
                    <div class="col-12 col-sm-5">
                        <input type="text" name="name" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Your Name" required>
                    </div>
                    <div class="col-12 col-sm-5">
                        <input type="text" name="contact" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Phone or Email" required>
                    </div>
                    <div class="col-12 col-sm-2">
                        <select name="action_type" class="form-select form-select-sm bg-dark text-white border-secondary">
                            <option value="lead">Get Link</option>
                            <option value="register">Pre-Register</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-4 fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Claim Welcome Bonus / App Link
                        </button>
                    </div>
                </form>
                <div id="lpLeadStatus" class="small mt-2 d-none"></div>
            </div>
            @endif
        </div>
    </div>
</section>

<!-- SECTION 6: FOOTER -->
<footer class="border-top border-white border-opacity-10 py-4 text-white-50 small">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ $logoSrc }}" alt="{{ $landingPage->app_name }}" style="width:24px;height:24px;border-radius:6px;">
            <span>&copy; {{ date('Y') }} {{ $appSettings['company_name'] ?? $landingPage->app_name }}. All rights reserved.</span>
        </div>
        <div class="d-flex flex-wrap gap-3 align-items-center">
            @if($landingPage->privacy_policy_url)
                <a href="{{ $landingPage->privacy_policy_url }}" target="_blank" class="text-white-50 text-decoration-none">Privacy Policy</a>
            @else
                <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal" class="text-white-50 text-decoration-none">Privacy Policy</a>
            @endif

            @if($landingPage->terms_url)
                <a href="{{ $landingPage->terms_url }}" target="_blank" class="text-white-50 text-decoration-none">Terms &amp; Conditions</a>
            @else
                <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal" class="text-white-50 text-decoration-none">Terms &amp; Conditions</a>
            @endif

            <a href="{{ route('child-safety-standards') }}" class="text-white-50 text-decoration-none">Child Safety Standards</a>

            <a href="{{ $contactHref }}" target="_blank" rel="noopener" class="text-white text-decoration-none fw-semibold js-contact-cta">
                <i class="fa-solid fa-headset me-1 text-info"></i> Contact Us
            </a>
        </div>
    </div>
</footer>

<!-- Promo Video Modal -->
@if($landingPage->video_url)
<div class="modal fade" id="promoVideoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-secondary rounded-4">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold">{{ $landingPage->app_name }} — Promo Video</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                @if(str_ends_with(strtolower($landingPage->video_url), '.mp4') || str_ends_with(strtolower($landingPage->video_url), '.webm'))
                    <video controls class="w-100 rounded-bottom-4">
                        <source src="{{ str_starts_with($landingPage->video_url, 'http') ? $landingPage->video_url : asset($landingPage->video_url) }}">
                    </video>
                @else
                    <div class="ratio ratio-16x9">
                        <iframe src="{{ $landingPage->video_url }}" allowfullscreen></iframe>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

<!-- Privacy Modal -->
<div class="modal fade" id="privacyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white border-secondary rounded-4">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold">Privacy Policy</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small text-white-50" style="white-space: pre-line;">{{ $privacyText }}</div>
        </div>
    </div>
</div>

<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white border-secondary rounded-4">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold">Terms &amp; Conditions</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small text-white-50" style="white-space: pre-line;">{{ $termsText }}</div>
        </div>
    </div>
</div>

<!-- Cookie Consent Banner (SRS Section 13) -->
@if(empty($cookieConsent))
<div class="cookie-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3" id="cookieConsentBanner">
    <div class="small text-white-75">
        <i class="fa-solid fa-cookie-bite text-warning me-1"></i>
        We use cookies to measure ad performance and enhance your experience on {{ $landingPage->app_name }}.
        <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal" class="text-info text-decoration-underline">Privacy Policy</a>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
        <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-consent="declined">Decline</button>
        <button type="button" class="btn btn-sm btn-download-glow rounded-pill px-3 fw-semibold" data-consent="accepted">Accept</button>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var tracker = window.ChinchinsTracker;
    var csrfToken = @json(csrf_token());

    // 1. ViewContent when Features / App Details section enters viewport (once per page view)
    var featuresEl = document.getElementById('features');
    var viewContentFired = false;
    if (featuresEl && tracker && 'IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting && !viewContentFired) {
                    viewContentFired = true;
                    tracker.track('ViewContent', {
                        content_name: @json($landingPage->title),
                        content_category: 'App Features'
                    });
                    obs.disconnect();
                }
            });
        }, { threshold: 0.25 });
        obs.observe(featuresEl);
    }

    // 2. DownloadClick Custom Event on Play Store / Download CTA buttons
    document.querySelectorAll('.js-download-cta').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (tracker) {
                tracker.track('DownloadClick', {
                    button_location: btn.dataset.trackDownload || 'cta',
                    destination_url: btn.getAttribute('href')
                }, { useBeacon: true });
            }
        });
    });

    // 3. Contact Event on Contact Us click
    document.querySelectorAll('.js-contact-cta').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (tracker) {
                tracker.track('Contact', { content_name: 'Footer Contact Us' }, { useBeacon: true });
            }
        });
    });

    // 4. Verified Lead / CompleteRegistration Form Submission
    var leadForm = document.getElementById('lpLeadForm');
    if (leadForm) {
        leadForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var statusEl = document.getElementById('lpLeadStatus');
            var formData = new FormData(leadForm);
            var actionType = formData.get('action_type') || 'lead';
            var eventName = actionType === 'register' ? 'CompleteRegistration' : 'Lead';
            var eventId = tracker ? tracker.generateEventId(eventName) : null;

            fetch(@json(route('landing-page.submit-lead', ['slug' => $landingPage->slug])), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    action_type: actionType,
                    name: formData.get('name'),
                    contact: formData.get('contact'),
                    event_id: eventId
                })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.success) {
                    if (tracker) {
                        tracker.fireBrowserPixel(eventName, { content_name: actionType }, data.event_id || eventId);
                    }
                    statusEl.className = 'small mt-2 text-success fw-semibold';
                    statusEl.textContent = data.message;
                    leadForm.reset();
                } else {
                    statusEl.className = 'small mt-2 text-danger';
                    statusEl.textContent = data.message || 'Please check your input and try again.';
                }
            })
            .catch(function() {
                statusEl.className = 'small mt-2 text-danger';
                statusEl.textContent = 'Could not submit right now. Please try again.';
            });
        });
    }

    // 5. Cookie Consent Handler
    var consentBanner = document.getElementById('cookieConsentBanner');
    if (consentBanner) {
        consentBanner.querySelectorAll('[data-consent]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var val = btn.dataset.consent;
                fetch(@json(route('landing-page.consent')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ consent: val })
                }).finally(function() {
                    consentBanner.remove();
                });
            });
        });
    }
});
</script>
@endpush
