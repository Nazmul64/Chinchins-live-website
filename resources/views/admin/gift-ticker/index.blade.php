@extends('layouts.admin')

@section('title', 'Live Gift Ticker System')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="fa-solid fa-wand-magic-sparkles text-warning me-2"></i>
                Live Gift Ticker System (Real-Time)
            </h4>
            <p class="text-muted mb-0 small">
                100% database-driven animated gift banner shown below the Live Room top header. Changes sync automatically to Flutter.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.gifts.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-gift me-1"></i> Manage Gifts
            </a>
            <span class="badge {{ $settings->enabled ? 'bg-success' : 'bg-secondary' }} d-flex align-items-center px-3">
                {{ $settings->enabled ? 'Ticker Active' : 'Ticker Disabled' }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Ticker Events</div>
                    <div class="fs-4 fw-bold text-primary">{{ number_format($stats['total_events']) }}</div>
                    <div class="small text-muted">{{ number_format($stats['total_gifts_qty']) }} gifts sent</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Coins Spent</div>
                    <div class="fs-4 fw-bold text-warning">{{ number_format($stats['total_coins_spent']) }}</div>
                    <div class="small text-muted">{{ $stats['active_gifts'] }} active gifts</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Host Income ({{ $settings->host_income_percent }}%)</div>
                    <div class="fs-4 fw-bold text-success">{{ number_format($stats['total_host_income']) }}</div>
                    <div class="small text-muted">Credited atomically</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Platform Commission ({{ $settings->platform_commission_percent }}%)</div>
                    <div class="fs-4 fw-bold text-info">{{ number_format($stats['total_platform_commission']) }}</div>
                    <div class="small text-muted">Real-time ledger</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Interactive Mobile App Preview (Solo Live + PK Battle on "Go" Click) -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #0f0d1f, #1c1536); color: #fff;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <span class="badge bg-warning text-dark me-2">LIVE APP PREVIEW</span>
                    <span class="fw-semibold">Live Streaming App-এ Gift Ticker এবং "Go" ক্লিক করলে 2-User PK Battle যেভাবে দেখাবে</span>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" id="btnModeSolo" class="btn btn-warning fw-semibold" onclick="switchPreviewMode('solo')">
                            <i class="fa-solid fa-video me-1"></i> Solo Live
                        </button>
                        <button type="button" id="btnModePk" class="btn btn-outline-light fw-semibold" onclick="switchPreviewMode('pk')">
                            <i class="fa-solid fa-bolt me-1"></i> PK Battle (2 Users)
                        </button>
                        <button type="button" id="btnModeCall" class="btn btn-outline-light fw-semibold" onclick="switchPreviewMode('call')">
                            <i class="fa-solid fa-phone-volume me-1"></i> 1-to-1 Call Gift
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-info" onclick="replayPreviewTicker()">
                        <i class="fa-solid fa-rotate-right me-1"></i> Replay Ticker
                    </button>
                </div>
            </div>

            @php
                $mediaUrl = $settings->banner_media_url;
                $isVideo = $mediaUrl && preg_match('/\.(webm|mp4|mov)(\?|$)/i', $mediaUrl);
                $isImage = $mediaUrl && preg_match('/\.(png|jpe?g|webp|gif)(\?|$)/i', $mediaUrl);
                $useVideoCanvas = $settings->background_type === 'video' && $isVideo;

                $pkMediaUrl = $settings->pk_battle_media_url;
                $pkIsVideo = $pkMediaUrl && preg_match('/\.(webm|mp4|mov)(\?|$)/i', $pkMediaUrl);
                $pkIsImage = $pkMediaUrl && preg_match('/\.(png|jpe?g|webp|gif)(\?|$)/i', $pkMediaUrl);
                $pkLeftColor = $settings->pk_left_color ?: '#E11D48';
                $pkRightColor = $settings->pk_right_color ?: '#2563EB';
                $bannerWidthPct = (int) ($settings->banner_width_percent ?: 96);
                $bannerHeightPx = (int) ($settings->banner_height ?: 44);
                $tickerAvatarPx = (int) ($settings->ticker_avatar_size ?: 24);
                $pkEmblemWidthPct = (int) ($settings->pk_emblem_width_percent ?: 92);
                $pkEmblemHeightPx = (int) ($settings->pk_emblem_height ?: 210);
                $pkAvatarPx = (int) ($settings->pk_avatar_size ?: 48);
                $senderAvatar = auth()->user()?->avatar_url ?? 'https://ui-avatars.com/api/?name=Nazmul&background=f59e0b&color=fff&bold=true';
            @endphp

            <div class="row align-items-center g-4">
                <!-- Phone Mockup -->
                <div class="col-lg-5 d-flex justify-content-center">
                    <div id="livePhoneMockup"
                         style="position: relative; width: 320px; height: 570px; border-radius: 30px; overflow: hidden;
                                border: 6px solid #2b2547; background: #141026; box-shadow: 0 18px 50px rgba(0,0,0,0.65); font-family: system-ui, -apple-system, sans-serif;">

                        <!-- MODE 3: 1-TO-1 VIDEO CALL FULL-SCREEN GIFT + TICKER PREVIEW -->
                        <div id="previewCallStage" style="position:absolute; inset:0; display:none; background: radial-gradient(circle at 50% 35%, #3b175c, #160c28 70%, #090612);">
                            <div style="position:absolute; top:54px; right:10px; width:64px; height:92px; border-radius:12px; border:2px solid rgba(255,255,255,0.45); background:linear-gradient(135deg,#ec4899,#8b5cf6); display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; z-index:4;">You</div>
                            <div style="position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center;">
                                <div style="font-size:84px; filter:drop-shadow(0 0 24px rgba(255,213,79,0.75)); animation: pulse 1.6s infinite;">🎁</div>
                                <div style="margin-top:6px; font-size:11px; color:#ffd54f; font-weight:800; letter-spacing:0.4px;">FULL-SCREEN GIFT ANIMATION</div>
                                <div style="font-size:10px; color:rgba(255,255,255,0.75);">1-to-1 Video Call • Host &amp; Caller Both See Live</div>
                            </div>
                        </div>

                        <!-- MODE 1: SOLO LIVE BACKGROUND -->
                        <div id="previewSoloStage" style="position:absolute; inset:0; background: radial-gradient(circle at 50% 30%, #4b3869, #1b1530 65%, #0d0a1a);">
                            <div style="position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; opacity:0.9;">
                                <img src="https://ui-avatars.com/api/?name=Misty+Roy&size=180&background=ec4899&color=fff&bold=true"
                                     alt="Host" style="width:110px; height:110px; border-radius:50%; border:3px solid #f472b6; box-shadow:0 0 30px rgba(236,72,153,.55);">
                                <div style="margin-top:10px; font-weight:700; font-size:15px;">Misty Roy</div>
                                <span style="font-size:11px; background:rgba(239,68,68,.9); padding:2px 10px; border-radius:999px; margin-top:4px;">● LIVE STREAMING</span>
                            </div>
                        </div>

                        <!-- MODE 2: PK BATTLE (EXACT FLUTTER APP DESIGN + UPLOADED PK WINGS EMBLEM) -->
                        <div id="previewPkStage" style="position:absolute; inset:0; display:none; background:linear-gradient(180deg,#170B28,#1A0F2E,#0E0819);">
                            <!-- 1. Full-Width PK Progress Bar (Same as Flutter _buildPkBattleSplitScreen) -->
                            <div style="position:absolute; top:96px; left:0; right:0; height:20px; display:flex; align-items:stretch; z-index:8;">
                                <div id="pkBarLeft" style="width:56%; background:linear-gradient(90deg, {{ $pkLeftColor }}, #fb7185); padding-left:8px; display:flex; align-items:center; font-size:11px; font-weight:900; color:#fff; transition:width .4s ease;">
                                    <span id="pkScoreLeft">1,250</span>
                                </div>
                                <div style="width:3px; background:#fff; box-shadow:0 0 8px #fff;"></div>
                                <div id="pkBarRight" style="width:44%; background:linear-gradient(90deg, #38bdf8, {{ $pkRightColor }}); padding-right:8px; display:flex; align-items:center; justify-content:flex-end; font-size:11px; font-weight:900; color:#fff; transition:width .4s ease;">
                                    <span id="pkScoreRight">980</span>
                                </div>
                            </div>

                            <!-- 2. Split Video Area + Hanging PK Timer + Dynamic PK Emblem Intro (2s) -->
                            <div style="position:absolute; top:116px; left:0; right:0; height:230px; overflow:hidden; background:#090612;">
                                <!-- Background: 2 Live Streaming Users Split-Screen Video Feeds -->
                                <div style="position:absolute; inset:0; display:flex; gap:1px; background:#000;">
                                    <!-- Left Live Video Feed -->
                                    <div style="flex:1; position:relative; background:linear-gradient(155deg, #2d1b4e, #1a1030 65%, #0c0718); overflow:hidden;">
                                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=360&h=480&fit=crop&crop=faces"
                                             alt="Host 1 Live"
                                             style="width:100%; height:100%; object-fit:cover; opacity:0.92;">
                                        <span style="position:absolute; top:6px; left:6px; background:rgba(0,0,0,.55); color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:999px;">
                                            <span style="color:#22c55e;">●</span> LIVE
                                        </span>
                                    </div>
                                    <!-- Right Live Video Feed -->
                                    <div style="flex:1; position:relative; background:linear-gradient(205deg, #102a4e, #0c1933 65%, #070b1a); overflow:hidden;">
                                        <img src="https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=360&h=480&fit=crop&crop=faces"
                                             alt="Host 2 Live"
                                             style="width:100%; height:100%; object-fit:cover; opacity:0.92;">
                                        <span style="position:absolute; top:6px; right:6px; background:rgba(0,0,0,.55); color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:999px;">
                                            <span style="color:#38bdf8;">●</span> LIVE
                                        </span>
                                    </div>
                                </div>

                                <!-- Hanging Centered "PK 04:32" Countdown Pill (Same as Flutter) -->
                                <div style="position:absolute; top:0; left:50%; transform:translateX(-50%); z-index:8; background:rgba(26,21,43,.88); padding:2px 12px; border-radius:0 0 12px 12px; border:1px solid rgba(255,255,255,.22); border-top:none; font-size:10px; font-weight:800;">
                                    PK 04:32
                                </div>

                                <!-- Bottom-Left & Bottom-Right Host Pills (Visible throughout Live PK Battle, Same as Flutter) -->
                                <div style="position:absolute; left:6px; bottom:6px; z-index:6; display:flex; align-items:center; gap:4px; background:rgba(0,0,0,.6); padding:2px 8px 2px 3px; border-radius:999px;">
                                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=60&h=60&fit=crop&crop=faces" style="width:18px; height:18px; border-radius:50%; object-fit:cover;">
                                    <span style="font-size:10px; font-weight:700;">Misty Roy</span>
                                </div>
                                <div style="position:absolute; right:6px; bottom:6px; z-index:6; display:flex; align-items:center; gap:4px; background:rgba(0,0,0,.6); padding:2px 8px 2px 3px; border-radius:999px;">
                                    <img src="https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=60&h=60&fit=crop&crop=faces" style="width:18px; height:18px; border-radius:50%; object-fit:cover;">
                                    <span style="font-size:10px; font-weight:700;">Riya Khan</span>
                                </div>
                            </div>

                            <!-- 3. PK Audience Seat Strip (Same as Flutter _buildPkSeatSlot) -->
                            <div style="position:absolute; top:354px; left:10px; right:10px; display:flex; justify-content:space-between; gap:6px;">
                                @for($seat = 1; $seat <= 6; $seat++)
                                    <div style="width:42px; height:42px; border-radius:50%; background:rgba(255,255,255,.07); border:1px dashed rgba(255,255,255,.22); display:flex; align-items:center; justify-content:center; font-size:12px; color:rgba(255,255,255,.45);">
                                        +
                                    </div>
                                @endfor
                            </div>
                        </div>

                        <!-- FULL-SCREEN PK BATTLE INTRO OVERLAY (Shows Full-Screen for 2 Seconds when 2 Users Join, then reveals Live Streaming PK!) -->
                        <div id="pkEmblemOverlay"
                             style="position:absolute; inset:0; z-index:40; display:none; align-items:center; justify-content:center;
                                    background:radial-gradient(circle at 50% 45%, rgba(30,14,56,0.94), rgba(10,6,20,0.98));
                                    transition:opacity .4s ease, transform .4s ease; pointer-events:none; overflow:hidden;">
                            <div id="pkEmblemBox" style="position:relative; width:{{ $pkEmblemWidthPct }}%; height:{{ $pkEmblemHeightPx }}px; display:flex; align-items:center; justify-content:center; overflow:visible;">
                                @if($settings->pk_show_emblem && $pkIsVideo)
                                    <video id="pkEmblemVideo" src="{{ $pkMediaUrl }}" autoplay loop muted playsinline
                                           style="position:absolute; left:50%; top:50%; width:155%; height:auto; transform:translate(-50%,-50%);"></video>
                                @elseif($settings->pk_show_emblem && $pkIsImage)
                                    <img src="{{ $pkMediaUrl }}" alt="PK Battle Emblem"
                                         style="position:absolute; left:50%; top:50%; width:155%; height:auto; transform:translate(-50%,-50%);">
                                @endif

                                <!-- Both Joined Users' Profile Pictures & Names INSIDE the Red & Blue Panels Right Next to VS -->
                                <div style="position:relative; z-index:9; width:76%; display:flex; align-items:center; justify-content:space-between; margin-top:26px;">
                                    <!-- Left Joined User (Inside Red Panel, next to VS) -->
                                    <div style="width:38%; display:flex; flex-direction:column; align-items:center; text-align:center;">
                                        <img class="pk-preview-avatar" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&h=120&fit=crop&crop=faces"
                                             alt="Misty Roy"
                                             style="width:{{ $pkAvatarPx }}px; height:{{ $pkAvatarPx }}px; border-radius:50%; object-fit:cover; border:2.5px solid #ffe47a; box-shadow:0 2px 12px rgba(0,0,0,.8);">
                                        <div style="margin-top:4px; font-size:10.5px; font-weight:800; color:#fff; background:rgba(0,0,0,.62); padding:2px 8px; border-radius:999px; white-space:nowrap;">
                                            Misty Roy
                                        </div>
                                    </div>

                                    <!-- Right Joined User (Inside Blue Panel, next to VS) -->
                                    <div style="width:38%; display:flex; flex-direction:column; align-items:center; text-align:center;">
                                        <img class="pk-preview-avatar" src="https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=120&h=120&fit=crop&crop=faces"
                                             alt="Riya Khan"
                                             style="width:{{ $pkAvatarPx }}px; height:{{ $pkAvatarPx }}px; border-radius:50%; object-fit:cover; border:2.5px solid #38bdf8; box-shadow:0 2px 12px rgba(0,0,0,.8);">
                                        <div style="margin-top:4px; font-size:10.5px; font-weight:800; color:#fff; background:rgba(0,0,0,.62); padding:2px 8px; border-radius:999px; white-space:nowrap;">
                                            Riya Khan
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TOP FLOATING HEADER (Same as LiveRoomScreen) -->
                        <div style="position:absolute; top:12px; left:10px; right:10px; z-index:10; display:flex; align-items:center; justify-content:space-between;">
                            <div style="display:flex; align-items:center; gap:6px; background:rgba(0,0,0,.48); padding:3px 10px 3px 4px; border-radius:999px; border:1px solid rgba(255,255,255,.15);">
                                <img src="https://ui-avatars.com/api/?name=Misty+Roy&size=64&background=ec4899&color=fff&bold=true"
                                     alt="Host" style="width:28px; height:28px; border-radius:50%; border:1.5px solid #f472b6;">
                                <div style="line-height:1.1;">
                                    <div style="font-size:11px; font-weight:700;">Misty Roy</div>
                                    <div style="font-size:9px; color:#c084fc;">★ Lv.7</div>
                                </div>
                                <span style="width:22px; height:22px; border-radius:50%; background:linear-gradient(135deg,#ec4899,#f43f5e); display:flex; align-items:center; justify-content:center; font-size:11px; margin-left:2px;">♥</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="background:rgba(0,0,0,.48); padding:4px 9px; border-radius:999px; font-size:11px; font-weight:700;">👁 30</span>
                                <span style="width:26px; height:26px; border-radius:50%; background:rgba(0,0,0,.48); display:flex; align-items:center; justify-content:center; font-size:12px;">✕</span>
                            </div>
                        </div>

                        <!-- LIVE GIFT TICKER DIRECTLY BELOW HEADER & ABOVE PK BAR (Auto-hides after 2s) -->
                        <div id="previewTickerSlot"
                             style="position:absolute; top:48px; left:0; right:0; margin:0 auto; width:{{ $bannerWidthPct }}%; height:{{ $bannerHeightPx }}px; z-index:25; transition:all .35s cubic-bezier(.22,1,.36,1); overflow:hidden;">
                            @if($useVideoCanvas)
                                <div id="previewTickerInner" style="position:relative; width:100%; height:{{ $bannerHeightPx }}px; overflow:hidden;">
                                    <video src="{{ $mediaUrl }}" autoplay loop muted playsinline
                                           style="position:absolute; left:50%; top:50%; width:136%; height:auto; transform:translate(-50%, -50%); pointer-events:none;"></video>
                                    <div style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; padding:0 17%;">
                                        <div style="display:flex; align-items:center; justify-content:space-between; gap:4px; width:100%; overflow:hidden;">
                                            <img class="ticker-preview-avatar" src="{{ $senderAvatar }}" alt="Sender"
                                                 style="width:{{ $tickerAvatarPx }}px; height:{{ $tickerAvatarPx }}px; border-radius:50%; object-fit:cover; border:1.5px solid #ffe47a; flex-shrink:0;">
                                            <div style="flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:9.5px; line-height:1.1; text-shadow:0 1px 4px rgba(0,0,0,.95);">
                                                <span style="color: {{ $settings->username_color }}; font-weight:800;">N</span>
                                                <span style="color: {{ $settings->text_color }};"> Sent </span>
                                                <span style="color: {{ $settings->gift_name_color }}; font-weight:700;">Rose</span>
                                            </div>
                                            <span style="font-size:12px; flex-shrink:0;">🌹</span>
                                            <span style="color:#FFE47A; font-weight:900; font-style:italic; font-size:11px; text-shadow:0 1px 4px rgba(0,0,0,.95); flex-shrink:0;">x5</span>
                                            @if($settings->show_go_button)
                                                <button type="button" onclick="handlePreviewGoClick()"
                                                        style="border:1px solid rgba(255,255,255,.85); background:linear-gradient(135deg,#00d4ff,#007bff); color:#fff; font-weight:900; font-size:10.5px; padding:3px 10px; border-radius:999px; cursor:pointer; flex-shrink:0; line-height:1.2; box-shadow:0 2px 6px rgba(0,123,255,.55);">
                                                    Go
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div style="position:relative; width:100%; height:40px;
                                            border-radius:{{ $settings->border_radius }}px;
                                            border:{{ $settings->border_width }}px solid {{ $settings->border_color }};
                                            background:{{ $settings->background_value ?: 'linear-gradient(90deg,#7c0a1e,#c21833,#5c0716)' }};
                                            overflow:hidden; display:flex; align-items:center; padding:0 8px; gap:5px;">
                                    @if($settings->background_type === 'image' && $isImage)
                                        <img src="{{ $mediaUrl }}" alt="Ticker Banner"
                                             style="position:absolute; inset:0; width:100%; height:100%; object-fit:cover; z-index:0;">
                                    @endif
                                    <div style="position:relative; z-index:2; display:flex; align-items:center; gap:5px; width:100%;">
                                        <img src="{{ $senderAvatar }}" alt="Sender"
                                             style="width:20px; height:20px; border-radius:50%; object-fit:cover; border:1.5px solid #ffe47a; flex-shrink:0;">
                                        <div style="flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:9.5px; text-shadow:0 1px 4px rgba(0,0,0,.95);">
                                            <span style="color: {{ $settings->username_color }}; font-weight:800;">N</span>
                                            <span style="color: {{ $settings->text_color }};"> Sent </span>
                                            <span style="color: {{ $settings->gift_name_color }}; font-weight:700;">Rose</span>
                                        </div>
                                        <span style="font-size:12px; flex-shrink:0;">🌹</span>
                                        <span style="color:#FFE47A; font-weight:900; font-style:italic; font-size:11px; flex-shrink:0;">x5</span>
                                        @if($settings->show_go_button)
                                            <button type="button" onclick="handlePreviewGoClick()"
                                                    style="border:1px solid rgba(255,255,255,.75); background:linear-gradient(135deg,#00d4ff,#007bff); color:#fff; font-weight:800; font-size:8.5px; padding:1px 6px; border-radius:999px; cursor:pointer; flex-shrink:0;">
                                                Go
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- FLOATING LIVE CHAT (Bottom-Left) -->
                        <div style="position:absolute; bottom:62px; left:10px; right:70px; z-index:10; display:flex; flex-direction:column; gap:5px; font-size:11px;">
                            <div style="background:rgba(0,0,0,.48); padding:4px 9px; border-radius:12px; width:fit-content;">
                                welcome to my live room!
                            </div>
                            <div id="previewChatGiftLine" style="background:rgba(0,0,0,.52); padding:4px 9px; border-radius:12px; width:fit-content;">
                                <span style="background:#7c3aed; padding:1px 5px; border-radius:6px; font-size:9px; font-weight:700;">Lv.3</span>
                                <span style="color:#fde047; font-weight:700;">Nazmul</span> Sent 🌹 Rose x5
                            </div>
                            <div id="previewChatPkLine" style="display:none; background:rgba(239,68,68,.55); padding:4px 9px; border-radius:12px; width:fit-content;">
                                ⚡ Joined <strong>Misty Roy vs Riya Khan</strong> PK Battle!
                            </div>
                        </div>

                        <!-- BOTTOM ACTION BAR -->
                        <div style="position:absolute; bottom:12px; left:10px; right:10px; z-index:10; display:flex; align-items:center; gap:8px;">
                            <div style="width:36px; height:36px; border-radius:50%; background:rgba(0,0,0,.5); display:flex; align-items:center; justify-content:center;">💬</div>
                            <div style="width:36px; height:36px; border-radius:50%; background:rgba(0,0,0,.5); display:flex; align-items:center; justify-content:center;">🎮</div>
                            <div style="flex:1;"></div>
                            <button type="button" onclick="replayPreviewTicker()" title="Simulate Gift Send"
                                    style="width:38px; height:38px; border-radius:50%; border:0; background:linear-gradient(135deg,#8b5cf6,#ec4899); color:#fff; font-size:16px; cursor:pointer; box-shadow:0 0 14px rgba(236,72,153,.6);">
                                🎁
                            </button>
                            <div style="width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#ec4899,#f43f5e); display:flex; align-items:center; justify-content:center;">♥</div>
                            <div style="width:36px; height:36px; border-radius:50%; background:#ef4444; display:flex; align-items:center; justify-content:center;">📹</div>
                        </div>
                    </div>
                </div>

                <!-- Interactive Explanation & Flow Controls -->
                <div class="col-lg-7">
                    <h5 class="fw-bold mb-2">
                        <i class="fa-solid fa-mobile-screen-button text-warning me-2"></i>
                        লাইভ স্ট্রিমিং অ্যাপস প্রিভিউ (Interactive)
                    </h5>
                    <p class="text-white-50 small mb-3">
                        বাম পাশের মোবাইল প্রিভিউতে দেখুন লাইভ স্ট্রিমিং চলাকালীন কীভাবে <strong>Gift Ticker</strong> এবং <strong>2-User PK Battle</strong> কাজ করবে:
                    </p>
                    <div class="d-flex flex-column gap-2 small mb-3">
                        <div class="p-2 rounded" style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);">
                            <strong class="text-warning">১. গিফট পাঠালেই অটো-পপআপ:</strong> যেকোনো ইউজার গিফট পাঠালে তার <strong>Profile Picture + Name</strong> সহ ব্যানারটি <strong>{{ number_format($settings->display_duration_ms / 1000, 1) }} সেকেন্ড</strong> শো করে অটো হাইড হয়ে যাবে।
                        </div>
                        <div class="p-2 rounded" style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);">
                            <strong class="text-info">২. "Go" বাটনে ক্লিক → 2-User PK Battle:</strong> ব্যানারের নীল <strong>Go</strong> বাটনে ক্লিক করে দেখুন — সাথে সাথে ২ জন লাইভ স্ট্রিমিং ইউজারের (<strong>Misty Roy vs Riya Khan</strong>) স্প্লিট-স্ক্রিন PK Battle রুমে নিয়ে যাবে!
                        </div>
                        <div class="p-2 rounded" style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);">
                            <strong class="text-success">৩. লাইভ গিফট ও PK স্কোর:</strong> মোবাইল প্রিভিউয়ের নিচের 🎁 বাটনে বা <strong>Replay Ticker</strong>-এ ক্লিক করলে গিফট টিকার অ্যানিমেশন + PK স্কোর বার আপডেট দেখতে পাবেন।
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-primary" onclick="handlePreviewGoClick()">
                            <i class="fa-solid fa-bolt me-1"></i> "Go" ক্লিক করে PK Battle দেখুন
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="switchPreviewMode('solo')">
                            <i class="fa-solid fa-arrow-left me-1"></i> Solo Live-এ ফিরে যান
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            let pkLeft = 1250, pkRight = 980;
            let hideTimer = null;
            let pkEmblemTimer = null;

            window.playPkEmblemIntro = function () {
                const emblem = document.getElementById('pkEmblemOverlay');
                const vid = document.getElementById('pkEmblemVideo');
                if (!emblem) return;
                clearTimeout(pkEmblemTimer);
                emblem.style.display = 'flex';
                emblem.style.opacity = '1';
                emblem.style.transform = 'scale(1)';
                if (vid) {
                    try { vid.currentTime = 0; vid.play(); } catch (_) {}
                }
                // Full-screen PK intro auto-hides after 2 seconds -> reveals live streaming PK
                pkEmblemTimer = setTimeout(function () {
                    emblem.style.opacity = '0';
                    emblem.style.transform = 'scale(1.06)';
                    setTimeout(function () {
                        if (emblem.style.opacity === '0') emblem.style.display = 'none';
                    }, 400);
                }, 2000);
            };

            window.switchPreviewMode = function (mode) {
                const solo = document.getElementById('previewSoloStage');
                const pk = document.getElementById('previewPkStage');
                const callStage = document.getElementById('previewCallStage');
                const pkChat = document.getElementById('previewChatPkLine');
                const btnSolo = document.getElementById('btnModeSolo');
                const btnPk = document.getElementById('btnModePk');
                const btnCall = document.getElementById('btnModeCall');
                if (callStage) callStage.style.display = 'none';
                if (btnCall) btnCall.className = 'btn btn-outline-light fw-semibold';
                if (mode === 'pk') {
                    solo.style.display = 'none';
                    pk.style.display = 'block';
                    pkChat.style.display = 'block';
                    btnPk.className = 'btn btn-danger fw-semibold';
                    btnSolo.className = 'btn btn-outline-light fw-semibold';
                    playPkEmblemIntro();
                } else if (mode === 'call') {
                    solo.style.display = 'none';
                    pk.style.display = 'none';
                    if (callStage) callStage.style.display = 'block';
                    pkChat.style.display = 'none';
                    btnSolo.className = 'btn btn-outline-light fw-semibold';
                    btnPk.className = 'btn btn-outline-light fw-semibold';
                    if (btnCall) btnCall.className = 'btn btn-info text-dark fw-semibold';
                    replayPreviewTicker();
                } else {
                    solo.style.display = 'block';
                    pk.style.display = 'none';
                    pkChat.style.display = 'none';
                    btnSolo.className = 'btn btn-warning fw-semibold';
                    btnPk.className = 'btn btn-outline-light fw-semibold';
                }
            };

            window.handlePreviewGoClick = function () {
                switchPreviewMode('pk');
                replayPreviewTicker();
            };

            window.replayPreviewTicker = function () {
                const slot = document.getElementById('previewTickerSlot');
                if (!slot) return;
                clearTimeout(hideTimer);
                slot.style.opacity = '0';
                slot.style.transform = 'translateX(32px) scale(0.96)';
                setTimeout(function () {
                    slot.style.opacity = '1';
                    slot.style.transform = 'translateX(0) scale(1)';
                }, 50);

                // Update PK Battle score live when in PK mode
                if (document.getElementById('previewPkStage').style.display === 'block') {
                    pkLeft += 150;
                    const total = pkLeft + pkRight;
                    const leftPct = Math.round((pkLeft / total) * 100);
                    document.getElementById('pkScoreLeft').textContent = pkLeft.toLocaleString();
                    document.getElementById('pkBarLeft').style.width = leftPct + '%';
                    document.getElementById('pkBarRight').style.width = (100 - leftPct) + '%';
                }

                // Auto-hide gift ticker after 2 seconds
                hideTimer = setTimeout(function () {
                    slot.style.opacity = '0';
                    slot.style.transform = 'translateX(-28px) scale(0.96)';
                }, 2000);
            };

            window.applyLiveSizingPreview = function () {
                const bw = Math.max(50, Math.min(100, parseInt(document.getElementById('inputBannerWidth')?.value || 96, 10)));
                const bh = Math.max(32, Math.min(120, parseInt(document.getElementById('inputBannerHeight')?.value || 44, 10)));
                const ta = Math.max(16, Math.min(48, parseInt(document.getElementById('inputTickerAvatar')?.value || 24, 10)));
                const pw = Math.max(50, Math.min(100, parseInt(document.getElementById('inputPkWidth')?.value || 92, 10)));
                const ph = Math.max(120, Math.min(420, parseInt(document.getElementById('inputPkHeight')?.value || 210, 10)));
                const pa = Math.max(28, Math.min(96, parseInt(document.getElementById('inputPkAvatar')?.value || 48, 10)));

                const slot = document.getElementById('previewTickerSlot');
                const inner = document.getElementById('previewTickerInner');
                if (slot) { slot.style.width = bw + '%'; slot.style.height = bh + 'px'; }
                if (inner) { inner.style.height = bh + 'px'; }
                document.querySelectorAll('.ticker-preview-avatar').forEach(el => {
                    el.style.width = ta + 'px'; el.style.height = ta + 'px';
                });

                const pkBox = document.getElementById('pkEmblemBox');
                if (pkBox) { pkBox.style.width = pw + '%'; pkBox.style.height = ph + 'px'; }
                document.querySelectorAll('.pk-preview-avatar').forEach(el => {
                    el.style.width = pa + 'px'; el.style.height = pa + 'px';
                });
            };

            // Initial auto-hide demo after 2 seconds
            setTimeout(function () { replayPreviewTicker(); }, 350);
        })();
    </script>

    <div class="row g-4">
        <!-- Settings Form -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="fa-solid fa-sliders text-primary me-2"></i> Dynamic Ticker Configuration
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.gift-ticker.settings') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="enabled" id="enabled" value="1" {{ $settings->enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="enabled">Enable Ticker</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="combo_enabled" id="combo_enabled" value="1" {{ $settings->combo_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="combo_enabled">Enable Combo</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="show_go_button" id="show_go_button" value="1" {{ $settings->show_go_button ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="show_go_button">Show "Go" Button</label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Upload Animated Banner Video / Image (.webm, .mp4, .png, .webp, .gif)</label>
                                <input type="file" name="banner_media" class="form-control" accept=".webm,.mp4,.mov,.png,.jpg,.jpeg,.webp,.gif">
                                @if($settings->banner_media_path)
                                    <div class="form-text">Current Gift Ticker file: <code>{{ $settings->banner_media_path }}</code></div>
                                @endif
                            </div>

                            <div class="col-12">
                                <div class="p-3 rounded border bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-bold mb-0 text-danger">
                                            <i class="fa-solid fa-bolt me-1"></i> PK Battle Wings Emblem Video / Image (.webm, .mp4, .png, .webp, .gif)
                                        </label>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="pk_show_emblem" id="pk_show_emblem" value="1" {{ $settings->pk_show_emblem ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-semibold" for="pk_show_emblem">Show PK Emblem</label>
                                        </div>
                                    </div>
                                    <input type="file" name="pk_battle_media" class="form-control mb-2" accept=".webm,.mp4,.mov,.png,.jpg,.jpeg,.webp,.gif">
                                    @if($settings->pk_battle_media_path)
                                        <div class="form-text mb-2">Current PK Battle file: <code>{{ $settings->pk_battle_media_path }}</code> (Auto-syncs to Flutter App)</div>
                                    @endif
                                    <div class="row g-2">
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">PK Video Width (%)</label>
                                            <input type="number" id="inputPkWidth" name="pk_emblem_width_percent" class="form-control form-control-sm" min="50" max="100" value="{{ $pkEmblemWidthPct }}" oninput="applyLiveSizingPreview()">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">PK Video Height (px)</label>
                                            <input type="number" id="inputPkHeight" name="pk_emblem_height" class="form-control form-control-sm" min="120" max="420" value="{{ $pkEmblemHeightPx }}" oninput="applyLiveSizingPreview()">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">PK User Avatar Size (px)</label>
                                            <input type="number" id="inputPkAvatar" name="pk_avatar_size" class="form-control form-control-sm" min="28" max="96" value="{{ $pkAvatarPx }}" oninput="applyLiveSizingPreview()">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">PK Left Side Color</label>
                                            <input type="color" name="pk_left_color" class="form-control form-control-color w-100" value="{{ $pkLeftColor }}">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">PK Right Side Color</label>
                                            <input type="color" name="pk_right_color" class="form-control form-control-color w-100" value="{{ $pkRightColor }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Background Type</label>
                                <select name="background_type" class="form-select">
                                    <option value="video" {{ $settings->background_type === 'video' ? 'selected' : '' }}>Video (.webm / .mp4)</option>
                                    <option value="image" {{ $settings->background_type === 'image' ? 'selected' : '' }}>Image (.png / .webp / .gif)</option>
                                    <option value="gradient" {{ $settings->background_type === 'gradient' ? 'selected' : '' }}>CSS Gradient</option>
                                    <option value="color" {{ $settings->background_type === 'color' ? 'selected' : '' }}>Solid Color</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Position</label>
                                <select name="position" class="form-select">
                                    <option value="below_header" {{ $settings->position === 'below_header' ? 'selected' : '' }}>Below Live Header</option>
                                    <option value="top_center" {{ $settings->position === 'top_center' ? 'selected' : '' }}>Top Center</option>
                                    <option value="custom" {{ $settings->position === 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Animation Type</label>
                                <select name="animation_type" class="form-select">
                                    <option value="slide_left" {{ $settings->animation_type === 'slide_left' ? 'selected' : '' }}>Slide Left</option>
                                    <option value="slide_right" {{ $settings->animation_type === 'slide_right' ? 'selected' : '' }}>Slide Right</option>
                                    <option value="fade" {{ $settings->animation_type === 'fade' ? 'selected' : '' }}>Fade</option>
                                    <option value="scale" {{ $settings->animation_type === 'scale' ? 'selected' : '' }}>Scale</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Fallback Gradient / Color</label>
                                <input type="text" name="background_value" class="form-control" value="{{ $settings->background_value }}"
                                       placeholder="linear-gradient(90deg, #7c0a1e, #c21833, #5c0716)">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Border Color</label>
                                <input type="color" name="border_color" class="form-control form-control-color w-100" value="{{ $settings->border_color }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Text Color</label>
                                <input type="color" name="text_color" class="form-control form-control-color w-100" value="{{ $settings->text_color }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Username Color</label>
                                <input type="color" name="username_color" class="form-control form-control-color w-100" value="{{ $settings->username_color }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Gift Name Color</label>
                                <input type="color" name="gift_name_color" class="form-control form-control-color w-100" value="{{ $settings->gift_name_color }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Gift Ticker Height (px)</label>
                                <input type="number" id="inputBannerHeight" name="banner_height" class="form-control" min="32" max="120" value="{{ $bannerHeightPx }}" oninput="applyLiveSizingPreview()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Gift Ticker Width (%)</label>
                                <input type="number" id="inputBannerWidth" name="banner_width_percent" class="form-control" min="50" max="100" value="{{ $bannerWidthPct }}" oninput="applyLiveSizingPreview()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Ticker Avatar Size (px)</label>
                                <input type="number" id="inputTickerAvatar" name="ticker_avatar_size" class="form-control" min="16" max="48" value="{{ $tickerAvatarPx }}" oninput="applyLiveSizingPreview()">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Border Width (px)</label>
                                <input type="number" name="border_width" class="form-control" min="0" max="10" value="{{ $settings->border_width }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Border Radius (px)</label>
                                <input type="number" name="border_radius" class="form-control" min="0" max="60" value="{{ $settings->border_radius }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Display Duration (ms)</label>
                                <input type="number" name="display_duration_ms" class="form-control" min="1500" max="20000" step="500" value="{{ $settings->display_duration_ms }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Combo Window (ms)</label>
                                <input type="number" name="combo_window_ms" class="form-control" min="1000" max="15000" step="500" value="{{ $settings->combo_window_ms }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Queue Limit</label>
                                <input type="number" name="queue_limit" class="form-control" min="5" max="100" value="{{ $settings->queue_limit }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Host Income (%)</label>
                                <input type="number" name="host_income_percent" class="form-control" min="0" max="100" value="{{ $settings->host_income_percent }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Platform Commission (%)</label>
                                <input type="number" name="platform_commission_percent" class="form-control" min="0" max="100" value="{{ $settings->platform_commission_percent }}">
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Ticker Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Live Streaming Automatic Info & API -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="fa-solid fa-bolt text-warning me-2"></i> Automatic Live Streaming Trigger
                </div>
                <div class="card-body small text-muted">
                    <p class="mb-2">অ্যাডমিনকে আলাদা করে কোনো গিফট পাঠাতে হবে না। লাইভ স্ট্রিমিং চলাকালীন কোনো ইউজার হোস্টকে গিফট পাঠালেই অটোমেটিক এই টিকারটি শো করবে:</p>
                    <ul class="mb-0 ps-3">
                        <li class="mb-1">যে ইউজার গিফট পাঠাবে তার <strong>Profile Picture</strong> এবং <strong>Name</strong> দেখাবে</li>
                        <li class="mb-1">আপলোড করা <strong>Animated Banner Video / Image</strong> ব্যাকগ্রাউন্ড হিসেবে চলবে</li>
                        <li class="mb-1">নির্ধারিত <strong>Display Duration</strong> (কয়েক সেকেন্ড) পর অটোমেটিক হাইড হয়ে যাবে</li>
                        <li>লাইভ রুমের সব ভিউয়ার ও হোস্ট একসাথে রিয়েল-টাইমে দেখতে পাবে</li>
                    </ul>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="fa-solid fa-plug text-success me-2"></i> Real-Time API & Reverb Channels
                </div>
                <div class="card-body small">
                    <div class="mb-2"><strong>Config:</strong> <code>GET /api/v1/live-rooms/{room}/gift-ticker-settings</code></div>
                    <div class="mb-2"><strong>Send Gift:</strong> <code>POST /api/v1/live-rooms/{room}/gifts/send</code></div>
                    <div class="mb-2"><strong>Recent Events:</strong> <code>GET /api/v1/live-rooms/{room}/gift-events</code></div>
                    <div class="mb-2"><strong>Reverb Event:</strong> <code>LiveGiftSent</code></div>
                    <div><strong>Channels:</strong> <code>live-room.{id}</code>, <code>live-stream.{id}</code>, <code>stream.{id}</code></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Gift Ticker Events Table -->
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-bold py-3">
            <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Recent Live Gift Ticker Transactions
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Room</th>
                        <th>Sender</th>
                        <th>Receiver</th>
                        <th>Gift</th>
                        <th>Qty</th>
                        <th>Coins</th>
                        <th>Host / Platform</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentEvents as $ev)
                        <tr>
                            <td>#{{ $ev->id }}</td>
                            <td><span class="badge bg-light text-dark border">Room {{ $ev->room_id }}</span></td>
                            <td>{{ $ev->sender->name ?? ('User #' . $ev->sender_id) }}</td>
                            <td>{{ $ev->receiver->name ?? ('Host #' . $ev->receiver_id) }}</td>
                            <td class="fw-semibold">{{ $ev->gift->name ?? ('Gift #' . $ev->gift_id) }}</td>
                            <td><span class="badge bg-warning text-dark">x{{ $ev->quantity }}</span></td>
                            <td class="fw-bold">{{ number_format($ev->total_cost) }}</td>
                            <td>
                                <span class="text-success">{{ number_format($ev->host_income) }}</span> /
                                <span class="text-info">{{ number_format($ev->platform_commission) }}</span>
                            </td>
                            <td class="text-muted">{{ $ev->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No live gift ticker transactions yet. Send a gift from the Flutter Live Room to see real-time records here.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
