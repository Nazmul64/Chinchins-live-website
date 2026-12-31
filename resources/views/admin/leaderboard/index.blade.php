@extends('layouts.admin')

@section('title', 'SVIP & Leaderboard Management')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">
                <i class="fa-solid fa-crown text-warning"></i>
                <span>SVIP, Rich & Charm Leaderboard Management</span>
            </h1>
            <p class="page-subtitle mb-0">
                Manage SVIP Packages, Rich (Diamond Spent), Charm (Diamond Received), Daily/Weekly/Monthly Rewards (Asia/Dhaka), and Audit Logs.
            </p>
        </div>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('admin.leaderboard.finalize') }}" class="d-inline">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button type="submit" class="btn btn-warning btn-sm fw-bold">
                    <i class="fa-solid fa-flag-checkered me-1"></i> Finalize Previous {{ ucfirst($period) }}
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 gap-2">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'rankings' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'rankings', 'category' => $category, 'period' => $period]) }}">
                <i class="fa-solid fa-trophy me-1"></i> Live Rankings & Settings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'medals' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'medals']) }}">
                <i class="fa-solid fa-medal me-1"></i> Rank Medals ({{ $rankMedals->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'rewards' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'rewards']) }}">
                <i class="fa-solid fa-gift me-1"></i> Rewards ({{ $rewards->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'svip' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'svip']) }}">
                <i class="fa-solid fa-crown me-1"></i> SVIP Packages & Memberships
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'history' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'history']) }}">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Results & Claims
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'audit' ? 'active' : '' }}" href="{{ route('admin.leaderboard.index', ['tab' => 'audit']) }}">
                <i class="fa-solid fa-shield-halved me-1"></i> Audit Logs
            </a>
        </li>
    </ul>

    @if($tab === 'rankings')
        <!-- Category Settings Cards -->
        <div class="row g-3 mb-4">
            @foreach($categories as $cat)
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="mb-0 fw-bold">
                                    @if($cat->name === 'svip') 👑 @elseif($cat->name === 'rich') 💎 @else ✨ @endif
                                    {{ strtoupper($cat->name) }} Ranking
                                </h5>
                                <span class="badge {{ $cat->status ? 'bg-success' : 'bg-secondary' }}">{{ $cat->status ? 'Active' : 'Disabled' }}</span>
                            </div>
                            <form method="POST" action="{{ route('admin.leaderboard.category.update', $cat->id) }}">
                                @csrf
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="status" value="1" {{ $cat->status ? 'checked' : '' }}>
                                    <label class="form-check-label small">Enable Category</label>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="auto_reward" value="1" {{ $cat->auto_reward ? 'checked' : '' }}>
                                    <label class="form-check-label small">Automatic Reward Assignment</label>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="auto_claim" value="1" {{ $cat->auto_claim ? 'checked' : '' }}>
                                    <label class="form-check-label small">Auto-Claim to Wallet</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="exclude_blocked_users" value="1" {{ $cat->exclude_blocked_users ? 'checked' : '' }}>
                                    <label class="form-check-label small">Exclude Blocked Users</label>
                                </div>
                                <button class="btn btn-sm btn-primary w-100">Save {{ strtoupper($cat->name) }} Settings</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Award Score / SVIP Points Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-plus-circle text-success me-1"></i> Award SVIP Points / Bonus Score (Audit Logged)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.leaderboard.award') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small">User</label>
                        <select name="user_id" class="form-select form-select-sm" required>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">#{{ $u->id }} - {{ $u->display_name ?? $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Category</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="svip">SVIP (Points)</option>
                            <option value="rich">Rich (Diamonds)</option>
                            <option value="charm">Charm (Diamonds)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Score Amount</label>
                        <input type="number" name="score" class="form-control form-control-sm" min="1" value="1000" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Reason</label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Campaign bonus / Admin award">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-success btn-sm w-100 fw-bold">Award Score</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filter & Live Standings Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex gap-2">
                    @foreach(['svip' => '👑 SVIP', 'rich' => '💎 Rich', 'charm' => '✨ Charm'] as $k => $lbl)
                        <a href="{{ route('admin.leaderboard.index', ['tab' => 'rankings', 'category' => $k, 'period' => $period]) }}"
                           class="btn btn-sm {{ $category === $k ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $lbl }}</a>
                    @endforeach
                    <span class="mx-1">|</span>
                    @foreach(['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $pk => $plbl)
                        <a href="{{ route('admin.leaderboard.index', ['tab' => 'rankings', 'category' => $category, 'period' => $pk]) }}"
                           class="btn btn-sm {{ $period === $pk ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">{{ $plbl }}</a>
                    @endforeach
                </div>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="tab" value="rankings">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search user...">
                    <button class="btn btn-sm btn-outline-primary">Search</button>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="px-3 py-2 bg-light small d-flex justify-content-between">
                    <span>Period: <strong>{{ $boardData['meta']['period_label'] ?? '' }}</strong> (Asia/Dhaka)</span>
                    <span>Countdown: <strong>{{ $boardData['meta']['countdown_human'] ?? '' }}</strong></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>User</th>
                                <th>Country / Level</th>
                                <th>SVIP</th>
                                <th class="text-end">{{ $boardData['score_unit'] ?? 'Score' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rankings as $row)
                                <tr>
                                    <td><span class="badge {{ $row['rank'] <= 3 ? 'bg-warning text-dark' : 'bg-secondary' }}">#{{ $row['rank'] }}</span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $row['avatar'] }}" alt="" class="rounded-circle" width="34" height="34" style="object-fit: cover;">
                                            <div>
                                                <div class="fw-bold">{{ $row['name'] }}</div>
                                                <div class="small text-muted">ID: {{ $row['user_id'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $row['country_flag'] }} {{ $row['country'] }} · <span class="badge bg-info">{{ $row['display_level'] }}</span></td>
                                    <td>@if($row['svip_level'] > 0)<span class="badge bg-warning text-dark">👑 SVIP {{ $row['svip_level'] }}</span>@else<span class="text-muted small">—</span>@endif</td>
                                    <td class="text-end fw-bold">{{ number_format($row['score']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No scores recorded yet for {{ strtoupper($category) }} ({{ ucfirst($period) }}).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif($tab === 'medals')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-upload text-warning me-1"></i> Add or Replace Any Rank Medal Image (1–100 · Instant Live Sync)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.leaderboard.medals.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small">Rank Position (#)</label>
                        <input type="number" name="rank_position" class="form-control form-control-sm" min="1" max="100" value="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Title</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Rank #1 Gold Champion">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Medal Image (PNG / SVG / WEBP / JPG)</label>
                        <input type="file" name="image" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Upload & Sync</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3">
            @foreach($rankMedals as $medal)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 text-center">
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-warning text-dark fw-bold">Rank #{{ $medal->rank_position }}</span>
                                    <span class="badge {{ $medal->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $medal->is_active ? 'Active' : 'Hidden' }}</span>
                                </div>
                                <div class="my-2 p-2 rounded" style="background: #140836;">
                                    <img src="{{ $medal->image_url }}" alt="Rank {{ $medal->rank_position }}" style="width: 72px; height: 72px; object-fit: contain;">
                                </div>
                                <div class="small fw-semibold text-truncate mb-2">{{ $medal->title }}</div>
                            </div>
                            <div class="d-flex flex-column gap-1">
                                <form method="POST" action="{{ route('admin.leaderboard.medals.store') }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="rank_position" value="{{ $medal->rank_position }}">
                                    <input type="hidden" name="title" value="{{ $medal->title }}">
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="image" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif" required>
                                        <button class="btn btn-primary btn-sm" title="Replace Image"><i class="fa-solid fa-upload"></i></button>
                                    </div>
                                </form>
                                <div class="d-flex gap-1 mt-1">
                                    <form method="POST" action="{{ route('admin.leaderboard.medals.toggle', $medal->id) }}" class="flex-fill">
                                        @csrf
                                        <button class="btn btn-outline-secondary btn-sm w-100">{{ $medal->is_active ? 'Hide' : 'Show' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.leaderboard.medals.destroy', $medal->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif($tab === 'rewards')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">Add Ranking Reward Tier</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.leaderboard.rewards.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small">Category</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="svip">SVIP</option>
                            <option value="rich">Rich</option>
                            <option value="charm">Charm</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Period</label>
                        <select name="period_type" class="form-select form-select-sm">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">From</label>
                        <input type="number" name="rank_from" class="form-control form-control-sm" value="1" min="1" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">To</label>
                        <input type="number" name="rank_to" class="form-control form-control-sm" value="1" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Type</label>
                        <select name="reward_type" class="form-select form-select-sm">
                            <option value="diamonds">Diamonds</option>
                            <option value="svip_points">SVIP Points</option>
                            <option value="badge">Badge</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">Value</label>
                        <input type="number" name="reward_value" class="form-control form-control-sm" value="500" min="0" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Badge Name</label>
                        <input type="text" name="badge_name" class="form-control form-control-sm" placeholder="Gold Crown">
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-primary btn-sm w-100">Add</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Category</th><th>Period</th><th>Rank Range</th><th>Reward</th><th>Badge</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rewards as $rw)
                            <tr>
                                <td><span class="badge bg-dark text-uppercase">{{ $rw->category }}</span></td>
                                <td class="text-capitalize">{{ $rw->period_type }}</td>
                                <td>#{{ $rw->rank_from }} @if($rw->rank_to !== $rw->rank_from) – #{{ $rw->rank_to }} @endif</td>
                                <td class="fw-bold">{{ number_format($rw->reward_value) }} {{ $rw->reward_type }}</td>
                                <td>{{ $rw->badge_name ?? '—' }}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editRewardModal{{ $rw->id }}"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.leaderboard.rewards.destroy', $rw->id) }}" class="d-inline" onsubmit="return confirm('Delete this reward tier?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <div class="modal fade" id="editRewardModal{{ $rw->id }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('admin.leaderboard.rewards.update', $rw->id) }}">
                                            @csrf
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Reward Tier #{{ $rw->id }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body row g-2">
                                                <div class="col-6">
                                                    <label class="form-label small">Category</label>
                                                    <select name="category" class="form-select form-select-sm">
                                                        @foreach(['svip','rich','charm'] as $c)
                                                            <option value="{{ $c }}" {{ $rw->category === $c ? 'selected' : '' }}>{{ strtoupper($c) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Period</label>
                                                    <select name="period_type" class="form-select form-select-sm">
                                                        @foreach(['daily','weekly','monthly'] as $pt)
                                                            <option value="{{ $pt }}" {{ $rw->period_type === $pt ? 'selected' : '' }}>{{ ucfirst($pt) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-4"><label class="form-label small">Rank From</label><input type="number" name="rank_from" value="{{ $rw->rank_from }}" class="form-control form-control-sm" min="1" required></div>
                                                <div class="col-4"><label class="form-label small">Rank To</label><input type="number" name="rank_to" value="{{ $rw->rank_to }}" class="form-control form-control-sm" min="1" required></div>
                                                <div class="col-4">
                                                    <label class="form-label small">Type</label>
                                                    <select name="reward_type" class="form-select form-select-sm">
                                                        @foreach(['diamonds','svip_points','badge','frame'] as $rt)
                                                            <option value="{{ $rt }}" {{ $rw->reward_type === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-6"><label class="form-label small">Reward Value</label><input type="number" name="reward_value" value="{{ $rw->reward_value }}" class="form-control form-control-sm" min="0" required></div>
                                                <div class="col-6"><label class="form-label small">Badge Name</label><input type="text" name="badge_name" value="{{ $rw->badge_name }}" class="form-control form-control-sm"></div>
                                                <div class="col-12"><label class="form-label small">Title</label><input type="text" name="title" value="{{ $rw->title }}" class="form-control form-control-sm"></div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button class="btn btn-primary btn-sm fw-bold">Update Reward</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'svip')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">Create SVIP Package</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.leaderboard.svip.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small">Package Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="SVIP 6 · Sovereign" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Price (Diamonds)</label>
                        <input type="number" name="price" class="form-control form-control-sm" value="30000" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Duration (Days)</label>
                        <input type="number" name="duration_days" class="form-control form-control-sm" value="30" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">Level</label>
                        <input type="number" name="svip_level" class="form-control form-control-sm" value="6" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">SVIP Points</label>
                        <input type="number" name="svip_points" class="form-control form-control-sm" value="25000" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Name Color</label>
                        <input type="color" name="nickname_color" class="form-control form-control-color form-control-sm w-100" value="#FFD700">
                    </div>
                    <div class="col-md-10">
                        <label class="form-label small">Benefits (one per line)</label>
                        <textarea name="benefits_text" rows="2" class="form-control form-control-sm" placeholder="Gold Crown Badge&#10;Exclusive Entry Effect"></textarea>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm w-100 fw-bold">Create Package</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">SVIP Packages ({{ $packages->count() }})</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Level</th><th>Name</th><th>Price</th><th>Duration</th><th>SVIP Points</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @foreach($packages as $p)
                            <tr>
                                <td><span class="badge bg-warning text-dark">SVIP {{ $p->svip_level }}</span></td>
                                <td class="fw-bold">{{ $p->name }}</td>
                                <td>{{ number_format($p->price) }} 💎</td>
                                <td>{{ $p->duration_days }} days</td>
                                <td>+{{ number_format($p->svip_points) }} pts</td>
                                <td><span class="badge {{ $p->status ? 'bg-success' : 'bg-secondary' }}">{{ $p->status ? 'Active' : 'Inactive' }}</span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPkgModal{{ $p->id }}"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.leaderboard.svip.toggle', $p->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">{{ $p->status ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.leaderboard.svip.destroy', $p->id) }}" class="d-inline" onsubmit="return confirm('Delete {{ $p->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <div class="modal fade" id="editPkgModal{{ $p->id }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('admin.leaderboard.svip.update', $p->id) }}">
                                            @csrf
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit SVIP Package: {{ $p->name }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body row g-2">
                                                <div class="col-6"><label class="form-label small">Name</label><input type="text" name="name" value="{{ $p->name }}" class="form-control form-control-sm" required></div>
                                                <div class="col-6"><label class="form-label small">SVIP Level</label><input type="number" name="svip_level" value="{{ $p->svip_level }}" class="form-control form-control-sm" min="1" required></div>
                                                <div class="col-4"><label class="form-label small">Price (💎)</label><input type="number" name="price" value="{{ $p->price }}" class="form-control form-control-sm" min="0" required></div>
                                                <div class="col-4"><label class="form-label small">Days</label><input type="number" name="duration_days" value="{{ $p->duration_days }}" class="form-control form-control-sm" min="1" required></div>
                                                <div class="col-4"><label class="form-label small">SVIP Points</label><input type="number" name="svip_points" value="{{ $p->svip_points }}" class="form-control form-control-sm" min="0" required></div>
                                                <div class="col-6"><label class="form-label small">Nickname Color</label><input type="color" name="nickname_color" value="{{ $p->nickname_color ?: '#FFD700' }}" class="form-control form-control-color form-control-sm"></div>
                                                <div class="col-6 d-flex align-items-end"><div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="status" value="1" {{ $p->status ? 'checked' : '' }}><label class="form-check-label small fw-bold">Active</label></div></div>
                                                <div class="col-12"><label class="form-label small">Benefits (one per line)</label><textarea name="benefits_text" rows="3" class="form-control form-control-sm">{{ is_array($p->benefits) ? implode("\n", $p->benefits) : '' }}</textarea></div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button class="btn btn-primary btn-sm fw-bold">Update Package</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent fw-bold text-success">Active SVIP Memberships ({{ $activeMemberships->count() }})</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>User</th><th>Tier</th><th>Expires</th></tr></thead>
                            <tbody>
                                @forelse($activeMemberships as $m)
                                    <tr><td>{{ $m->user?->name }}</td><td>SVIP {{ $m->svip_level }}</td><td>{{ $m->expire_at?->format('Y-m-d') }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">No active memberships yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent fw-bold text-secondary">Expired / Past Memberships ({{ $expiredMemberships->count() }})</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>User</th><th>Tier</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($expiredMemberships as $m)
                                    <tr><td>{{ $m->user?->name }}</td><td>SVIP {{ $m->svip_level }}</td><td>{{ ucfirst($m->membership_status) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">No expired memberships.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @elseif($tab === 'history')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">Finalized Ranking History</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Period</th><th>Category</th><th>Rank</th><th>User</th><th>Score</th><th>Reward</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($results as $res)
                            <tr>
                                <td>{{ ucfirst($res->period_type) }} ({{ $res->period_start?->format('Y-m-d') }})</td>
                                <td class="text-uppercase fw-bold">{{ $res->category }}</td>
                                <td>#{{ $res->final_rank }}</td>
                                <td>{{ $res->user?->name ?? 'User #' . $res->user_id }}</td>
                                <td>{{ number_format($res->final_score) }}</td>
                                <td>{{ number_format($res->reward_amount) }} {{ $res->reward_type }}</td>
                                <td><span class="badge bg-info">{{ $res->reward_status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No finalized periods yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">Admin Leaderboard & Reward Audit Logs</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Time</th><th>Admin</th><th>Action</th><th>Category</th><th>Details</th></tr></thead>
                    <tbody>
                        @forelse($auditLogs as $log)
                            <tr>
                                <td class="small">{{ $log->created_at }}</td>
                                <td>{{ $log->admin?->name ?? 'System' }}</td>
                                <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                                <td class="text-uppercase">{{ $log->category }}</td>
                                <td class="small text-muted">{{ json_encode($log->details) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No audit logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
