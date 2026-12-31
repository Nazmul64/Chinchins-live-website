@extends('layouts.admin')

@section('title', 'Users & Coin Balance Management')

@section('content')
<div class="container-fluid px-0">
    <!-- Premium Header Banner -->
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none" style="font-size: 13px;">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold" style="font-size: 13px;">Users Management</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-users text-primary"></i>
                <span>Users & Coin Balance</span>
            </h1>
            <p class="page-subtitle">View and search registered users, manage account statuses, and manually credit/debit coin balances.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.deposits.index') }}" class="btn btn-outline-secondary" style="border-radius: 10px; font-weight: 600; font-size: 13px; padding: 10px 16px;">
                <i class="fa-solid fa-money-bill-transfer text-warning me-1"></i> View Deposits
            </a>
            <a href="{{ route('admin.transactions.index') }}" class="btn-ch-primary">
                <i class="fa-solid fa-receipt"></i> Coin Ledger
            </a>
        </div>
    </div>

    <!-- 4 Metric Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="premium-stat-card">
                <div class="stat-icon-box stat-icon-blue">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-title-label">Total Users</span>
                    <h3 class="stat-count-value">{{ number_format($stats['total_users']) }}</h3>
                    <span class="stat-badge-chip" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                        <i class="fa-solid fa-database"></i> Registered
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="premium-stat-card">
                <div class="stat-icon-box stat-icon-green">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-title-label">Active / Online</span>
                    <h3 class="stat-count-value" style="color: #10b981;">{{ number_format($stats['active_users']) }}</h3>
                    <span class="stat-badge-chip" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <span class="status-pulsing-dot"></span> Live in App
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="premium-stat-card">
                <div class="stat-icon-box stat-icon-gold">
                    <i class="fa-solid fa-coins"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-title-label">System Coins</span>
                    <h3 class="stat-count-value" style="color: #d97706;">{{ number_format($stats['total_coins']) }}</h3>
                    <span class="stat-badge-chip" style="background: rgba(245, 158, 11, 0.12); color: #d97706;">
                        <i class="fa-solid fa-coins"></i> Circulating
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="premium-stat-card">
                <div class="stat-icon-box stat-icon-purple">
                    <i class="fa-solid fa-badge-check"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-title-label">Verified Users</span>
                    <h3 class="stat-count-value" style="color: #8b5cf6;">{{ number_format($stats['verified_users']) }}</h3>
                    <span class="stat-badge-chip" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                        <i class="fa-solid fa-check-double"></i> Verified Profile
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="filter-card-wrapper">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-lg-4">
                <div class="search-pill-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" class="search-pill-input" placeholder="Search by name, phone number, Account ID..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <select name="status" class="custom-select-pill" onchange="this.form.submit()">
                    <option value="">Status: All</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active / Online</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive / Offline</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="free_caller" class="custom-select-pill" onchange="this.form.submit()">
                    <option value="">Calling: All Users</option>
                    <option value="1" {{ request('free_caller') === '1' ? 'selected' : '' }}>⭐ Free Hosts Only</option>
                    <option value="0" {{ request('free_caller') === '0' ? 'selected' : '' }}>Regular Users</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="sort" class="custom-select-pill" onchange="this.form.submit()">
                    <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Sort: Newest</option>
                    <option value="coins_high" {{ request('sort') == 'coins_high' ? 'selected' : '' }}>Sort: Most Coins</option>
                    <option value="coins_low" {{ request('sort') == 'coins_low' ? 'selected' : '' }}>Sort: Least Coins</option>
                </select>
            </div>
            <div class="col-6 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn-ch-primary w-100 justify-content-center">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'sort', 'gender', 'free_caller']))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-center" style="border-radius: 10px; width: 44px;" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Users Table Card -->
    <div class="premium-table-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 fw-bold" style="font-size: 16px; color: var(--text-primary);">
                    Registered Users Directory
                </h5>
                <span class="badge bg-primary rounded-pill px-2 py-1" style="font-size: 12px;">{{ $users->total() }}</span>
                @if(isset($stats['total_free_callers']) && $stats['total_free_callers'] > 0)
                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 11px; font-weight: 700;">
                        <i class="fa-solid fa-star text-dark me-1"></i> {{ $stats['total_free_callers'] }} Free Hosts
                    </span>
                @endif
            </div>
            <small class="text-muted">Showing {{ $users->firstItem() ?? 0 }}-{{ $users->lastItem() ?? 0 }} of {{ $users->total() }}</small>
        </div>
        <div class="table-responsive">
            <table class="premium-datatable">
                <thead>
                    <tr>
                        <th>User Profile</th>
                        <th>Account ID</th>
                        <th>Phone Number</th>
                        <th>Coin Balance</th>
                        <th>Calling Privilege</th>
                        <th>Camera Filters</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th style="text-align: right;">Quick Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="user-avatar-group">
                                    <div class="user-avatar-wrapper" style="width: 44px; height: 44px; position: relative; border-radius: 50%; overflow: hidden; background: #e2e8f0; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                        @php
                                            $avatarSrc = $user->avatar_url ?: ('https://ui-avatars.com/api/?name=' . urlencode($user->display_name) . '&background=3b82f6&color=fff');
                                        @endphp
                                        <img src="{{ $avatarSrc }}" 
                                             alt="{{ $user->display_name }}" 
                                             class="user-avatar-img"
                                             style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;"
                                             onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($user->display_name) }}&background=3b82f6&color=fff';">
                                        <span class="online-pulse-dot {{ $user->is_active ? 'online' : 'offline' }}"></span>
                                    </div>
                                    <div>
                                        <div class="user-name-title">
                                            <a href="{{ route('admin.users.show', $user->id) }}" class="text-decoration-none" style="color: var(--text-primary);">
                                                {{ $user->display_name }}
                                            </a>
                                            @if($user->is_verified)
                                                <i class="fa-solid fa-circle-check text-primary" title="Verified Streamer" style="font-size: 13px;"></i>
                                            @endif
                                            @if($user->is_locked)
                                                <span class="badge bg-danger px-2 py-0" style="font-size: 10px; font-weight: 700;">
                                                    <i class="fa-solid fa-ban me-1"></i> BLOCKED
                                                </span>
                                            @endif
                                            @if($user->is_free_caller)
                                                <span class="badge bg-warning text-dark px-2 py-0" style="font-size: 10px; font-weight: 700;" title="Free Caller: Can call with 0 balance">
                                                    <i class="fa-solid fa-star text-dark"></i> Free Host
                                                </span>
                                            @endif
                                            @php $lvlNum = (int) preg_replace('/\D+/', '', (string) $user->display_level) ?: 1; @endphp
                                            <button type="button"
                                                    id="userLevelBadge_{{ $user->id }}"
                                                    onclick="openAdjustLevelModal({{ $user->id }}, '{{ addslashes($user->display_name) }}', {{ $lvlNum }})"
                                                    class="badge bg-primary border-0"
                                                    style="font-size: 10px; font-weight: 700; cursor: pointer;"
                                                    title="Click to Edit User Level">
                                                {{ $user->display_level }} <i class="fa-solid fa-pen ms-1" style="font-size: 8px;"></i>
                                            </button>
                                        </div>
                                        <div class="user-sub-info">
                                            <i class="fa-solid fa-location-dot me-1 text-muted"></i>{{ $user->country ?: 'Bangladesh' }} &bull; {{ ucfirst($user->gender ?: 'User') }} &bull; {{ $user->age ? $user->age . ' yrs' : '24 yrs' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="copyable-chip" onclick="copyToClipboard('{{ $user->account_id }}', 'Account ID copied!')" title="Click to copy">
                                    <span>{{ $user->account_id ?: 'ID #' . $user->id }}</span>
                                    <i class="fa-regular fa-copy text-muted" style="font-size: 11px;"></i>
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold font-monospace" style="font-size: 13px; color: var(--text-primary);">
                                    {{ $user->phone ?: 'Not provided' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-1">
                                    <div class="coin-badge-3d" id="userCoinPill_{{ $user->id }}">
                                        <i class="fa-solid fa-coins coin-icon-glow"></i>
                                        <span class="coin-amount-text" id="userCoins_{{ $user->id }}">{{ number_format($user->coins) }}</span>
                                        <span class="coin-label-text">Coins</span>
                                    </div>
                                    <button type="button"
                                            class="btn btn-sm btn-success px-2 py-1 fw-bold"
                                            style="border-radius: 8px; font-size: 11px;"
                                            title="Add Coins (+)"
                                            onclick="openAdjustCoinModal({{ $user->id }}, '{{ addslashes($user->display_name) }}', Number(document.getElementById('userCoins_{{ $user->id }}').innerText.replace(/,/g, '')), '{{ addslashes($avatarSrc) }}', 'add')">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-danger px-2 py-1 fw-bold"
                                            style="border-radius: 8px; font-size: 11px;"
                                            title="Deduct / Minus Coins (-)"
                                            onclick="openAdjustCoinModal({{ $user->id }}, '{{ addslashes($user->display_name) }}', Number(document.getElementById('userCoins_{{ $user->id }}').innerText.replace(/,/g, '')), '{{ addslashes($avatarSrc) }}', 'deduct')">
                                        <i class="fa-solid fa-minus"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                @if($user->is_free_caller)
                                    <form action="{{ route('admin.users.toggle-free-caller', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="badge bg-warning text-dark border-0 p-2 text-decoration-none d-inline-flex align-items-center gap-1" style="border-radius: 8px; font-weight: 700; cursor: pointer;" title="Click to revoke Free Calling">
                                            <i class="fa-solid fa-star text-dark"></i> Free Host (0 Bal)
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.users.toggle-free-caller', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="badge bg-light text-muted border p-2 text-decoration-none d-inline-flex align-items-center gap-1" style="border-radius: 8px; font-weight: 600; cursor: pointer;" title="Click to make Free Host (can call with 0 coins)">
                                            <i class="fa-solid fa-video text-primary"></i> {{ $user->video_call_rate ?: 100 }} c/min
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                @php $hasFilterAccess = isset($cameraFilterEnabledIds[$user->id]); @endphp
                                <form action="{{ route('admin.users.toggle-camera-filter', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @if($hasFilterAccess)
                                        <button type="submit" class="badge border-0 p-2 text-white d-inline-flex align-items-center gap-1" style="background: linear-gradient(135deg, #ec4899, #8b5cf6); border-radius: 8px; font-weight: 700; cursor: pointer;" title="Click to Disable Camera Filter Access">
                                            <i class="fa-solid fa-wand-magic-sparkles"></i> Filter Verified ✓
                                        </button>
                                    @else
                                        <button type="submit" class="badge bg-light text-muted border p-2 d-inline-flex align-items-center gap-1" style="border-radius: 8px; font-weight: 600; cursor: pointer;" title="Click to Enable TikTok Camera Filters for this user">
                                            <i class="fa-solid fa-wand-magic-sparkles text-secondary"></i> Off (Enable)
                                        </button>
                                    @endif
                                </form>
                            </td>
                            <td>
                                <form action="{{ route('admin.users.toggle-status', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="status-pill-modern {{ $user->is_active ? 'active' : 'inactive' }}" style="border: none; cursor: pointer;" title="Click to toggle Online/Offline">
                                        <span class="status-pulsing-dot"></span>
                                        {{ $user->is_active ? 'Online' : 'Offline' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <span class="text-muted" style="font-size: 13px;">
                                    {{ $user->created_at ? $user->created_at->format('M d, Y') : '-' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="d-inline-flex gap-2">
                                    <!-- Block / Unblock Action -->
                                    @if($user->is_locked)
                                        <form action="{{ route('admin.users.toggle-lock', $user->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="btn btn-sm btn-danger" 
                                                    style="border-radius: 8px; padding: 6px 10px; font-size: 12px; font-weight: 700;" 
                                                    title="Click to Unblock User">
                                                <i class="fa-solid fa-lock-open me-1"></i> Unblock
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.users.toggle-lock', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Block this user? They will not be able to log in or use the app.');">
                                            @csrf
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger" 
                                                    style="border-radius: 8px; padding: 6px 10px; font-size: 12px; font-weight: 600;" 
                                                    title="Click to Block / Ban User">
                                                <i class="fa-solid fa-ban me-1"></i> Block
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Toggle Free Host -->
                                    <form action="{{ route('admin.users.toggle-free-caller', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" 
                                                class="btn btn-sm {{ $user->is_free_caller ? 'btn-warning' : 'btn-outline-secondary' }}" 
                                                style="border-radius: 8px; padding: 6px 10px; font-size: 12px; font-weight: 600;" 
                                                title="{{ $user->is_free_caller ? 'Revoke Free Calling' : 'Make Free Host (Can call with 0 balance)' }}">
                                            <i class="fa-solid fa-star {{ $user->is_free_caller ? 'text-dark' : 'text-warning' }}"></i>
                                            <span>{{ $user->is_free_caller ? 'Free Host' : 'Set Free' }}</span>
                                        </button>
                                    </form>

                                    <!-- Adjust Coins Button -->
                                    <button type="button" 
                                            class="btn-ch-gold" 
                                            title="Add / Deduct Coins" 
                                            onclick="openAdjustCoinModal('{{ $user->id }}', '{{ addslashes($user->display_name) }}', '{{ $user->coins }}', '{{ $user->avatar_url }}')">
                                        <i class="fa-solid fa-coins"></i>
                                        <span>Adjust</span>
                                    </button>

                                    <!-- View Details -->
                                    <a href="{{ route('admin.users.show', $user->id) }}" class="btn-ch-icon" title="View Full Profile & History">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </a>

                                    <!-- Delete User Account -->
                                    <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('⚠️ Are you sure you want to delete user \'{{ addslashes($user->display_name) }}\' (ID: {{ $user->account_id ?: $user->id }})?\n\nThis user will be logged out of all devices and blocked from logging in.');">
                                        @csrf
                                        <button type="submit" 
                                                class="btn btn-sm btn-outline-danger" 
                                                style="border-radius: 8px; padding: 6px 10px; font-size: 12px; font-weight: 600;" 
                                                title="Delete User Account">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <i class="fa-solid fa-user-slash fa-3x mb-3 text-muted" style="opacity: 0.4;"></i>
                                    <h5 class="fw-bold">No Users Found</h5>
                                    <p class="text-muted mb-0">No users match your filter or search query.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-3" style="border-top: 1px solid var(--border-color);">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Ultra-Premium Modal for Adjusting Coins -->
<div class="modal fade" id="adjustCoinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-modern-dialog">
        <div class="modal-content modal-modern-content">
            <div class="modal-modern-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-gold" style="width: 44px; height: 44px; font-size: 18px;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="color: var(--text-primary);">Manual Coins Adjustment</h5>
                        <small class="text-muted">Instantly credit or debit coins from user balance</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adjustCoinForm" method="POST" action="">
                @csrf
                <div class="modal-modern-body">
                    <!-- User Target Card -->
                    <div class="p-3 rounded-4 mb-3 d-flex justify-content-between align-items-center" style="background: var(--bg-main); border: 1px solid var(--border-color);">
                        <div class="d-flex align-items-center gap-3">
                            <img id="modalUserAvatar" src="" class="rounded-circle" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid var(--ch-gold);">
                            <div>
                                <small class="text-muted d-block" style="font-size: 11px; text-transform: uppercase;">Target Account</small>
                                <strong id="modalUserName" style="font-size: 15px; color: var(--text-primary);"></strong>
                            </div>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block" style="font-size: 11px; text-transform: uppercase;">Current Balance</small>
                            <span class="coin-badge-3d">
                                <i class="fa-solid fa-coins coin-icon-glow"></i>
                                <span id="modalCurrentCoins" class="coin-amount-text">0</span>
                            </span>
                        </div>
                    </div>

                    <!-- 3-Way Segment Selector -->
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="font-size: 13px;">Select Operation</label>
                        <div class="coin-action-segmented">
                            <div class="coin-segment-tab active-add" data-action="add">
                                <i class="fa-solid fa-plus-circle"></i> Add Coins
                            </div>
                            <div class="coin-segment-tab" data-action="deduct">
                                <i class="fa-solid fa-minus-circle"></i> Deduct Coins
                            </div>
                            <div class="coin-segment-tab" data-action="set">
                                <i class="fa-solid fa-equals"></i> Set Exact
                            </div>
                        </div>
                        <input type="hidden" name="action" id="coinActionInput" value="add">
                    </div>

                    <!-- Coin Amount Field -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0" style="font-size: 13px;">Amount of Coins <span class="text-danger">*</span></label>
                            <span id="newBalancePreview" class="text-muted" style="font-size: 12px;"></span>
                        </div>
                        <div class="position-relative">
                            <input type="number" name="amount" id="coinAmountInput" class="form-control form-control-lg rounded-3 fw-bold" style="font-family: var(--font-heading); font-size: 18px; padding-left: 45px;" placeholder="e.g. 1000" min="1" required>
                            <i class="fa-solid fa-coins text-warning position-absolute" style="left: 16px; top: 50%; transform: translateY(-50%); font-size: 18px;"></i>
                        </div>
                        <!-- Quick Add Presets -->
                        <div class="d-flex gap-2 flex-wrap mt-2">
                            <button type="button" class="quick-chip-btn text-danger fw-bold" onclick="setZeroCoins()">Set 0</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(20)">+20</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(100)">+100</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(500)">+500</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(1000)">+1,000</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(5000)">+5,000</button>
                            <button type="button" class="quick-chip-btn" onclick="addCoinPreset(10000)">+10,000</button>
                        </div>
                    </div>

                    <!-- Reason / Transaction Note -->
                    <div class="mb-2">
                        <label class="form-label fw-bold" style="font-size: 13px;">Transaction Reason / Note</label>
                        <input type="text" name="reason" class="form-control rounded-3" placeholder="e.g. Admin bonus / Manual deposit credit / Reward" style="font-size: 14px;">
                    </div>
                </div>
                <div class="modal-modern-footer">
                    <button type="button" class="btn btn-secondary rounded-3 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-ch-primary">
                        <i class="fa-solid fa-circle-check"></i> Apply Coin Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Adjust User Level Modal (AJAX) -->
<div class="modal fade" id="adjustLevelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form id="adjustLevelForm" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-trophy text-warning me-2"></i> Adjust Level</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="fw-bold mb-2" id="levelModalUserName">User</div>
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
                        <button type="button" class="btn btn-outline-danger fw-bold px-3" onclick="stepLevel(-1)">−</button>
                        <input type="number" name="level" id="levelNumberInput" class="form-control text-center fw-bold fs-4" style="width: 90px;" min="1" max="200" required>
                        <button type="button" class="btn btn-outline-success fw-bold px-3" onclick="stepLevel(1)">+</button>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                        @foreach([1,2,3,4,5,6,10,20,50] as $ql)
                            <button type="button" class="btn btn-sm btn-light border fw-semibold" onclick="document.getElementById('levelNumberInput').value={{ $ql }}">Lv.{{ $ql }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Save Level</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Container for Clipboard feedback -->
<div class="ch-toast-container" id="toastContainer"></div>

@push('scripts')
<script>
let currentSelectedUserCoins = 0;
let currentSelectedUserId = null;

function openAdjustCoinModal(userId, userName, currentCoins, avatarUrl, defaultAction = 'add') {
    const modalEl = document.getElementById('adjustCoinModal');
    const form = document.getElementById('adjustCoinForm');
    form.setAttribute('action', `/admin/users/${userId}/adjust-coins`);
    currentSelectedUserId = userId;
    
    currentSelectedUserCoins = Number(currentCoins) || 0;
    document.getElementById('modalUserName').innerText = userName;
    document.getElementById('modalCurrentCoins').innerText = currentSelectedUserCoins.toLocaleString();
    document.getElementById('modalUserAvatar').src = avatarUrl || `https://ui-avatars.com/api/?name=${encodeURIComponent(userName)}&background=3b82f6&color=fff`;
    document.getElementById('coinAmountInput').value = '';
    document.getElementById('coinAmountInput').min = '0';
    document.getElementById('newBalancePreview').innerText = '';
    
    // Set default tab (add, deduct, or set)
    document.querySelectorAll('.coin-segment-tab').forEach(t => t.className = 'coin-segment-tab');
    const targetTab = document.querySelector(`.coin-segment-tab[data-action="${defaultAction}"]`) || document.querySelector('.coin-segment-tab[data-action="add"]');
    if (targetTab) targetTab.className = `coin-segment-tab active-${defaultAction}`;
    document.getElementById('coinActionInput').value = defaultAction;

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

function setZeroCoins() {
    document.querySelectorAll('.coin-segment-tab').forEach(t => t.className = 'coin-segment-tab');
    const setTab = document.querySelector('.coin-segment-tab[data-action="set"]');
    if (setTab) setTab.className = 'coin-segment-tab active-set';
    document.getElementById('coinActionInput').value = 'set';
    document.getElementById('coinAmountInput').value = '0';
    updateBalancePreview();
}

function addCoinPreset(val) {
    const input = document.getElementById('coinAmountInput');
    input.value = (Number(input.value) || 0) + val;
    updateBalancePreview();
}

function updateBalancePreview() {
    const action = document.getElementById('coinActionInput').value;
    const rawVal = document.getElementById('coinAmountInput').value;
    const amount = Number(rawVal);
    const previewEl = document.getElementById('newBalancePreview');
    
    if (rawVal === '' || isNaN(amount) || amount < 0) {
        previewEl.innerText = '';
        return;
    }
    
    let newBal = currentSelectedUserCoins;
    if (action === 'add') newBal += amount;
    else if (action === 'deduct') newBal = Math.max(0, currentSelectedUserCoins - amount);
    else if (action === 'set') newBal = amount;
    
    previewEl.innerHTML = `New Balance: <strong class="text-primary">${newBal.toLocaleString()} Coins</strong>`;
}

document.getElementById('coinAmountInput')?.addEventListener('input', updateBalancePreview);

// AJAX Coin Adjust Submit (Zero Page Reload!)
document.getElementById('adjustCoinForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    try {
        const targetUrl = form.getAttribute('action') || `/admin/users/${currentSelectedUserId}/adjust-coins`;
        const res = await fetch(targetUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(form),
        });
        const data = await res.json();
        if (data.status) {
            const coinEl = document.getElementById(`userCoins_${data.data.user_id}`);
            if (coinEl) coinEl.innerText = data.data.formatted_coins || Number(data.data.coins).toLocaleString();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('adjustCoinModal')).hide();
            if (window.showToast) window.showToast(data.message, 'success');
        } else {
            alert(data.message || 'Failed to adjust coins.');
        }
    } catch (err) {
        alert('Network error while adjusting coins.');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
});

// Level Adjust Modal + AJAX Submit (Zero Page Reload!)
let currentLevelUserId = null;
function openAdjustLevelModal(userId, userName, currentLevel) {
    currentLevelUserId = userId;
    document.getElementById('adjustLevelForm').action = `/admin/users/${userId}/adjust-level`;
    document.getElementById('levelModalUserName').innerText = userName;
    document.getElementById('levelNumberInput').value = currentLevel || 1;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('adjustLevelModal')).show();
}

function stepLevel(delta) {
    const inp = document.getElementById('levelNumberInput');
    const next = Math.max(1, Math.min(200, (Number(inp.value) || 1) + delta));
    inp.value = next;
}

document.getElementById('adjustLevelForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    try {
        const res = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(form),
        });
        const data = await res.json();
        if (data.status) {
            const badge = document.getElementById(`userLevelBadge_${data.data.user_id}`);
            if (badge) {
                badge.innerHTML = `${data.data.display_level} <i class="fa-solid fa-pen ms-1" style="font-size: 8px;"></i>`;
                badge.setAttribute('onclick', `openAdjustLevelModal(${data.data.user_id}, '${document.getElementById('levelModalUserName').innerText.replace(/'/g, "\\'")}', ${data.data.level})`);
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('adjustLevelModal')).hide();
            if (window.showToast) window.showToast(data.message, 'success');
        } else {
            alert(data.message || 'Failed to update level.');
        }
    } catch (err) {
        alert('Network error while updating level.');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
});

document.querySelectorAll('.coin-segment-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        const action = this.getAttribute('data-action');
        document.getElementById('coinActionInput').value = action;
        document.querySelectorAll('.coin-segment-tab').forEach(t => t.className = 'coin-segment-tab');
        this.className = `coin-segment-tab active-${action}`;
        updateBalancePreview();
    });
});

function copyToClipboard(text, msg) {
    navigator.clipboard.writeText(text).then(() => {
        window.showToast(msg || 'Copied to clipboard!', 'success');
    });
}
</script>
@endpush
@endsection
