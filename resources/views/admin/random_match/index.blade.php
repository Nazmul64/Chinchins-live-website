@extends('layouts.admin')

@section('title', 'Random Match & User Availability Control')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none" style="font-size: 13px;">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold" style="font-size: 13px;">Random Match</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-shuffle text-primary"></i>
                <span>Random Match & Offline User Activation</span>
            </h1>
            <p class="page-subtitle">Control Random Match discovery dynamically — activate offline users to show randomly in the app, or toggle individual users online/offline.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form action="{{ route('admin.random-match.bulk-activate') }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="action" value="activate">
                <button type="submit" class="btn btn-success fw-bold" style="border-radius: 10px; padding: 10px 18px;" onclick="return confirm('Activate all active users as Online & Available for Random Match?')">
                    <i class="fa-solid fa-bolt me-1"></i> Activate All Offline Users Now
                </button>
            </form>
            <a href="{{ route('admin.calls.settings') }}" class="btn btn-outline-primary fw-bold" style="border-radius: 10px; padding: 10px 16px;">
                <i class="fa-solid fa-sliders me-1"></i> Call Rates & Settings
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted" style="font-size: 12.5px;">Total Eligible Users</div>
                        <div class="fw-bold fs-3 text-dark">{{ number_format($totalUsers) }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                        <i class="fa-solid fa-users fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted" style="font-size: 12.5px;">Currently Online & Available</div>
                        <div class="fw-bold fs-3 text-success">{{ number_format($onlineUsersCount) }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(16, 185, 129, 0.14); color: #10b981;">
                        <i class="fa-solid fa-circle-dot fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted" style="font-size: 12.5px;">Currently Offline Users</div>
                        <div class="fw-bold fs-3 text-secondary">{{ number_format($offlineUsersCount) }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(100, 116, 139, 0.14); color: #64748b;">
                        <i class="fa-solid fa-moon fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic Controls Card -->
    <form action="{{ route('admin.random-match.settings.update') }}" method="POST" class="card mb-4 border-0 shadow-sm" style="border-radius: 16px;">
        @csrf
        <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i> Dynamic Random Match Controls
                </h5>
                <p class="text-muted mb-0" style="font-size: 13px;">Turn on "Activate Offline Users" to dynamically show all users in Random Match even when they are offline.</p>
            </div>
            <div class="form-check form-switch">
                <input type="hidden" name="random_discovery_enabled" value="0">
                <input class="form-check-input" type="checkbox" name="random_discovery_enabled" id="rmEnabled" value="1" {{ ($config['random_discovery_enabled'] ?? true) ? 'checked' : '' }} style="cursor: pointer; transform: scale(1.3);">
                <label class="form-check-label fw-bold ms-2 {{ ($config['random_discovery_enabled'] ?? true) ? 'text-success' : 'text-danger' }}" for="rmEnabled">
                    Random Match {{ ($config['random_discovery_enabled'] ?? true) ? 'Active' : 'Disabled' }}
                </label>
            </div>
        </div>
        <div class="card-body p-4">
            <!-- Primary Highlighted Offline User Activation Toggle -->
            <div class="p-3 mb-4 rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(90deg, rgba(16,185,129,0.12) 0%, rgba(59,130,246,0.08) 100%); border-color: rgba(16,185,129,0.4) !important;">
                <div>
                    <div class="fw-bold text-dark" style="font-size: 15px;">
                        <i class="fa-solid fa-bolt text-success me-1"></i> Activate Offline Users in Random Match (অফলাইন ইউজার অ্যাক্টিভ করুন)
                    </div>
                    <small class="text-muted">ON করলে অফলাইনে থাকা সব ইউজার ডাইনামিকলি অ্যাক্টিভ হয়ে অ্যাপসের Random Match-এ র‍্যান্ডমলি শো করবে। OFF করলে শুধুমাত্র লাইভ Online ইউজাররাই শো করবে।</small>
                </div>
                <div class="form-check form-switch m-0">
                    <input type="hidden" name="include_offline_users_in_random_discovery" value="0">
                    <input class="form-check-input" type="checkbox" name="include_offline_users_in_random_discovery" id="rmIncludeOffline" value="1" {{ ($config['include_offline_users_in_random_discovery'] ?? false) ? 'checked' : '' }} style="cursor: pointer; transform: scale(1.45);">
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-semibold" style="font-size: 13px;">Video Call</span>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="video_call_enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="video_call_enabled" value="1" {{ ($config['video_call_enabled'] ?? true) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-semibold" style="font-size: 13px;">Voice Call</span>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="voice_call_enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="voice_call_enabled" value="1" {{ ($config['voice_call_enabled'] ?? true) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-semibold" style="font-size: 13px;">Random Sorting</span>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="random_sorting_enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="random_sorting_enabled" value="1" {{ ($config['random_sorting_enabled'] ?? true) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-semibold" style="font-size: 13px;">Filter Blocked/Banned</span>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="filter_blocked_banned_users" value="0">
                            <input class="form-check-input" type="checkbox" name="filter_blocked_banned_users" value="1" {{ ($config['filter_blocked_banned_users'] ?? true) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-dark" style="font-size: 13px;">Max Incoming Call Ring Time (Seconds)</label>
                    <input type="number" name="max_incoming_call_ring_time" class="form-control fw-bold" value="{{ $config['max_incoming_call_ring_time'] ?? 45 }}" min="10" max="120">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-dark" style="font-size: 13px;">Available Users Per Page</label>
                    <input type="number" name="available_users_per_page" class="form-control fw-bold" value="{{ $config['available_users_per_page'] ?? 20 }}" min="5" max="50">
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary fw-bold" style="border-radius: 10px; padding: 10px 24px;">
                    <i class="fa-solid fa-floppy-disk me-2"></i> Save Random Match Settings
                </button>
            </div>
        </div>
    </form>

    <!-- Individual Users Online/Offline Control Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-check text-success me-2"></i> Manage Individual Users for Random Match
            </h5>
            <form method="GET" action="{{ route('admin.random-match.index') }}" class="d-flex gap-2 flex-wrap">
                <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Users</option>
                    <option value="online" {{ $statusFilter === 'online' ? 'selected' : '' }}>Online Only</option>
                    <option value="offline" {{ $statusFilter === 'offline' ? 'selected' : '' }}>Offline Only</option>
                </select>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Search name, ID, country..." style="width: 210px;">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Account ID</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php
                            $isOnline = isset($u->ua_is_online) ? (bool) $u->ua_is_online : (bool) $u->is_online;
                            $avatar = $u->avatar ? (str_starts_with($u->avatar, 'http') ? $u->avatar : url(ltrim($u->avatar, '/'))) : url('uploads/app/logo.png');
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $avatar }}" alt="" class="rounded-circle object-fit-cover" style="width: 38px; height: 38px;">
                                    <div>
                                        <div class="fw-bold text-dark">{{ $u->display_name ?: $u->name }}</div>
                                        <small class="text-muted">{{ ucfirst($u->gender ?: 'User') }}{{ $u->age ? ' · ' . $u->age . ' yrs' : '' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><code>{{ $u->account_id ?: $u->id }}</code></td>
                            <td>{{ $u->country ?: 'Global' }}</td>
                            <td>
                                @if($isOnline)
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                        <i class="fa-solid fa-circle me-1" style="font-size: 8px;"></i> Online / Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                        <i class="fa-solid fa-circle me-1" style="font-size: 8px;"></i> Offline
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <form action="{{ route('admin.random-match.users.toggle', $u->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $isOnline ? 'btn-outline-danger' : 'btn-success' }} fw-semibold" style="border-radius: 8px;">
                                        @if($isOnline)
                                            <i class="fa-solid fa-power-off me-1"></i> Set Offline
                                        @else
                                            <i class="fa-solid fa-bolt me-1"></i> Activate Online
                                        @endif
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="card-footer bg-white border-0 py-3 px-4">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
