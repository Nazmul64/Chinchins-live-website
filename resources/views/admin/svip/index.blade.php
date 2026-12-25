@extends('layouts.admin')

@section('title', 'SVIP Membership Management (SVIP0–SVIP8)')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">
                <i class="fa-solid fa-crown text-warning"></i>
                <span>SVIP Membership System (SVIP0 – SVIP8)</span>
            </h1>
            <p class="page-subtitle mb-0">
                Configure SVIP0–SVIP8 Levels, Category-wise Privileges Matrix, Diamond-to-Point Conversion, Active Members & History.
            </p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-warning text-dark px-3 py-2">{{ $levels->count() }} Levels</span>
            <span class="badge bg-primary px-3 py-2">{{ $members->where('current_status', 'active')->count() }} Active Members</span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <ul class="nav nav-pills mb-4 gap-2">
        <li class="nav-item"><a class="nav-link {{ $tab === 'levels' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'levels']) }}"><i class="fa-solid fa-layer-group me-1"></i> Levels (SVIP0–8)</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'privileges' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'privileges']) }}"><i class="fa-solid fa-key me-1"></i> Privileges Matrix</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'assets' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'assets']) }}"><i class="fa-solid fa-images me-1"></i> Badges, Frames & Effects ({{ $assets->count() }})</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'settings' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'settings']) }}"><i class="fa-solid fa-sliders me-1"></i> Points & Settings</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'members' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'members']) }}"><i class="fa-solid fa-users me-1"></i> Members & Grant</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'history' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'history']) }}"><i class="fa-solid fa-clock-rotate-left me-1"></i> History</a></li>
    </ul>

    @if($tab === 'levels')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-plus-circle text-success me-1"></i> Create New SVIP Level (with Custom Badge Image)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.levels.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-1"><label class="form-label small">Lv #</label><input type="number" name="level_number" value="{{ ($levels->max('level_number') ?? 8) + 1 }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Name</label><input type="text" name="name" placeholder="SVIP9" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Tier Label</label><input type="text" name="tier_label" placeholder="Mythic Member" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Req Pts</label><input type="number" name="required_points" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Monthly</label><input type="number" name="monthly_target" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">💎 Price</label><input type="number" name="price_diamonds" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Days</label><input type="number" name="duration_days" value="30" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Badge Image</label><input type="file" name="badge_file" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif"></div>
                    <div class="col-md-1"><button class="btn btn-success btn-sm w-100 fw-bold">Add</button></div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Badge</th><th>Name & Tier</th><th>Color</th><th>Required Pts</th><th>Monthly Target</th><th>Price (💎)</th><th>Days</th><th>Upload Badge</th><th>Active</th><th>Save</th></tr>
                    </thead>
                    <tbody>
                        @foreach($levels as $lvl)
                            <tr>
                                <form method="POST" action="{{ route('admin.svip.levels.update', $lvl->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    <td>
                                        @if($lvl->badge_icon)
                                            <img src="{{ request()->getSchemeAndHttpHost() . '/' . ltrim($lvl->badge_icon, '/') }}" alt="{{ $lvl->name }}" style="width: 48px; height: 48px; object-fit: contain; background: #140836; border-radius: 10px; padding: 3px;">
                                        @else
                                            <span class="badge" style="background: {{ $lvl->color_hex }};">Lv {{ $lvl->level_number }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="text" name="name" value="{{ $lvl->name }}" class="form-control form-control-sm mb-1" style="width:90px;">
                                        <input type="text" name="tier_label" value="{{ $lvl->tier_label }}" class="form-control form-control-sm" style="width:125px;">
                                    </td>
                                    <td><input type="color" name="color_hex" value="{{ $lvl->color_hex }}" class="form-control form-control-color form-control-sm"></td>
                                    <td><input type="number" name="required_points" value="{{ $lvl->required_points }}" class="form-control form-control-sm" style="width:88px;"></td>
                                    <td><input type="number" name="monthly_target" value="{{ $lvl->monthly_target }}" class="form-control form-control-sm" style="width:88px;"></td>
                                    <td><input type="number" name="price_diamonds" value="{{ $lvl->price_diamonds }}" class="form-control form-control-sm" style="width:92px;"></td>
                                    <td><input type="number" name="duration_days" value="{{ $lvl->duration_days }}" class="form-control form-control-sm" style="width:65px;"></td>
                                    <td><input type="file" name="badge_file" class="form-control form-control-sm" style="width:140px;" accept=".png,.svg,.webp,.jpg,.jpeg,.gif"></td>
                                    <td>
                                        <input type="hidden" name="upgrade_enabled" value="{{ $lvl->level_number > 0 ? 1 : 0 }}">
                                        <input class="form-check-input" type="checkbox" name="status" value="1" {{ $lvl->status ? 'checked' : '' }}>
                                    </td>
                                    <td><button class="btn btn-sm btn-primary">Save</button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'assets')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-upload text-warning me-1"></i> Upload SVIP Frames, Profile Cards, Entry Effects & Banners (PNG / SVG / WEBP / GIF / SVGA / MP4)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.assets.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small">SVIP Level</label>
                        <select name="svip_level_id" class="form-select form-select-sm" required>
                            <option value="all">All SVIP Levels (1–8)</option>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Asset Type</label>
                        <select name="asset_type" class="form-select form-select-sm" required>
                            <option value="frame">Avatar Frame</option>
                            <option value="profile_card">Profile Card</option>
                            <option value="entry_effect">Entry Effect</option>
                            <option value="entry_banner">Entry Banner</option>
                            <option value="nameplate">VIP Nameplate</option>
                            <option value="chat_bubble">Chat Bubble</option>
                            <option value="badge">Badge</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Title</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Royal Crown Frame" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">File (PNG/SVG/GIF/SVGA/MP4)</label>
                        <input type="file" name="asset_file" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Upload Asset</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="row g-3">
            @forelse($assets as $a)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 text-center p-3">
                        <span class="badge bg-dark mb-2">{{ strtoupper($a->asset_type) }}</span>
                        <div class="p-2 rounded mb-2" style="background: #140836;">
                            @php $aUrl = request()->getSchemeAndHttpHost() . '/' . ltrim($a->asset_url, '/'); @endphp
                            @if(preg_match('/\.webm(\?|$)/i', $aUrl))
                                <video src="{{ $aUrl }}" autoplay loop muted playsinline style="width: 76px; height: 76px; object-fit: contain;"></video>
                            @elseif(preg_match('/\.(mp4|mov|m4v)(\?|$)/i', $aUrl))
                                <video src="{{ $aUrl }}" autoplay loop muted playsinline style="width: 76px; height: 76px; object-fit: contain; mix-blend-mode: screen;"></video>
                            @else
                                <img src="{{ $aUrl }}" alt="{{ $a->title }}" style="width: 72px; height: 72px; object-fit: contain;">
                            @endif
                        </div>
                        <div class="fw-bold small mb-2">{{ $a->title }}</div>
                        <form method="POST" action="{{ route('admin.svip.assets.destroy', $a->id) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm w-100">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">No extra SVIP frames or effects uploaded yet. Use the form above to upload any PNG/SVG/GIF/SVGA pack!</div>
            @endforelse
        </div>
    @elseif($tab === 'privileges')
        <div class="row g-3">
            @foreach($levels->where('level_number', '>', 0) as $lvl)
                @php $map = $lvl->levelPrivileges->keyBy('privilege_id'); @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><span class="badge me-2" style="background: {{ $lvl->color_hex }};">{{ $lvl->name }}</span> {{ $lvl->tier_label }}</span>
                            <span class="small text-muted">{{ $lvl->levelPrivileges->where('is_enabled', true)->count() }} / {{ $privileges->count() }} enabled</span>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.svip.privileges.update') }}">
                                @csrf
                                <input type="hidden" name="svip_level_id" value="{{ $lvl->id }}">
                                <div class="row g-2">
                                    @foreach($privileges as $p)
                                        @php $lp = $map->get($p->id); @endphp
                                        <div class="col-6">
                                            <div class="p-2 border rounded d-flex flex-column gap-1">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="enabled_privileges[]" value="{{ $p->id }}" {{ ($lp && $lp->is_enabled) ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-bold">{{ $p->name }}</label>
                                                </div>
                                                <input type="text" name="privilege_values[{{ $p->id }}]" value="{{ $lp?->privilege_value }}" class="form-control form-control-sm" placeholder="Value (e.g. 60 min)">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button class="btn btn-sm btn-primary mt-3 w-100">Save {{ $lvl->name }} Privileges</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif($tab === 'settings')
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">Global SVIP Points & Retention Rules</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.settings.update') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Diamonds per 1 SVIP Point</label>
                        <input type="number" name="diamonds_per_point" value="{{ $settings['diamonds_per_point'] ?? 1000 }}" class="form-control" min="1">
                        <div class="form-text">Default: 1,000 Diamonds = 1 SVIP Point</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Eligible Diamond Activity</label>
                        <select name="eligible_activity" class="form-select">
                            @foreach(['gift_spending' => 'Gift Spending', 'recharge' => 'Diamond Recharge', 'both' => 'Both Spending & Recharge'] as $k => $lbl)
                                <option value="{{ $k }}" {{ ($settings['eligible_activity'] ?? 'gift_spending') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Default Membership Duration (Days)</label>
                        <input type="number" name="default_duration_days" value="{{ $settings['default_duration_days'] ?? 30 }}" class="form-control" min="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Monthly Reset Day (Asia/Dhaka)</label>
                        <input type="number" name="monthly_reset_day" value="{{ $settings['monthly_reset_day'] ?? 1 }}" class="form-control" min="1" max="28">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Level Retention Mode</label>
                        <select name="retention_mode" class="form-select">
                            @foreach(['duration_based' => 'Duration-Based (30 Days)', 'monthly_points' => 'Monthly Points Target', 'lifetime' => 'Lifetime'] as $k => $lbl)
                                <option value="{{ $k }}" {{ ($settings['retention_mode'] ?? 'duration_based') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary fw-bold">Save Global SVIP Settings</button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($tab === 'members')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">Grant SVIP Level / Bonus Points to User</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.members.grant') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small">User</label>
                        <select name="user_id" class="form-select form-select-sm" required>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">#{{ $u->id }} · {{ $u->display_name ?? $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">SVIP Level</label>
                        <select name="svip_level_id" class="form-select form-select-sm">
                            @foreach($levels->where('level_number', '>', 0) as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->name }} ({{ $lvl->tier_label }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Duration (Days)</label>
                        <input type="number" name="duration_days" value="30" min="1" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Bonus Points</label>
                        <input type="number" name="bonus_points" value="0" min="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Grant SVIP</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>User</th><th>Level</th><th>Status</th><th>Activated</th><th>Expires</th></tr></thead>
                    <tbody>
                        @forelse($members as $m)
                            <tr>
                                <td class="fw-bold">{{ $m->user?->display_name ?? $m->user?->name }} (#{{ $m->user_id }})</td>
                                <td><span class="badge" style="background: {{ $m->level?->color_hex ?? '#f59e0b' }};">{{ $m->level?->name ?? 'SVIP' }}</span></td>
                                <td><span class="badge {{ $m->current_status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($m->current_status) }}</span></td>
                                <td class="small">{{ $m->activated_at?->format('Y-m-d') }}</td>
                                <td class="small">{{ $m->expires_at?->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No SVIP members yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">SVIP Upgrade & Renewal History</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Time</th><th>User</th><th>From → To</th><th>Points Used</th><th>Diamonds</th><th>Type</th></tr></thead>
                    <tbody>
                        @forelse($upgradeHistory as $h)
                            <tr>
                                <td class="small">{{ $h->created_at }}</td>
                                <td>{{ $h->user?->name ?? 'User #' . $h->user_id }}</td>
                                <td>SVIP{{ $h->from_level }} → <strong>SVIP{{ $h->to_level }}</strong></td>
                                <td>{{ number_format($h->points_used) }}</td>
                                <td>{{ number_format($h->diamonds_spent) }} 💎</td>
                                <td><span class="badge bg-info">{{ $h->action_type }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No upgrade history yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
