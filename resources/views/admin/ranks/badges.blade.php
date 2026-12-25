@extends('layouts.admin')

@section('title', 'Daily, Weekly & Monthly Rank Badges')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Banner -->
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none" style="font-size: 13px;">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold" style="font-size: 13px;">Rank Badges</span>
            </div>
            <h1 class="page-title mb-1">
                <i class="fa-solid fa-award text-warning"></i>
                <span>Daily, Weekly & Monthly Rank Badges</span>
            </h1>
            <p class="page-subtitle mb-0">Configure top rank badges & avatar frames for Daily, Weekly, and Monthly leaderboards (Rich & Charm). Synced instantly with Flutter client Hive local storage.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ url('/api/app/rank-badges-config') }}" target="_blank" class="btn btn-outline-secondary" style="border-radius: 8px; font-weight: 600; font-size: 13px;">
                <i class="fa-solid fa-code me-1"></i> Preview API JSON
            </a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadBadgeModal" style="border-radius: 8px; font-weight: 600; font-size: 13px; background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                <i class="fa-solid fa-plus-circle me-1"></i> Upload New Rank Badge
            </button>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert" style="border-radius: 10px;">
            <i class="fa-solid fa-circle-check fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px;">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Please fix the following errors:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Quick Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card" style="border-left: 4px solid #f59e0b; background: #ffffff; border-radius: 12px; padding: 18px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Total Badges</span>
                        <h3 class="fw-bolder mt-1 mb-0">{{ $dailyBadges->count() + $weeklyBadges->count() + $monthlyBadges->count() }}</h3>
                    </div>
                    <div class="stat-icon-box d-flex align-items-center justify-content-center rounded-3" style="width: 44px; height: 44px; background: rgba(245, 158, 11, 0.15); color: #f59e0b; font-size: 20px;">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card" style="border-left: 4px solid #3b82f6; background: #ffffff; border-radius: 12px; padding: 18px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Daily Badges</span>
                        <h3 class="fw-bolder mt-1 mb-0">{{ $dailyBadges->count() }}</h3>
                    </div>
                    <div class="stat-icon-box d-flex align-items-center justify-content-center rounded-3" style="width: 44px; height: 44px; background: rgba(59, 130, 246, 0.15); color: #3b82f6; font-size: 20px;">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card" style="border-left: 4px solid #8b5cf6; background: #ffffff; border-radius: 12px; padding: 18px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Weekly Badges</span>
                        <h3 class="fw-bolder mt-1 mb-0">{{ $weeklyBadges->count() }}</h3>
                    </div>
                    <div class="stat-icon-box d-flex align-items-center justify-content-center rounded-3" style="width: 44px; height: 44px; background: rgba(139, 92, 246, 0.15); color: #8b5cf6; font-size: 20px;">
                        <i class="fa-solid fa-calendar-week"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card" style="border-left: 4px solid #ec4899; background: #ffffff; border-radius: 12px; padding: 18px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Monthly Badges</span>
                        <h3 class="fw-bolder mt-1 mb-0">{{ $monthlyBadges->count() }}</h3>
                    </div>
                    <div class="stat-icon-box d-flex align-items-center justify-content-center rounded-3" style="width: 44px; height: 44px; background: rgba(236, 72, 153, 0.15); color: #ec4899; font-size: 20px;">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rank Screen Background Image & Stage Theme Card -->
    <div class="card border-0 mb-4" style="border-radius: 12px; background: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #e2e8f0;">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge" style="background: linear-gradient(135deg, #e11d48, #be123c); font-size: 11px; padding: 5px 10px;">APP LEADERBOARD THEME</span>
                        <span class="text-success fw-bold" style="font-size: 12px;"><i class="fa-solid fa-circle-check me-1"></i> {{ $rankBgEnabled ? 'Active' : 'Disabled' }}</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Leaderboard Screen Background & Stage Theme</h5>
                    <p class="text-muted mb-3" style="font-size: 13px; line-height: 1.5;">
                        Configure the high-resolution luxury stage background image and neon glow lighting theme displayed behind the Daily, Weekly & Monthly leaderboard ranks on Flutter app.
                    </p>
                    
                    <form action="{{ route('admin.rank-badges.background') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        @csrf
                        <div>
                            <label class="form-label fw-semibold text-dark" style="font-size: 13px;">Upload New Background Image</label>
                            <input type="file" name="background_image" class="form-control" accept="image/*" style="border-radius: 8px; font-size: 13px;">
                            <small class="text-muted" style="font-size: 11px;">Recommended: 1080x1920 (Portrait) or 1920x1080 Stage Neon Wallpaper. Saved to <code>public/uploads/rank_badges/</code></small>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="rankBgEnabledSwitch" {{ $rankBgEnabled ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="rankBgEnabledSwitch" style="font-size: 13px;">Enable Custom Background in App</label>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <button type="submit" class="btn btn-primary" style="border-radius: 8px; font-weight: 600; font-size: 13px; background: linear-gradient(135deg, #e11d48, #be123c); border: none;">
                                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Save Background & Theme
                            </button>
                            @if(!empty($rankBgImage))
                            <button type="submit" formaction="{{ route('admin.rank-badges.remove-background') }}" class="btn btn-outline-danger" style="border-radius: 8px; font-size: 13px;" onclick="return confirm('Reset background to default?')">
                                <i class="fa-solid fa-trash me-1"></i> Reset
                            </button>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="col-12 col-lg-7">
                    <div class="p-3 rounded-3" style="background: #0f172a; border: 1px solid #1e293b;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-white-50 fw-semibold" style="font-size: 12px;"><i class="fa-solid fa-eye me-1 text-warning"></i> Current App Stage Background Preview</span>
                            <span class="badge bg-dark border border-secondary text-white" style="font-size: 11px;">Path: {{ $rankBgImage ?: 'Default Dark' }}</span>
                        </div>
                        <div class="position-relative rounded-3 overflow-hidden" style="max-height: 200px; height: 180px; background: #000000; border: 1px solid rgba(255,255,255,0.1);">
                            @if(!empty($rankBgUrl))
                                <img src="{{ $rankBgUrl }}?v={{ time() }}" alt="Rank Screen Background" class="w-100 h-100" style="object-fit: cover; object-position: center;">
                                <div class="position-absolute bottom-0 start-0 w-100 p-2 d-flex justify-content-between align-items-center" style="background: linear-gradient(transparent, rgba(0,0,0,0.85));">
                                    <span class="text-white fw-bold" style="font-size: 12px;"><i class="fa-solid fa-trophy text-warning me-1"></i> Top 1-3 Stage Glow Active</span>
                                    <a href="{{ $rankBgUrl }}" target="_blank" class="btn btn-xs btn-outline-light py-1 px-2" style="font-size: 11px; border-radius: 6px;">View Full Image</a>
                                </div>
                            @else
                                <div class="d-flex align-items-center justify-content-center h-100 text-muted" style="font-size: 13px;">
                                    <i class="fa-solid fa-image me-2"></i> No custom background set (App default gradient will be used)
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- API Info Card for Mobile App Sync -->
    <div class="card border-0 mb-4" style="border-radius: 12px; background: linear-gradient(135deg, #1e293b, #0f172a); color: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.2); color: #f59e0b; font-size: 22px;">
                        <i class="fa-solid fa-bolt-lightning"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">Flutter Mobile App Fast Offline & Instant Hive Sync</h5>
                        <p class="mb-0 text-white-50" style="font-size: 13px;">
                            Config Endpoint: <code class="text-warning px-2 py-1 rounded" style="background: rgba(0,0,0,0.3); font-size: 13px;">GET /api/app/rank-badges-config</code> | Real Leaderboard: <code class="text-info px-2 py-1 rounded" style="background: rgba(0,0,0,0.3); font-size: 13px;">GET /api/ranks/leaderboard</code>
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-warning text-nowrap" onclick="copyApiUrl()">
                        <i class="fa-solid fa-copy me-1"></i> Copy Config URL
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Period Badges Tabs -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom p-0">
            <ul class="nav nav-tabs nav-fill border-0" id="badgeTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-3 fw-bold" id="daily-tab" data-bs-toggle="tab" data-bs-target="#daily" type="button" role="tab" style="font-size: 14px;">
                        <i class="fa-solid fa-sun text-warning me-2"></i> Daily Badges ({{ $dailyBadges->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-3 fw-bold" id="weekly-tab" data-bs-toggle="tab" data-bs-target="#weekly" type="button" role="tab" style="font-size: 14px;">
                        <i class="fa-solid fa-calendar-week text-primary me-2"></i> Weekly Badges ({{ $weeklyBadges->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-3 fw-bold" id="monthly-tab" data-bs-toggle="tab" data-bs-target="#monthly" type="button" role="tab" style="font-size: 14px;">
                        <i class="fa-solid fa-crown text-danger me-2"></i> Monthly Badges ({{ $monthlyBadges->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="badgeTabsContent">
                <!-- Daily Tab -->
                <div class="tab-pane fade show active" id="daily" role="tabpanel">
                    @include('admin.ranks.partials.badge_table', ['badges' => $dailyBadges, 'period' => 'Daily'])
                </div>

                <!-- Weekly Tab -->
                <div class="tab-pane fade" id="weekly" role="tabpanel">
                    @include('admin.ranks.partials.badge_table', ['badges' => $weeklyBadges, 'period' => 'Weekly'])
                </div>

                <!-- Monthly Tab -->
                <div class="tab-pane fade" id="monthly" role="tabpanel">
                    @include('admin.ranks.partials.badge_table', ['badges' => $monthlyBadges, 'period' => 'Monthly'])
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Badge Modal -->
<div class="modal fade" id="uploadBadgeModal" tabindex="-1" aria-labelledby="uploadBadgeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e293b, #0f172a); border-bottom: none;">
                <h5 class="modal-title fw-bold" id="uploadBadgeModalLabel">
                    <i class="fa-solid fa-cloud-arrow-up text-warning me-2"></i> Upload Period Rank Badge & Frame
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.rank-badges.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <!-- Badge Name -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">Badge Name <span class="text-danger">*</span></label>
                            <input type="text" name="badge_name" class="form-control" placeholder="e.g. Daily Top Star #1, Weekly Champion" required style="border-radius: 8px;">
                            <small class="text-muted">Descriptive title shown in app leaderboards.</small>
                        </div>

                        <!-- Period Type -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">Period Type <span class="text-danger">*</span></label>
                            <select name="period_type" class="form-select" required style="border-radius: 8px;">
                                <option value="daily">Daily (প্রতিদিনের র্যাংক)</option>
                                <option value="weekly">Weekly (সাপ্তাহিক র্যাংক)</option>
                                <option value="monthly">Monthly (মাসিক র্যাংক)</option>
                            </select>
                        </div>

                        <!-- Category -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required style="border-radius: 8px;">
                                <option value="rich">Rich (সর্বোচ্চ খরচকারী / Gifter)</option>
                                <option value="charm">Charm (সর্বোচ্চ আকর্ষণীয় / Host Earner)</option>
                            </select>
                        </div>

                        <!-- Rank Position -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">Rank Position <span class="text-danger">*</span></label>
                            <input type="number" name="rank_position" min="1" max="100" class="form-control" value="1" required style="border-radius: 8px;">
                            <small class="text-muted">1 = 1st, 2 = 2nd, etc.</small>
                        </div>

                        <!-- Min Required Coins -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">Min Coins <span class="text-danger">*</span></label>
                            <input type="number" name="min_required_coins" min="0" class="form-control" value="0" required style="border-radius: 8px;">
                            <small class="text-muted">Threshold to earn</small>
                        </div>

                        <!-- Asset Format Selector (4 Cards like Gifts) -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold text-dark mb-0" style="font-size: 13px;">Asset Format Type</label>
                                <span class="badge rounded-pill border" id="rankExtBadge" style="background: #ecfeff; color: #0891b2; border-color: #67e8f9 !important;">.PNG,.WEBP,.SVG,.GIF,.MP4,.WEBM,.SVGA,.PAG</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <div class="p-2 rounded-3 text-center border border-2 border-info bg-info-subtle" id="rankFmt-image" style="cursor:pointer;" onclick="selectRankFormat('image')">
                                        <i class="fa-regular fa-image text-info fs-5 mb-1"></i>
                                        <div class="fw-bold" style="font-size: 12px;">Static Image</div>
                                        <div class="text-muted" style="font-size: 10px;">JPG, PNG, WEBP, SVG</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 rounded-3 text-center border border-2" id="rankFmt-gif" style="cursor:pointer;" onclick="selectRankFormat('gif')">
                                        <i class="fa-solid fa-film text-secondary fs-5 mb-1"></i>
                                        <div class="fw-bold" style="font-size: 12px;">Animated GIF</div>
                                        <div class="text-muted" style="font-size: 10px;">Animated GIF</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 rounded-3 text-center border border-2" id="rankFmt-video" style="cursor:pointer;" onclick="selectRankFormat('video')">
                                        <i class="fa-solid fa-clapperboard text-primary fs-5 mb-1"></i>
                                        <div class="fw-bold" style="font-size: 12px;">Animated Video</div>
                                        <div class="text-muted" style="font-size: 10px;">MP4, WEBM (Alpha)</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 rounded-3 text-center border border-2" id="rankFmt-svga" style="cursor:pointer;" onclick="selectRankFormat('svga')">
                                        <i class="fa-solid fa-wand-magic-sparkles text-danger fs-5 mb-1"></i>
                                        <div class="fw-bold" style="font-size: 12px;">SVGA / PAG</div>
                                        <div class="text-muted" style="font-size: 10px;">Vector Animation</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Badge Icon File -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">
                                <i class="fa-solid fa-image text-primary me-1"></i> Badge Icon (Image / GIF / Video / SVGA / PAG) <span class="text-danger">*</span>
                            </label>
                            <input type="file" name="badge_icon" id="rankBadgeFileInput" class="form-control" accept="image/*,.webm,.mp4,.mov,.svga,.pag" required style="border-radius: 8px;" onchange="previewFile(this, 'badge_preview')">
                            <small class="text-muted d-block mt-1">Saves to: <code>public/uploads/ranks/badges/</code> (Max 50MB)</small>
                            <div id="badge_preview_box" class="mt-2 text-center p-2 border rounded" style="background: #f8fafc; height: 96px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                <img id="badge_preview" src="" alt="Badge Preview" style="max-height: 80px; max-width: 100%; display: none;">
                                <span id="badge_preview_placeholder" class="text-muted" style="font-size: 12px;">No badge icon selected</span>
                            </div>
                        </div>

                        <!-- Avatar Frame File -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 13px;">
                                <i class="fa-solid fa-circle-notch text-warning me-1"></i> Avatar Frame (Image / GIF / Video / SVGA / PAG)
                            </label>
                            <input type="file" name="avatar_frame" id="rankFrameFileInput" class="form-control" accept="image/*,.webm,.mp4,.mov,.svga,.pag" style="border-radius: 8px;" onchange="previewFile(this, 'frame_preview')">
                            <small class="text-muted d-block mt-1">Saves to: <code>public/uploads/ranks/frames/</code> (Max 50MB)</small>
                            <div id="frame_preview_box" class="mt-2 text-center p-2 border rounded" style="background: #f8fafc; height: 96px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                <img id="frame_preview" src="" alt="Frame Preview" style="max-height: 80px; max-width: 100%; display: none;">
                                <span id="frame_preview_placeholder" class="text-muted" style="font-size: 12px;">No frame selected (Optional)</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: 8px; font-weight: 600; background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload Badge
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function selectRankFormat(fmt) {
    const map = {
        image: { accept: '.jpg,.jpeg,.png,.webp,.svg', badge: '.JPG,.PNG,.WEBP,.SVG', cls: 'border-info bg-info-subtle' },
        gif:   { accept: '.gif', badge: '.GIF', cls: 'border-secondary bg-secondary-subtle' },
        video: { accept: '.mp4,.webm,.mov,.m4v,video/mp4,video/webm', badge: '.MP4,.WEBM,.MOV', cls: 'border-primary bg-primary-subtle' },
        svga:  { accept: '.svga,.pag,.json,.lottie', badge: '.SVGA,.PAG', cls: 'border-danger bg-danger-subtle' },
    };
    ['image', 'gif', 'video', 'svga'].forEach(k => {
        const el = document.getElementById('rankFmt-' + k);
        if (!el) return;
        el.className = 'p-2 rounded-3 text-center border border-2' + (k === fmt ? ' ' + map[k].cls : '');
    });
    const cfg = map[fmt] || map.image;
    const badgeEl = document.getElementById('rankExtBadge');
    if (badgeEl) badgeEl.textContent = cfg.badge;
    const f1 = document.getElementById('rankBadgeFileInput');
    const f2 = document.getElementById('rankFrameFileInput');
    if (f1) f1.accept = cfg.accept;
    if (f2) f2.accept = cfg.accept;
}

function previewFile(input, targetId) {
    const file = input.files[0];
    const preview = document.getElementById(targetId);
    const placeholder = document.getElementById(targetId + '_placeholder');
    const box = document.getElementById(targetId + '_box');
    if (box) {
        const oldVid = box.querySelector('video');
        if (oldVid) oldVid.remove();
    }
    if (file) {
        const lower = file.name.toLowerCase();
        if (lower.endsWith('.mp4') || lower.endsWith('.webm') || lower.endsWith('.mov')) {
            preview.style.display = 'none';
            if (placeholder) placeholder.style.display = 'none';
            const v = document.createElement('video');
            v.src = URL.createObjectURL(file);
            v.autoplay = true; v.loop = true; v.muted = true; v.playsInline = true;
            v.style.maxHeight = '80px'; v.style.maxWidth = '100%';
            if (box) box.appendChild(v);
        } else if (lower.endsWith('.svga') || lower.endsWith('.pag')) {
            preview.style.display = 'none';
            if (placeholder) {
                placeholder.textContent = '✨ Selected Vector: ' + file.name;
                placeholder.style.display = 'block';
            }
        } else {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }
    } else {
        preview.style.display = 'none';
        if (placeholder) placeholder.style.display = 'block';
    }
}

function copyApiUrl() {
    const url = window.location.origin + '/api/app/rank-badges-config';
    navigator.clipboard.writeText(url).then(() => {
        alert('API URL copied to clipboard:\n' + url);
    });
}
</script>
@endsection
