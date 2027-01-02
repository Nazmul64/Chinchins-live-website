<aside class="sidebar">
    @php
        $brandAppName = 'ChinChins Live';
        $brandAppLogo = asset('assets/images/branding/logo.svg');
        try {
            $brandAppName = \App\Models\AppSetting::get('app_name', 'ChinChins Live') ?: 'ChinChins Live';
            $brandAppLogo = \App\Models\AppSetting::getBrandLogoUrl();
        } catch (\Throwable $e) {}
    @endphp
    <div class="sidebar-header">
        <a href="{{ route('admin.dashboard') }}" class="brand-logo" style="display: flex; align-items: center; gap: 10px;">
            <img src="{{ $brandAppLogo }}" alt="{{ $brandAppName }}" style="width: 34px; height: 34px; object-fit: contain; border-radius: 8px; flex-shrink: 0;" onerror="this.onerror=null;this.src='{{ asset('assets/images/branding/logo.svg') }}';">
            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $brandAppName }}</span>
        </a>
    </div>

    @php
        $activeGiftsTotal = 0;
        $activeBagItemsCount = 0;
        $activeVipCardsCount = 0;
        $activeSpendLessCount = 0;
        $activeBasesTotal = 0;
        $pendingDepCount = 0;
        $pendingWithCount = 0;
        $pendingKycCount = 0;
        $pendingReportsCount = 0;
        $pendingSafetyReportsCount = 0;
        $pendingResellerDepCount = 0;
        $pendingResellerWithCount = 0;
        $activeLiveStreamsCount = 0;

        try { $activeGiftsTotal = \App\Models\Gift::where('is_active', true)->count(); } catch (\Throwable $e) {}
        try { $activeBagItemsCount = \App\Models\BagItem::where('is_active', true)->count(); } catch (\Throwable $e) {}
        try { $activeVipCardsCount = \App\Models\VipPrivilegeCard::where('is_active', true)->count(); } catch (\Throwable $e) {}
        try { $activeSpendLessCount = \App\Models\SpendLessCard::where('is_active', true)->count(); } catch (\Throwable $e) {}
        try { $activeBasesTotal = \App\Models\ProfileBase::where('is_active', true)->count(); } catch (\Throwable $e) {}
        try { $pendingDepCount = \App\Models\DepositRequest::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingWithCount = \App\Models\WithdrawRequest::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingKycCount = \App\Models\KycVerification::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingReportsCount = \App\Models\UserReport::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingSafetyReportsCount = \App\Models\SafetyReport::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingResellerDepCount = \App\Models\ResellerDeposit::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $pendingResellerWithCount = \App\Models\ResellerWithdrawal::where('status', 'pending')->count(); } catch (\Throwable $e) {}
        try { $unreadUserSupportCount = \App\Models\UserAdminSupportMessage::where('sender_type', 'user')->where('is_read_by_admin', false)->count(); } catch (\Throwable $e) {}
        try { $activeLiveStreamsCount = \App\Models\LiveStream::where('status', 'live')->count(); } catch (\Throwable $e) {}
        $activePeriodBadgesCount = 0;
        try { $activePeriodBadgesCount = \App\Models\PeriodRankBadge::where('is_active', true)->count(); } catch (\Throwable $e) {}
        $pendingHostAppsCount = 0;
        $pendingAgencyAppsCount = 0;
        $pendingHAWithdrawalsCount = 0;
        try { $pendingHostAppsCount = \App\Models\HostApplication::whereIn('status', ['pending', 'under_review'])->count(); } catch (\Throwable $e) {}
        try { $pendingAgencyAppsCount = \App\Models\AgencyApplication::whereIn('status', ['pending', 'under_review'])->count(); } catch (\Throwable $e) {}
        try { $pendingHAWithdrawalsCount = \App\Models\HostAgencyWithdrawal::where('status', 'pending')->count(); } catch (\Throwable $e) {}
    @endphp

    <div class="sidebar-menu">
        <!-- Dashboard Section -->
        <a href="{{ route('admin.dashboard') }}" class="menu-item {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-house" style="color: #3b82f6;"></i>
                <span>Dashboard</span>
            </div>
        </a>

        <!-- 👑 SVIP, Rich & Charm Leaderboard + Rank Medals (1-25) -->
        <div class="menu-item-group {{ (request()->routeIs('admin.leaderboard.*') || request()->routeIs('admin.svip.*')) ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ (request()->routeIs('admin.leaderboard.*') || request()->routeIs('admin.svip.*')) ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-crown" style="color: #fbbf24;"></i>
                    <span>SVIP & Leaderboard</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(251,191,36,0.18); color: #fbbf24;">25 Medals</span>
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ (request()->routeIs('admin.leaderboard.*') || request()->routeIs('admin.svip.*')) ? 'display: block;' : '' }}">
                <a href="{{ route('admin.leaderboard.index', ['tab' => 'rankings']) }}" class="submenu-item {{ request()->routeIs('admin.leaderboard.index') && request('tab', 'rankings') === 'rankings' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Live Rankings & Settings</span>
                </a>
                <a href="{{ route('admin.leaderboard.index', ['tab' => 'medals']) }}" class="submenu-item {{ request()->routeIs('admin.leaderboard.index') && request('tab') === 'medals' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Rank Medals Upload (1–25)</span>
                </a>
                <a href="{{ route('admin.leaderboard.index', ['tab' => 'svip']) }}" class="submenu-item {{ request()->routeIs('admin.leaderboard.index') && request('tab') === 'svip' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP Packages & Members</span>
                </a>
                <a href="{{ route('admin.svip.index', ['tab' => 'levels']) }}" class="submenu-item {{ request()->routeIs('admin.svip.*') && request('tab', 'levels') === 'levels' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP0–8 Levels & Privileges</span>
                </a>
                <a href="{{ route('admin.svip.index', ['tab' => 'banners']) }}" class="submenu-item {{ request()->routeIs('admin.svip.*') && request('tab') === 'banners' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP Slider Banners</span>
                </a>
                <a href="{{ route('admin.svip.index', ['tab' => 'shop']) }}" class="submenu-item {{ request()->routeIs('admin.svip.*') && request('tab') === 'shop' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP Points Shop (Redeem)</span>
                </a>
                <a href="{{ route('admin.svip.index', ['tab' => 'assets']) }}" class="submenu-item {{ request()->routeIs('admin.svip.*') && request('tab') === 'assets' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP Badges, Frames & Videos</span>
                </a>
                <a href="{{ route('admin.svip.index', ['tab' => 'preview']) }}" class="submenu-item {{ request()->routeIs('admin.svip.*') && request('tab') === 'preview' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>SVIP Live Customer Preview</span>
                </a>
                <a href="{{ route('admin.leaderboard.index', ['tab' => 'rewards']) }}" class="submenu-item {{ request()->routeIs('admin.leaderboard.index') && request('tab') === 'rewards' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Rewards Settings</span>
                </a>
            </div>
        </div>

        <!-- Analytics & BI -->
        <a href="{{ route('admin.analytics.index') }}" class="menu-item {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-chart-column" style="color: #ec4899;"></i>
                <span>Analytics</span>
            </div>
        </a>

        <!-- Live Platform & Coin Management -->
        <div class="menu-category-title">Management</div>

        <!-- Users Management (Real, Fake, Blocked, Banned, Live Banned) -->
        @hasPermission('users.view')
        <div class="menu-item-group {{ request()->routeIs('admin.users.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-users" style="color: #3b82f6;"></i>
                    <span>Users</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.users.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.users.index') }}" class="submenu-item {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>All Users & Balance</span>
                </a>
                <a href="{{ route('admin.users.real') }}" class="submenu-item {{ request()->routeIs('admin.users.real') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Real Users</span>
                </a>
                <a href="{{ route('admin.users.fake') }}" class="submenu-item {{ request()->routeIs('admin.users.fake*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Fake Users</span>
                </a>
                <a href="{{ route('admin.users.blocked') }}" class="submenu-item {{ request()->routeIs('admin.users.blocked*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Blocked Users</span>
                </a>
                <a href="{{ route('admin.users.banned') }}" class="submenu-item {{ request()->routeIs('admin.users.banned*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Banned Users</span>
                </a>
                <a href="{{ route('admin.users.live-banned') }}" class="submenu-item {{ request()->routeIs('admin.users.live-banned*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Live Banned Users</span>
                </a>
            </div>
        </div>
        @endhasPermission

        <!-- Live Chat Users & 24/7 Support -->
        <a href="{{ route('admin.support.index') }}" class="menu-item {{ request()->routeIs('admin.support.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-headset" style="color: #ec4899;"></i>
                <span>Live Chat Users</span>
            </div>
            @if(isset($unreadUserSupportCount) && $unreadUserSupportCount > 0)
                <span class="badge bg-danger rounded-pill px-2" style="font-size: 11px;">{{ $unreadUserSupportCount }}</span>
            @endif
        </a>

        <!-- Payment Methods -->
        @hasPermission('payment_methods.view')
        <a href="{{ route('admin.payment-methods.index') }}" class="menu-item {{ request()->routeIs('admin.payment-methods.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-credit-card" style="color: #10b981;"></i>
                <span>Payment Methods</span>
            </div>
        </a>
        @endhasPermission

        <!-- Currency Management -->
        <a href="{{ route('admin.currencies.index') }}" class="menu-item {{ request()->routeIs('admin.currencies.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-dollar-sign" style="color: #7c3aed;"></i>
                <span>Currency</span>
            </div>
        </a>

        <!-- R-Coin Earnings & Monetization Rules -->
        <a href="{{ route('admin.monetization-rules.index') }}" class="menu-item {{ request()->routeIs('admin.monetization-rules.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-gem" style="color: #ec4899;"></i>
                <span>R-Coin Monetization</span>
            </div>
        </a>

        <!-- Live Gift Ticker System -->
        <a href="{{ route('admin.gift-ticker.index') }}" class="menu-item {{ request()->routeIs('admin.gift-ticker.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: #f59e0b;"></i>
                <span>Live Gift Ticker</span>
            </div>
            <span class="badge bg-danger rounded-pill" style="font-size: 10px;">LIVE</span>
        </a>

        <!-- Games Center -->
        <a href="{{ route('admin.games.index') }}" class="menu-item {{ request()->routeIs('admin.games.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-gamepad" style="color: #f59e0b;"></i>
                <span>Games Center</span>
            </div>
            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10px;">{{ \App\Models\PlatformGame::count() }}</span>
        </a>

        <!-- Ludo Multiplayer Control Center -->
        <a href="{{ route('admin.ludo.index') }}" class="menu-item {{ request()->routeIs('admin.ludo.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-dice" style="color: #ef4444;"></i>
                <span>Ludo Multiplayer</span>
            </div>
            <span class="badge bg-danger rounded-pill" style="font-size: 10px;">LIVE</span>
        </a>

        <!-- Carrom & Interactive Live Games -->
        <a href="{{ route('admin.interactive-games.index') }}" class="menu-item {{ request()->routeIs('admin.interactive-games.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-bullseye" style="color: #f5b830;"></i>
                <span>Carrom Live Games</span>
            </div>
            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10px;">2v2</span>
        </a>

        <!-- 8 Ball Pool 3D/2D -->
        <a href="{{ route('admin.8ball.index') }}" class="menu-item {{ request()->routeIs('admin.8ball.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-circle-dot" style="color: #38bdf8;"></i>
                <span>8 Ball Pool</span>
            </div>
            <span class="badge bg-info text-dark rounded-pill" style="font-size: 10px;">3D</span>
        </a>

        <!-- 4 Colors (UNO) -->
        <a href="{{ route('admin.uno.index') }}" class="menu-item {{ request()->routeIs('admin.uno.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-clone" style="color: #22c55e;"></i>
                <span>4 Colors (UNO)</span>
            </div>
            <span class="badge bg-success rounded-pill" style="font-size: 10px;">UNO</span>
        </a>

        <!-- Domino Block -->
        <a href="{{ route('admin.domino.index') }}" class="menu-item {{ request()->routeIs('admin.domino.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-dice-six" style="color: #d97706;"></i>
                <span>Domino Block</span>
            </div>
            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10px;">NEW</span>
        </a>

        <!-- Master Chess -->
        <a href="{{ route('admin.chess.index') }}" class="menu-item {{ request()->routeIs('admin.chess.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-chess-king" style="color: #eab308;"></i>
                <span>Master Chess</span>
            </div>
            <span class="badge bg-dark text-warning border border-warning rounded-pill" style="font-size: 10px;">LIVE</span>
        </a>

        <!-- Snakes and Ladders -->
        <a href="{{ route('admin.snakes.index') }}" class="menu-item {{ request()->routeIs('admin.snakes.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-staff-snake" style="color: #22c55e;"></i>
                <span>Snakes &amp; Ladders</span>
            </div>
            <span class="badge bg-success rounded-pill" style="font-size: 10px;">6P</span>
        </a>

        <!-- Play Tic Tac Toe -->
        <a href="{{ route('admin.tictactoe.index') }}" class="menu-item {{ request()->routeIs('admin.tictactoe.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-hashtag" style="color: #38bdf8;"></i>
                <span>Tic Tac Toe</span>
            </div>
            <span class="badge bg-primary rounded-pill" style="font-size: 10px;">NEW</span>
        </a>

        <!-- Tail Wind 3D Racing -->
        <a href="{{ route('admin.racing.index') }}" class="menu-item {{ request()->routeIs('admin.racing.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-flag-checkered" style="color: #facc15;"></i>
                <span>Tail Wind Racing</span>
            </div>
            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10px;">3D</span>
        </a>

        <!-- Live Gaming Integration Center -->
        <a href="{{ route('admin.live-gaming.index') }}" class="menu-item {{ request()->routeIs('admin.live-gaming.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-headset" style="color: #a855f7;"></i>
                <span>Live Gaming Hub</span>
            </div>
            <span class="badge bg-primary rounded-pill" style="font-size: 10px;">RTC</span>
        </a>

        <!-- Coin Seller List -->
        <a href="{{ route('admin.coin-sellers.index') }}" class="menu-item {{ request()->routeIs('admin.coin-sellers.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-coins" style="color: #0ea5e9;"></i>
                <span>Coin Seller</span>
            </div>
        </a>

        <!-- Resellers Management (New) -->
        <div class="menu-item-group {{ request()->routeIs('admin.resellers.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.resellers.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-store" style="color: #f59e0b;"></i>
                    <span>Resellers</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if(($pendingResellerDepCount + $pendingResellerWithCount) > 0)
                        <span class="badge bg-danger rounded-pill" style="font-size: 10px; padding: 2px 6px;">{{ $pendingResellerDepCount + $pendingResellerWithCount }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.resellers.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.resellers.index') }}" class="submenu-item {{ request()->routeIs('admin.resellers.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>All Resellers</span>
                </a>
                <a href="{{ route('admin.resellers.create') }}" class="submenu-item {{ request()->routeIs('admin.resellers.create') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>+ Add New Reseller</span>
                </a>
                <a href="{{ route('admin.resellers.chat') }}" class="submenu-item {{ request()->routeIs('admin.resellers.chat*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Reseller Live Chat</span>
                </a>
                <a href="{{ route('admin.resellers.transfers') }}" class="submenu-item {{ request()->routeIs('admin.resellers.transfers') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Transfer Ledger</span>
                </a>
                <a href="{{ route('admin.resellers.deposits') }}" class="submenu-item {{ request()->routeIs('admin.resellers.deposits*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Coin Refills</span>
                    @if($pendingResellerDepCount > 0)
                        <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $pendingResellerDepCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.resellers.withdrawals') }}" class="submenu-item {{ request()->routeIs('admin.resellers.withdrawals*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Withdrawals</span>
                    @if($pendingResellerWithCount > 0)
                        <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $pendingResellerWithCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.resellers.settings') }}" class="submenu-item {{ request()->routeIs('admin.resellers.settings*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Reseller Settings</span>
                </a>
            </div>
        </div>

        <!-- Host & Agency Management (Dual Host System) -->
        <div class="menu-item-group {{ request()->routeIs('admin.host-agency.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.host-agency.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-crown" style="color: #8b5cf6;"></i>
                    <span>Host &amp; Agency</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if(($pendingHostAppsCount + $pendingAgencyAppsCount + $pendingHAWithdrawalsCount) > 0)
                        <span class="badge bg-danger rounded-pill" style="font-size: 10px; padding: 2px 6px;">{{ $pendingHostAppsCount + $pendingAgencyAppsCount + $pendingHAWithdrawalsCount }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.host-agency.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.host-agency.dashboard') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.dashboard') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Overview Dashboard</span>
                </a>
                <a href="{{ route('agency.dashboard') }}" class="submenu-item">
                    <span class="submenu-bullet"></span><span>Agency Portal <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:10px;"></i></span>
                </a>
                <a href="{{ route('admin.host-agency.hosts', ['type' => 'all']) }}" class="submenu-item {{ request()->routeIs('admin.host-agency.hosts') && request('type', 'all') === 'all' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>All Hosts</span>
                </a>
                <a href="{{ route('admin.host-agency.hosts', ['type' => 'agency']) }}" class="submenu-item {{ request()->routeIs('admin.host-agency.hosts') && request('type') === 'agency' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Agency Hosts</span>
                </a>
                <a href="{{ route('admin.host-agency.hosts', ['type' => 'independent']) }}" class="submenu-item {{ request()->routeIs('admin.host-agency.hosts') && request('type') === 'independent' ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Independent Hosts</span>
                </a>
                <a href="{{ route('admin.host-agency.host-applications') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.host-applications*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Applications</span>
                    @if($pendingHostAppsCount > 0)<span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px;">{{ $pendingHostAppsCount }}</span>@endif
                </a>
                <a href="{{ route('admin.host-agency.agencies') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.agencies*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Agency Management</span>
                </a>
                <a href="{{ route('admin.host-agency.agency-applications') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.agency-applications*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Agency Applications</span>
                    @if($pendingAgencyAppsCount > 0)<span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px;">{{ $pendingAgencyAppsCount }}</span>@endif
                </a>
                <a href="{{ route('admin.host-agency.transfers') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.transfers*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Transfers</span>
                </a>
                <a href="{{ route('admin.host-agency.earnings') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.earnings*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host &amp; Agency Earnings</span>
                </a>
                <a href="{{ route('admin.host-agency.commissions') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.commissions*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Commission Settings</span>
                </a>
                <a href="{{ route('admin.host-agency.bonuses') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.bonuses*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Salary &amp; Bonus</span>
                </a>
                <a href="{{ route('admin.host-agency.withdrawals') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.withdrawals*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Withdrawals</span>
                    @if($pendingHAWithdrawalsCount > 0)<span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px;">{{ $pendingHAWithdrawalsCount }}</span>@endif
                </a>
                <a href="{{ route('admin.host-agency.attendance') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.attendance*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Attendance</span>
                </a>
                <a href="{{ route('admin.host-agency.agreements') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.agreements*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Agreements</span>
                </a>
                <a href="{{ route('admin.host-agency.audit-logs') }}" class="submenu-item {{ request()->routeIs('admin.host-agency.audit-logs*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Fraud &amp; Activity Logs</span>
                </a>
            </div>
        </div>

        <!-- Coin Packages / Gems Store -->
        @hasPermission('coin_packages.view')
        <a href="{{ route('admin.coin-packages.index') }}" class="menu-item {{ request()->routeIs('admin.coin-packages.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-gem" style="color: #ec4899;"></i>
                <span>Coin Packages</span>
            </div>
        </a>
        @endhasPermission

        <!-- Gifts & Rewards System (Category, Gift, Gift Transactions, Broadcast Gift) -->
        @hasPermission('gifts.view')
        <div class="menu-item-group {{ request()->routeIs('admin.gifts.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.gifts.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-gift" style="color: #f43f5e;"></i>
                    <span>Gift</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if($activeGiftsTotal > 0)
                        <span class="badge bg-pink-subtle text-pink rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(244,63,94,0.15); color: #f43f5e;">{{ $activeGiftsTotal }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.gifts.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.gifts.categories') }}" class="submenu-item {{ request()->routeIs('admin.gifts.categories*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Category</span>
                </a>
                <a href="{{ route('admin.gifts.index') }}" class="submenu-item {{ request()->routeIs('admin.gifts.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Gift</span>
                </a>
                <a href="{{ route('admin.gifts.transactions') }}" class="submenu-item {{ request()->routeIs('admin.gifts.transactions') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Gift Transactions</span>
                </a>
                <a href="{{ route('admin.gifts.broadcast') }}" class="submenu-item {{ request()->routeIs('admin.gifts.broadcast') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Broadcast Gift</span>
                </a>
            </div>
        </div>
        @endhasPermission

        <!-- Store (Ride, Theme, Frame) -->
        <div class="menu-item-group {{ request()->routeIs('admin.store.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.store.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-bag-shopping" style="color: #ec4899;"></i>
                    <span>Store</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.store.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.store.rides') }}" class="submenu-item {{ request()->routeIs('admin.store.rides') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Ride</span>
                </a>
                <a href="{{ route('admin.store.themes') }}" class="submenu-item {{ request()->routeIs('admin.store.themes') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Theme</span>
                </a>
                <a href="{{ route('admin.store.frames') }}" class="submenu-item {{ request()->routeIs('admin.store.frames') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Frame</span>
                </a>
            </div>
        </div>

        <!-- Reactions -->
        <a href="{{ route('admin.reactions.index') }}" class="menu-item {{ request()->routeIs('admin.reactions.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-regular fa-face-smile" style="color: #f59e0b;"></i>
                <span>Reactions</span>
            </div>
        </a>

        <!-- Suggested Messages -->
        <a href="{{ route('admin.suggested-messages.index') }}" class="menu-item {{ request()->routeIs('admin.suggested-messages.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-regular fa-comment-dots" style="color: #06b6d4;"></i>
                <span>Suggested Messages</span>
            </div>
        </a>

        <!-- Social Media (Posts & Shorts) -->
        <div class="menu-item-group {{ request()->routeIs('admin.social.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.social.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-brands fa-instagram" style="color: #e11d48;"></i>
                    <span>Social Media</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.social.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.social.posts') }}" class="submenu-item {{ request()->routeIs('admin.social.posts') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Posts</span>
                </a>
                <a href="{{ route('admin.social.shorts') }}" class="submenu-item {{ request()->routeIs('admin.social.shorts') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Shorts</span>
                </a>
            </div>
        </div>

        <!-- Fake Live Stream -->
        <a href="{{ route('admin.fake-live.index') }}" class="menu-item {{ request()->routeIs('admin.fake-live.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-podcast" style="color: #8b5cf6;"></i>
                <span>Fake Live Stream</span>
            </div>
        </a>

        <!-- Flagged Content (AI Moderation) -->
        <a href="{{ route('admin.flagged-content.index') }}" class="menu-item {{ request()->routeIs('admin.flagged-content.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-flag" style="color: #ef4444;"></i>
                <span>Flagged Content</span>
            </div>
        </a>

        <!-- Host Management (Hosts, Host Documents, Host Levels) -->
        <div class="menu-item-group {{ request()->routeIs('admin.hosts-manage.*') || request()->routeIs('admin.host-documents.*') || request()->routeIs('admin.host-levels.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-star" style="color: #f43f5e;"></i>
                    <span>Host Setup</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.hosts-manage.*') || request()->routeIs('admin.host-documents.*') || request()->routeIs('admin.host-levels.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.hosts-manage.index') }}" class="submenu-item {{ request()->routeIs('admin.hosts-manage.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host List</span>
                </a>
                <a href="{{ route('admin.host-documents.index') }}" class="submenu-item {{ request()->routeIs('admin.host-documents.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Document</span>
                </a>
                <a href="{{ route('admin.host-levels.index') }}" class="submenu-item {{ request()->routeIs('admin.host-levels.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span><span>Host Level</span>
                </a>
            </div>
        </div>

        <!-- History & Monetization (Live Stream History, Coin History, Coin Plans, Withdraw Manage) -->
        <a href="{{ route('admin.live-stream-history.index') }}" class="menu-item {{ request()->routeIs('admin.live-stream-history.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-clock-rotate-left" style="color: #ec4899;"></i>
                <span>Live Stream History</span>
            </div>
        </a>
        <a href="{{ route('admin.coin-history.index') }}" class="menu-item {{ request()->routeIs('admin.coin-history.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-coins" style="color: #f59e0b;"></i>
                <span>Coin History</span>
            </div>
        </a>
        <a href="{{ route('admin.coin-plans.index') }}" class="menu-item {{ request()->routeIs('admin.coin-plans.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-layer-group" style="color: #10b981;"></i>
                <span>Coin Plans</span>
            </div>
        </a>
        <a href="{{ route('admin.app-languages.index') }}" class="menu-item {{ request()->routeIs('admin.app-languages.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-language" style="color: #ec4899;"></i>
                <span>App Language</span>
            </div>
        </a>
        <a href="{{ route('admin.report-manage.index') }}" class="menu-item {{ request()->routeIs('admin.report-manage.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-file-shield" style="color: #ef4444;"></i>
                <span>Report Management</span>
            </div>
        </a>
        <a href="{{ route('admin.report-reasons.index') }}" class="menu-item {{ request()->routeIs('admin.report-reasons.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-list-ul" style="color: #f59e0b;"></i>
                <span>Report Reasons</span>
            </div>
        </a>
        <a href="{{ route('admin.help-center.index') }}" class="menu-item {{ request()->routeIs('admin.help-center.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-regular fa-circle-question" style="color: #06b6d4;"></i>
                <span>Help Center</span>
            </div>
        </a>

        <!-- My Bag (আমার ব্যাগ) Items & Backpack System -->
        @hasPermission('bag_items.view')
        <div class="menu-item-group {{ request()->routeIs('admin.my-bag.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.my-bag.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-bag-shopping" style="color: #a855f7;"></i>
                    <span>My Bag Items</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if($activeBagItemsCount > 0)
                        <span class="badge rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(168,85,247,0.15); color: #a855f7;">{{ $activeBagItemsCount }} Items</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.my-bag.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.my-bag.index') }}" class="submenu-item {{ request()->routeIs('admin.my-bag.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>All Bag Items (6 Tabs)</span>
                </a>
                <a href="{{ route('admin.my-bag.inventory') }}" class="submenu-item {{ request()->routeIs('admin.my-bag.inventory') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>User Backpack Ledger</span>
                </a>
            </div>
        </div>
        @endhasPermission

        <!-- Unified Spend Less & VIP Cards (Monthly & Weekly Cards) -->
        @hasPermission('vip_cards.view')
        <div class="menu-item-group {{ (request()->routeIs('admin.vip-cards.*') || request()->routeIs('admin.spend-less-cards.*')) ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ (request()->routeIs('admin.vip-cards.*') || request()->routeIs('admin.spend-less-cards.*')) ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-crown" style="color: #f59e0b;"></i>
                    <span>Spend Less & VIP Cards</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if($activeVipCardsCount > 0)
                        <span class="badge bg-warning-subtle text-warning rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(245,158,11,0.15); color: #f59e0b;">{{ $activeVipCardsCount }} Cards</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ (request()->routeIs('admin.vip-cards.*') || request()->routeIs('admin.spend-less-cards.*')) ? 'display: block;' : '' }}">
                <a href="{{ route('admin.vip-cards.index') }}" class="submenu-item {{ request()->routeIs('admin.vip-cards.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Monthly & Weekly Cards</span>
                </a>
                <a href="{{ route('admin.vip-cards.subscriptions') }}" class="submenu-item {{ request()->routeIs('admin.vip-cards.subscriptions') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>User Subscriptions</span>
                </a>
            </div>
        </div>
        @endhasPermission

        <!-- 7-Day Check-in & Claim Daily Rewards -->
        <a href="{{ route('admin.daily-rewards.index') }}" class="menu-item {{ request()->routeIs('admin.daily-rewards.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-calendar-check" style="color: #10b981;"></i>
                <span>Daily Claim Rewards</span>
            </div>
            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(16,185,129,0.15); color: #10b981;">7 Days</span>
        </a>

        <!-- Worldwide Countries Control (ON/OFF Switchboard — Live AJAX) -->
        <a href="{{ route('admin.countries.index') }}" class="menu-item {{ request()->routeIs('admin.countries.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-earth-asia" style="color: #0ea5e9;"></i>
                <span>Countries Control</span>
            </div>
            <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(14,165,233,0.16); color: #0ea5e9;">AJAX</span>
        </a>

        <!-- Relationship Goals -->
        <a href="{{ route('admin.relationship-goals.index') }}" class="menu-item {{ request()->routeIs('admin.relationship-goals.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-heart" style="color: #ff4d6d;"></i>
                <span>Relationship Goals</span>
            </div>
        </a>

        <!-- User Honor & Social Management Hub (AJAX) -->
        <a href="{{ route('admin.honor-social.index') }}" class="menu-item {{ request()->routeIs('admin.honor-social.*') && request()->query('tab') !== 'card-bgs' ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-trophy" style="color: #f59e0b;"></i>
                <span>Honor & Social Hub</span>
            </div>
            <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(245,158,11,0.16); color: #f59e0b;">AJAX</span>
        </a>

        <!-- Direct Shortcut: Profile Card Backgrounds & 3D Icons (6 Slots — AJAX) -->
        <a href="{{ route('admin.honor-social.index', ['tab' => 'card-bgs']) }}" class="menu-item {{ request()->routeIs('admin.honor-social.*') && request()->query('tab') === 'card-bgs' ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-image" style="color: #a855f7;"></i>
                <span>Profile Card BG &amp; Icons</span>
            </div>
            <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(168,85,247,0.18); color: #c084fc;">6 Slots</span>
        </a>

        <!-- App Colors & Live Preview Studio (AJAX) -->
        <a href="{{ route('admin.app-theme-colors.index') }}" class="menu-item {{ request()->routeIs('admin.app-theme-colors.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-palette" style="color: #ec4899;"></i>
                <span>App Colors &amp; Preview</span>
            </div>
            <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(236,72,153,0.18); color: #ec4899;">AJAX</span>
        </a>

        <!-- All Buttons — Custom App Icons (AJAX) -->
        <a href="{{ route('admin.all-buttons.index') }}" class="menu-item {{ request()->routeIs('admin.all-buttons.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-sliders" style="color: #06b6d4;"></i>
                <span>All Buttons</span>
            </div>
            <span class="badge rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(6,182,212,0.18); color: #06b6d4;">13 Icons</span>
        </a>

        <!-- Beauty Camera & AR Effects -->
        <a href="{{ route('admin.beauty.index') }}" class="menu-item {{ request()->routeIs('admin.beauty.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: #ec4899;"></i>
                <span>Beauty Camera & AR</span>
            </div>
        </a>

        <!-- Level Badges & Profile Avatar Bases -->
        @hasPermission('level_badges.view')
        <a href="{{ route('admin.profile-bases.index') }}" class="menu-item {{ request()->routeIs('admin.profile-bases.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-certificate" style="color: #f59e0b;"></i>
                <span>Level Badges & Frames</span>
            </div>
            @if($activeBasesTotal > 0)
                <span class="badge bg-amber-subtle text-amber rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(245,158,11,0.15); color: #f59e0b;">{{ $activeBasesTotal }} Tiers</span>
            @endif
        </a>
        @endhasPermission

        <!-- Period Rank Badges (Daily, Weekly, Monthly) -->
        <a href="{{ route('admin.rank-badges.index') }}" class="menu-item {{ request()->routeIs('admin.rank-badges.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-award" style="color: #f59e0b;"></i>
                <span>Rank Badges & Frames</span>
            </div>
            @if(isset($activePeriodBadgesCount) && $activePeriodBadgesCount > 0)
                <span class="badge rounded-pill" style="font-size: 11px; padding: 2px 7px; background: rgba(245,158,11,0.15); color: #f59e0b;">{{ $activePeriodBadgesCount }} Badges</span>
            @endif
        </a>

        <!-- Customer Profile Icons (কাস্টমার প্রোফাইল আইকন ও ছবি সেটিং) -->
        <a href="{{ route('admin.customer-profile-icons.index') }}" class="menu-item {{ request()->routeIs('admin.customer-profile-icons.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-icons" style="color: #ec4899;"></i>
                <span>Customer Profile Icons</span>
            </div>
            <span class="badge bg-pink-subtle text-pink rounded-pill" style="font-size: 10px; padding: 2px 7px; background: rgba(236,72,153,0.15); color: #ec4899;">10 Icons</span>
        </a>

        <!-- Deposit Requests -->
        @hasPermission('deposits.view')
        <a href="{{ route('admin.deposits.index') }}" class="menu-item {{ request()->routeIs('admin.deposits.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-money-bill-transfer" style="color: #f59e0b;"></i>
                <span>Deposit Requests</span>
            </div>
            @if($pendingDepCount > 0)
                <span class="badge bg-danger rounded-pill" style="font-size: 11px; padding: 2px 7px;">{{ $pendingDepCount }}</span>
            @endif
        </a>
        @endhasPermission

        <!-- Withdraw (User & Seller Withdrawal Management) -->
        @hasPermission('withdrawals.view')
        @php
            $isWithdrawMenuOpen = request()->routeIs('admin.withdrawals.*') || request()->routeIs('admin.resellers.withdrawals*');
            $totalPendingWithdraws = ($pendingWithCount ?? 0) + ($pendingResellerWithCount ?? 0);
        @endphp
        <div class="menu-item-group {{ $isWithdrawMenuOpen ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ $isWithdrawMenuOpen ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-money-bill-transfer" style="color: #10b981;"></i>
                    <span>Withdraw</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if($totalPendingWithdraws > 0)
                        <span class="badge bg-danger rounded-pill" style="font-size: 11px; padding: 2px 7px;">{{ $totalPendingWithdraws }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ $isWithdrawMenuOpen ? 'display: block;' : '' }}">
                <a href="{{ route('admin.withdrawals.index') }}" class="submenu-item {{ request()->routeIs('admin.withdrawals.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>User Withdraw Request</span>
                    @if(($pendingWithCount ?? 0) > 0)
                        <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $pendingWithCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.resellers.withdrawals') }}" class="submenu-item {{ request()->routeIs('admin.resellers.withdrawals*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Seller Withdraw</span>
                    @if(($pendingResellerWithCount ?? 0) > 0)
                        <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $pendingResellerWithCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.withdrawals.settings') }}" class="submenu-item {{ request()->routeIs('admin.withdrawals.settings*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Withdraw Commission Setup</span>
                </a>
            </div>
        </div>
        @endhasPermission

        <!-- KYC Identity Verification -->
        @hasPermission('kyc.view')
        <a href="{{ route('admin.kyc.index') }}" class="menu-item {{ request()->routeIs('admin.kyc.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-id-card" style="color: #06b6d4;"></i>
                <span>KYC Verification</span>
            </div>
            @if($pendingKycCount > 0)
                <span class="badge bg-danger rounded-pill" style="font-size: 11px; padding: 2px 7px;">{{ $pendingKycCount }}</span>
            @endif
        </a>
        @endhasPermission

        <!-- Child Safety & In-App Safety Reports (CSAE/CSAM Compliance) -->
        <a href="{{ route('admin.safety-reports.index') }}" class="menu-item {{ request()->routeIs('admin.safety-reports.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-shield-halved" style="color: #dc2626;"></i>
                <span>Safety Reports</span>
            </div>
            @if($pendingSafetyReportsCount > 0)
                <span class="badge bg-danger rounded-pill" style="font-size: 11px; padding: 2px 7px;">{{ $pendingSafetyReportsCount }}</span>
            @endif
        </a>

        <!-- User & In-Chat Reports Moderation -->
        @hasPermission('reports.view')
        <a href="{{ route('admin.reports.index') }}" class="menu-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
            <div class="menu-item-left">
                <i class="fa-solid fa-triangle-exclamation" style="color: #ef4444;"></i>
                <span>User Reports</span>
            </div>
            @if($pendingReportsCount > 0)
                <span class="badge bg-danger rounded-pill" style="font-size: 11px; padding: 2px 7px;">{{ $pendingReportsCount }}</span>
            @endif
        </a>
        @endhasPermission

        <!-- Random Match & Offline User Activation -->
        <a href="{{ route('admin.random-match.index') }}" class="menu-item {{ request()->routeIs('admin.random-match.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-shuffle" style="color: #ec4899;"></i>
                <span>Random Match</span>
            </div>
            <span class="badge bg-success ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">New</span>
        </a>

        <!-- Audio & Video Calling Sessions & Revenue -->
        @canAnyPermission(['calls.view', 'call_revenue.view', 'calls.settings', 'call_revenue.settings'])
        <div class="menu-item-group {{ request()->routeIs('admin.calls.*', 'admin.promotional-calls.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.calls.*', 'admin.promotional-calls.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-video" style="color: #ec4899;"></i>
                    <span>Call & Revenue</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.calls.*', 'admin.promotional-calls.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.calls.index') }}" class="submenu-item {{ request()->routeIs('admin.calls.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Call Sessions Log</span>
                </a>
                <a href="{{ route('admin.calls.monitoring') }}" class="submenu-item {{ request()->routeIs('admin.calls.monitoring*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Video Call Monitoring</span>
                    <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">Live</span>
                </a>
                <a href="{{ route('admin.calls.settings') }}" class="submenu-item {{ request()->routeIs('admin.calls.settings*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Call & Ringtone Settings</span>
                </a>
                <a href="{{ route('admin.promotional-calls.index') }}" class="submenu-item {{ request()->routeIs('admin.promotional-calls.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Promotional Calling</span>
                    <span class="badge bg-success ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">Smart</span>
                </a>
            </div>
        </div>
        @endcanAnyPermission

        <!-- Live Streaming Broadcasts & Multi-Guest Rooms -->
        <div class="menu-item-group {{ request()->routeIs('admin.live-streams.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.live-streams.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-tower-broadcast" style="color: #ef4444;"></i>
                    <span>Live Streaming</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @if($activeLiveStreamsCount > 0)
                        <span class="badge bg-danger rounded-pill" style="font-size: 10px; padding: 2px 6px; animation: pulse 2s infinite;">{{ $activeLiveStreamsCount }} Live</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.live-streams.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.live-streams.index') }}" class="submenu-item {{ request()->routeIs('admin.live-streams.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>All Live Streams</span>
                    @if($activeLiveStreamsCount > 0)
                        <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $activeLiveStreamsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.calls.monitoring') }}" class="submenu-item {{ request()->routeIs('admin.calls.monitoring') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>1-on-1 Call Video Records</span>
                    <span class="badge bg-danger ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">Monitoring</span>
                </a>
                <a href="{{ route('admin.live-streams.gift-transactions') }}" class="submenu-item {{ request()->routeIs('admin.live-streams.gift-transactions') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Gift Transactions Log</span>
                </a>
                <a href="{{ route('admin.settings.streaming.index') }}" class="submenu-item {{ request()->routeIs('admin.settings.streaming.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Streaming Driver Engine</span>
                </a>
            </div>
        </div>

        <!-- Party Rooms (Voice & Video Multi-Guest Stage) -->
        <div class="menu-item-group {{ request()->routeIs('admin.party-rooms.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.party-rooms.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-microphone-lines" style="color: #6366f1;"></i>
                    <span>Party Rooms (লাইভ স্টেজ)</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    @php
                        $activePartyRoomsCount = 0;
                        try { $activePartyRoomsCount = \App\Models\PartyRoom::where('status', 'active')->count(); } catch (\Throwable $e) {}
                    @endphp
                    @if($activePartyRoomsCount > 0)
                        <span class="badge bg-success rounded-pill" style="font-size: 10px; padding: 2px 6px;">{{ $activePartyRoomsCount }} Live</span>
                    @endif
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.party-rooms.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.party-rooms.index') }}" class="submenu-item {{ request()->routeIs('admin.party-rooms.index') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>All Party Rooms (সকল রুম)</span>
                </a>
                <a href="{{ route('admin.party-rooms.live-preview') }}" class="submenu-item {{ request()->routeIs('admin.party-rooms.show') || request()->routeIs('admin.party-rooms.live-preview') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Live Stage Preview (লাইভ স্টেজ ডিজাইন)</span>
                    <span class="badge bg-primary ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">Preview</span>
                </a>
                <a href="{{ route('admin.party-rooms.settings') }}" class="submenu-item {{ request()->routeIs('admin.party-rooms.settings') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Room & 50/50 Split Settings</span>
                </a>
            </div>
        </div>

        <!-- Coin Transactions -->
        @hasPermission('transactions.view')
        <a href="{{ route('admin.transactions.index') }}" class="menu-item {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-coins" style="color: #8b5cf6;"></i>
                <span>Coin Ledger</span>
            </div>
        </a>
        @endhasPermission

        <!-- Content & Facebook Ads Marketing Section -->
        @canAnyPermission(['facebook_content.view', 'facebook_content.pixels', 'facebook_content.analytics'])
        <div class="menu-category-title">Content</div>

        @hasPermission('settings.view')
        <a href="{{ route('admin.settings.index') }}#legal" class="menu-item" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-file-lines" style="color: #64748b;"></i>
                <span>Pages</span>
            </div>
        </a>
        @endhasPermission

        @php
            $activeFbPagesCount = 0;
            try { $activeFbPagesCount = \App\Models\FacebookLandingPage::where('status', 'active')->count(); } catch (\Throwable $e) {}
        @endphp
        <div class="menu-item-group {{ request()->routeIs('admin.facebook-content.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.facebook-content.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-brands fa-facebook" style="color: #1877f2;"></i>
                    <span>Facebook Content</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span class="badge bg-primary rounded-pill" style="font-size: 10px; padding: 2px 6px;">New</span>
                    <i class="fa-solid fa-chevron-right menu-arrow"></i>
                </div>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.facebook-content.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.facebook-content.landing-pages.index') }}" class="submenu-item {{ request()->routeIs('admin.facebook-content.landing-pages.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Landing Pages</span>
                    @if($activeFbPagesCount > 0)
                        <span class="badge bg-success-subtle text-success ms-auto rounded-pill" style="font-size: 10px; padding: 1px 6px;">{{ $activeFbPagesCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.facebook-content.pixels.index') }}" class="submenu-item {{ request()->routeIs('admin.facebook-content.pixels.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Pixel Settings</span>
                </a>
                <a href="{{ route('admin.facebook-content.events.index') }}" class="submenu-item {{ request()->routeIs('admin.facebook-content.events.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Tracking Events</span>
                </a>
                <a href="{{ route('admin.facebook-content.analytics.index') }}" class="submenu-item {{ request()->routeIs('admin.facebook-content.analytics.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Analytics & Reports</span>
                </a>
            </div>
        </div>
        @endcanAnyPermission

        <!-- Staff & RBAC Management Section -->
        @canAnyPermission(['staff.view', 'roles.view', 'activity_logs.view', 'login_history.view'])
        <div class="menu-category-title">Administration</div>

        <div class="menu-item-group {{ request()->routeIs('admin.staff.*') || request()->routeIs('admin.roles.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.staff.*') || request()->routeIs('admin.roles.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-user-shield" style="color: #3b82f6;"></i>
                    <span>Staff & Roles</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.staff.*') || request()->routeIs('admin.roles.*') ? 'display: block;' : '' }}">
                @hasPermission('staff.view')
                <a href="{{ route('admin.staff.index') }}" class="submenu-item {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Staff Members</span>
                </a>
                @endhasPermission
                @hasPermission('roles.view')
                <a href="{{ route('admin.roles.index') }}" class="submenu-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Roles & Permissions</span>
                </a>
                @endhasPermission
            </div>
        </div>

        @hasPermission('activity_logs.view')
        <a href="{{ route('admin.activity-logs.index') }}" class="menu-item {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-clock-rotate-left" style="color: #6366f1;"></i>
                <span>Activity Audit Logs</span>
            </div>
        </a>
        @endhasPermission

        @hasPermission('login_history.view')
        <a href="{{ route('admin.login-history.index') }}" class="menu-item {{ request()->routeIs('admin.login-history.*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-right-to-bracket" style="color: #0ea5e9;"></i>
                <span>Login History</span>
            </div>
        </a>
        @endhasPermission
        @endcanAnyPermission

        <!-- Firebase & Push Notifications Management -->
        <div class="menu-category-title">Push & Notifications</div>
        <div class="menu-item-group {{ request()->routeIs('admin.firebase.*') ? 'active open' : '' }}">
            <button type="button" class="menu-item menu-dropdown-toggle {{ request()->routeIs('admin.firebase.*') ? 'active' : '' }}" style="margin-bottom: 4px; justify-content: space-between;">
                <div class="menu-item-left">
                    <i class="fa-solid fa-fire" style="color: #f59e0b;"></i>
                    <span>Firebase Push</span>
                </div>
                <i class="fa-solid fa-chevron-right menu-arrow"></i>
            </button>
            <div class="submenu" style="{{ request()->routeIs('admin.firebase.*') ? 'display: block;' : '' }}">
                <a href="{{ route('admin.firebase.apps.index') }}" class="submenu-item {{ request()->routeIs('admin.firebase.apps.*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Firebase Apps</span>
                </a>
                <a href="{{ route('admin.firebase.send') }}" class="submenu-item {{ request()->routeIs('admin.firebase.send') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Send Push Notification</span>
                </a>
                <a href="{{ route('admin.firebase.history') }}" class="submenu-item {{ request()->routeIs('admin.firebase.history*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Notification History</span>
                </a>
                <a href="{{ route('admin.firebase.users') }}" class="submenu-item {{ request()->routeIs('admin.firebase.users*') ? 'active' : '' }}">
                    <span class="submenu-bullet"></span>
                    <span>Users with FCM</span>
                </a>
            </div>
        </div>

        <!-- App Debugging & Diagnostics Mode -->
        @php
            $isDebugOn = (bool) \App\Models\AppSetting::get('debug_mode_enabled', '0');
        @endphp
        <a href="{{ route('admin.settings.debug') }}" class="menu-item {{ request()->routeIs('admin.settings.debug*') ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-bug" style="color: {{ $isDebugOn ? '#ef4444' : '#64748b' }};"></i>
                <span>App Debug & Logs</span>
            </div>
            @if($isDebugOn)
                <span class="badge bg-danger rounded-pill px-2" style="font-size: 10px; font-weight: 700; animation: pulse 2s infinite;">LIVE ON</span>
            @else
                <span class="badge bg-secondary rounded-pill px-2" style="font-size: 10px; opacity: 0.7;">OFF</span>
            @endif
        </a>

        <!-- App Branding & Settings -->
        @hasPermission('settings.view')
        <a href="{{ route('admin.settings.index') }}" class="menu-item {{ request()->routeIs('admin.settings.index') || (request()->routeIs('admin.settings.*') && !request()->routeIs('admin.settings.debug*')) ? 'active' : '' }}" style="margin-bottom: 4px;">
            <div class="menu-item-left">
                <i class="fa-solid fa-sliders" style="color: #06b6d4;"></i>
                <span>App Branding & Config</span>
            </div>
        </a>
        @endhasPermission
    </div>

    <script>
        (function() {
            try {
                const sidebar = document.currentScript.closest('.sidebar');
                if (sidebar) {
                    const activeElem = sidebar.querySelector('.submenu-item.active') || sidebar.querySelector('.menu-item.active:not(.menu-dropdown-toggle)') || sidebar.querySelector('.menu-item-group.active');
                    if (activeElem) {
                        requestAnimationFrame(function() {
                            activeElem.scrollIntoView({ block: 'center', inline: 'nearest' });
                        });
                    } else {
                        const saved = sessionStorage.getItem('admin_sidebar_scroll_pos');
                        if (saved) {
                            sidebar.scrollTop = parseInt(saved, 10);
                        }
                    }
                }
            } catch (e) {}
        })();
    </script>
</aside>
