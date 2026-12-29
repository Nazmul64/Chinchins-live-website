@extends('layouts.admin')

@section('title', 'Games Management Center')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-gamepad text-primary me-2"></i>Games Center ({{ $stats['total_games'] }} Games from F:\game)</h1>
            <p class="text-muted small mb-0">Independent Master Status, Flutter App &amp; Live Room toggles, Gameplay Capabilities, Free-Play XP &amp; Live Session Analytics.</p>
        </div>
        <a href="{{ route('games.lobby') }}" target="_blank" class="btn btn-primary rounded-pill px-4" style="background:linear-gradient(135deg,#7c3aed,#ec4899);border:none;">
            <i class="fa-solid fa-play me-1"></i> Open Frontend Games Lobby
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Top KPI & Social Gaming Analytics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total / Master Active</div>
                <div class="fs-3 fw-bold">{{ $stats['total_games'] }} <small class="fs-6 text-success">({{ $stats['master_active'] }} active)</small></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Flutter App / Live Room</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['active_games'] }} <small class="fs-6 text-muted">/ {{ $stats['live_games'] }} Live</small></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Live &amp; Social Sessions</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($stats['total_sessions']) }} <small class="fs-6 text-muted">({{ $stats['host_sessions'] }} Host)</small></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Players &amp; Social XP</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['total_players']) }} <small class="fs-6 text-warning">{{ number_format($stats['total_xp_awarded']) }} XP</small></div>
            </div>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            @foreach(['all' => 'All ('.$stats['total_games'].')', 'slot' => 'Slots', 'dice' => 'Dice', 'card' => 'Cards', 'lottery' => 'Lottery', 'crash' => 'Crash'] as $ck => $cl)
                <a href="{{ route('admin.games.index', ['category' => $ck, 'search' => $search]) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $category === $ck ? 'text-white' : 'btn-light border text-muted' }}"
                   style="{{ $category === $ck ? 'background:#7c3aed;' : '' }}">{{ $cl }}</a>
            @endforeach
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="category" value="{{ $category }}">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search game...">
            <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Search</button>
        </form>
    </div>

    <!-- Bulk Checkmark Selection Form -->
    <form method="POST" action="{{ route('admin.games.bulk-visibility') }}">
        @csrf
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-4">
                <div class="fw-bold"><i class="fa-solid fa-check-double text-success me-2"></i>Master Status &amp; Independent Visibility Controls</div>
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-semibold">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Visibility Settings
                </button>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach($games as $g)
                    @php
                        $gPayload = [
                            'id'                       => $g->id,
                            'name'                     => $g->name,
                            'description'              => $g->description,
                            'thumbnail_preview'        => !empty($g->thumbnail_url)
                                ? (str_starts_with($g->thumbnail_url, 'http') ? $g->thumbnail_url : asset($g->thumbnail_url)) . ($g->thumbnail_updated_at ? '?v=' . $g->thumbnail_updated_at->timestamp : '')
                                : '',
                            'rtp_percentage'           => (float) $g->rtp_percent,
                            'min_bet_coins'            => (int) $g->min_bet_coins,
                            'max_bet_coins'            => (int) $g->max_bet_coins,
                            'sort_order'               => (int) $g->sort_order,
                            'is_master_active'         => (bool) ($g->is_master_active ?? true),
                            'is_featured'              => (bool) $g->is_featured,
                            'supports_solo'            => (bool) $g->supports_solo,
                            'supports_1v1'             => (bool) $g->supports_1v1,
                            'supports_multiplayer'     => (bool) $g->supports_multiplayer,
                            'supports_spectator'       => (bool) $g->supports_spectator,
                            'supports_shared_session'  => (bool) $g->supports_shared_session,
                            'max_participants'         => (int) $g->max_participants,
                            'daily_play_limit'         => (int) ($g->daily_play_limit ?? 0),
                            'allow_host_start'         => (bool) $g->allow_host_start,
                            'allow_viewers_join'       => (bool) $g->allow_viewers_join,
                            'allow_host_participate'   => (bool) $g->allow_host_participate,
                            'waiting_time_seconds'     => (int) $g->waiting_time_seconds,
                            'session_duration_seconds' => (int) $g->session_duration_seconds,
                            'reconnection_support'     => (bool) $g->reconnection_support,
                            'free_play_mode'           => (bool) $g->free_play_mode,
                            'disable_coin_wagering'    => (bool) $g->disable_coin_wagering,
                            'enable_xp'                => (bool) $g->enable_xp,
                            'winner_xp'                => (int) $g->winner_xp,
                            'participation_xp'         => (int) $g->participation_xp,
                            'host_xp'                  => (int) $g->host_xp,
                            'leaderboard_eligible'     => (bool) $g->leaderboard_eligible,
                        ];
                    @endphp
                    <div class="col-md-4 col-lg-3">
                        <div class="border rounded-4 overflow-hidden h-100 d-flex flex-column shadow-sm bg-white {{ !($g->is_master_active ?? true) ? 'opacity-50' : '' }}">
                            <div class="position-relative text-white" style="background:#0f172a;">
                                @php
                                    $cardThumb = !empty($g->thumbnail_url)
                                        ? (str_starts_with($g->thumbnail_url, 'http') ? $g->thumbnail_url : asset($g->thumbnail_url)) . ($g->thumbnail_updated_at ? '?v=' . $g->thumbnail_updated_at->timestamp : '')
                                        : '';
                                @endphp
                                @if($cardThumb !== '')
                                    <img id="gameThumbImg_{{ $g->id }}" src="{{ $cardThumb }}"
                                         alt="{{ $g->name }}"
                                         style="width:100%;height:170px;display:block;object-fit:cover;">
                                @else
                                    <img id="gameThumbImg_{{ $g->id }}" src="" alt="{{ $g->name }}" style="width:100%;height:170px;display:none;object-fit:cover;">
                                    <div id="gameThumbFallback_{{ $g->id }}" class="d-flex align-items-center justify-content-center" style="background:{{ $g->banner_gradient }};height:170px;font-size:48px;">{{ $g->icon_emoji ?: '🎮' }}</div>
                                @endif
                                <button type="button"
                                        class="btn btn-sm btn-warning rounded-pill position-absolute bottom-0 end-0 m-2 shadow fw-bold"
                                        style="font-size:10px;padding:3px 9px;"
                                        title="Upload New Game Image"
                                        onclick="triggerQuickThumbUpload({{ $g->id }})">
                                    <i class="fa-solid fa-camera me-1"></i>Change Image
                                </button>
                                <input type="file"
                                       id="quickThumbInput_{{ $g->id }}"
                                       accept="image/png,image/jpeg,image/webp,image/gif"
                                       class="d-none"
                                       onchange="uploadQuickGameThumb({{ $g->id }}, this)">
                                <div class="position-absolute top-0 start-0 m-2 d-flex gap-1">
                                    @if($g->free_play_mode)
                                        <span class="badge bg-success shadow-sm" style="font-size:9px;">FREE PLAY</span>
                                    @endif
                                    @if($g->supports_multiplayer)
                                        <span class="badge bg-info text-dark shadow-sm" style="font-size:9px;">MULTI</span>
                                    @elseif($g->supports_1v1)
                                        <span class="badge bg-warning text-dark shadow-sm" style="font-size:9px;">1v1</span>
                                    @endif
                                </div>
                                <span class="badge bg-dark bg-opacity-75 text-uppercase position-absolute top-0 end-0 m-2 shadow-sm" style="font-size:10px;">{{ $g->category }}</span>
                            </div>
                            <div class="px-3 pt-2 pb-1 border-bottom bg-light">
                                <div class="fw-bold small text-dark text-truncate">{{ $g->icon_emoji ?: '🎮' }} {{ $g->name }}</div>
                            </div>
                            <div class="p-3 flex-grow-1 small">
                                <div class="d-flex justify-content-between text-muted mb-2" style="font-size:11px;">
                                    <span>RTP: <strong class="text-dark">{{ $g->rtp_percent }}%</strong></span>
                                    <span>XP: <strong class="text-success">+{{ $g->participation_xp }}/{{ $g->winner_xp }}</strong></span>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="master_ids[]" value="{{ $g->id }}" id="mst_{{ $g->id }}" {{ ($g->is_master_active ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold text-success" for="mst_{{ $g->id }}">Master Active</label>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="active_ids[]" value="{{ $g->id }}" id="act_{{ $g->id }}" {{ $g->is_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="act_{{ $g->id }}">Show in Flutter App</label>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="live_ids[]" value="{{ $g->id }}" id="live_{{ $g->id }}" {{ $g->show_in_live_room ? 'checked' : '' }}>
                                    <label class="form-check-label text-muted" for="live_{{ $g->id }}">Show in Live Room</label>
                                </div>
                            </div>
                            <div class="p-2 border-top bg-light d-flex justify-content-between gap-1">
                                <a href="{{ $g->effective_launch_url }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1" style="font-size:11px;">
                                    <i class="fa-solid fa-play me-1"></i>Play Game
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:11px;" data-game='@json($gPayload)' onclick="openEditGame(this)">
                                    <i class="fa-solid fa-sliders"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </form>

    <!-- Recent Live & Social Game Sessions -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h6 class="fw-bold mb-3"><i class="fa-solid fa-tower-broadcast text-primary me-2"></i>Recent Live Room &amp; Social Game Sessions</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="table-light text-uppercase text-muted">
                    <tr>
                        <th>Session UID</th>
                        <th>Game</th>
                        <th>Host</th>
                        <th>Live Room</th>
                        <th>Mode</th>
                        <th>Players</th>
                        <th>Status</th>
                        <th>Started</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSessions as $s)
                    <tr>
                        <td class="fw-semibold">{{ $s->session_uid }}</td>
                        <td>{{ $s->game?->icon_emoji }} {{ $s->game?->name ?? '#'.$s->game_id }}</td>
                        <td>{{ $s->host?->display_name ?? 'User #'.$s->host_id }}</td>
                        <td>{{ $s->live_room_id ? 'Room #'.$s->live_room_id : 'Game Center' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $s->gameplay_mode }}</span></td>
                        <td>{{ $s->participants_count }} / {{ $s->max_participants }}</td>
                        <td><span class="badge bg-{{ $s->status === 'running' ? 'success' : ($s->status === 'completed' ? 'primary' : 'secondary') }}">{{ ucfirst($s->status) }}</span></td>
                        <td class="text-muted">{{ $s->created_at?->diffForHumans() }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No social/live game sessions yet. Launch a game from Flutter App or Live Room!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Expanded Game Configuration Modal (Section 13) -->
<div class="modal fade" id="editGameModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="editGameForm" method="POST" enctype="multipart/form-data" class="modal-content rounded-4 border-0">
            @csrf @method('PUT')
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Configure Game Settings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold text-primary small text-uppercase mb-2">1. General Settings &amp; Game Image</h6>
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="border rounded-3 overflow-hidden bg-dark d-flex align-items-center justify-content-center" style="height:105px;">
                            <img id="egThumbPreview" src="" alt="Preview" style="width:100%;height:100%;object-fit:cover;display:none;">
                            <span id="egThumbEmpty" class="text-white-50 small">No Image</span>
                        </div>
                    </div>
                    <div class="col-md-8 d-flex flex-column justify-content-center">
                        <label class="form-label small fw-semibold mb-1">Upload Game Thumbnail (PNG / JPG / WebP, max 5MB)</label>
                        <input type="file" name="thumbnail_file" id="egThumbFile" accept="image/png,image/jpeg,image/webp,image/gif" class="form-control form-control-sm" onchange="previewModalThumb(this)">
                        <div class="form-text" style="font-size:11px;">Instantly updates the image in Admin Panel, Web Lobby &amp; Flutter Games Center.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Game Name</label>
                        <input type="text" name="name" id="egName" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" min="0" name="sort_order" id="egSort" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-3 pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_master_active" value="1" id="egMaster">
                            <label class="form-check-label small fw-bold" for="egMaster">Active</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="egFeatured">
                            <label class="form-check-label small" for="egFeatured">Featured</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description</label>
                        <input type="text" name="description" id="egDesc" class="form-control form-control-sm" placeholder="Short game description...">
                    </div>
                </div>

                <h6 class="fw-bold text-primary small text-uppercase mb-2">2. Gameplay Modes &amp; Capabilities</h6>
                <div class="row g-2 mb-3">
                    <div class="col-12 d-flex flex-wrap gap-3">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="supports_solo" value="1" id="egSolo"><label class="form-check-label small" for="egSolo">Solo Mode</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="supports_1v1" value="1" id="eg1v1"><label class="form-check-label small" for="eg1v1">1 vs 1 Mode</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="supports_multiplayer" value="1" id="egMulti"><label class="form-check-label small" for="egMulti">Multiplayer</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="supports_shared_session" value="1" id="egShared"><label class="form-check-label small" for="egShared">Shared Session</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="supports_spectator" value="1" id="egSpec"><label class="form-check-label small" for="egSpec">Spectator Mode</label></div>
                    </div>
                </div>

                <h6 class="fw-bold text-primary small text-uppercase mb-2">3. Live Room Settings</h6>
                <div class="row g-2 mb-3">
                    <div class="col-12 d-flex flex-wrap gap-3 mb-1">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="allow_host_start" value="1" id="egHostStart"><label class="form-check-label small" for="egHostStart">Allow Host Start</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="allow_viewers_join" value="1" id="egViewerJoin"><label class="form-check-label small" for="egViewerJoin">Allow Viewers Join</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="allow_host_participate" value="1" id="egHostPart"><label class="form-check-label small" for="egHostPart">Allow Host Participate</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="reconnection_support" value="1" id="egReconnect"><label class="form-check-label small" for="egReconnect">Reconnection Support</label></div>
                    </div>
                    <div class="col-md-3"><label class="form-label small">Max Participants</label><input type="number" min="1" max="100" name="max_participants" id="egMaxP" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">Daily Limit (0=∞)</label><input type="number" min="0" max="1000" name="daily_play_limit" id="egDailyLim" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">Waiting Time (sec)</label><input type="number" min="5" max="120" name="waiting_time_seconds" id="egWait" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">Duration (sec)</label><input type="number" min="30" max="3600" name="session_duration_seconds" id="egDur" class="form-control form-control-sm"></div>
                </div>

                <h6 class="fw-bold text-primary small text-uppercase mb-2">4. Free Play, Social Rewards &amp; Economy</h6>
                <div class="row g-2">
                    <div class="col-12 d-flex flex-wrap gap-3 mb-1">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="free_play_mode" value="1" id="egFree"><label class="form-check-label small fw-semibold text-success" for="egFree">Free Play Mode</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="disable_coin_wagering" value="1" id="egNoWager"><label class="form-check-label small" for="egNoWager">Disable Coin Wagering</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="enable_xp" value="1" id="egXp"><label class="form-check-label small" for="egXp">Enable XP</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="leaderboard_eligible" value="1" id="egLb"><label class="form-check-label small" for="egLb">Leaderboard Eligible</label></div>
                    </div>
                    <div class="col-md-4"><label class="form-label small">Winner XP</label><input type="number" min="0" name="winner_xp" id="egWinXp" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small">Participation XP</label><input type="number" min="0" name="participation_xp" id="egPartXp" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small">Host XP</label><input type="number" min="0" name="host_xp" id="egHostXp" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small">RTP %</label><input type="number" step="0.1" min="10" max="99" name="rtp_percentage" id="egRtp" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small">Min Bet</label><input type="number" min="1" name="min_bet_coins" id="egMin" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small">Max Bet</label><input type="number" min="1" name="max_bet_coins" id="egMax" class="form-control form-control-sm" required></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Save Configuration</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditGame(btn) {
    const g = JSON.parse(btn.getAttribute('data-game'));
    document.getElementById('egName').value = g.name || '';
    document.getElementById('egDesc').value = g.description || '';
    document.getElementById('egThumbFile').value = '';
    const prev = document.getElementById('egThumbPreview');
    const empty = document.getElementById('egThumbEmpty');
    if (g.thumbnail_preview) {
        prev.src = g.thumbnail_preview;
        prev.style.display = 'block';
        empty.style.display = 'none';
    } else {
        prev.style.display = 'none';
        empty.style.display = 'inline';
    }
    document.getElementById('egSort').value = g.sort_order || 0;
    document.getElementById('egMaster').checked = !!g.is_master_active;
    document.getElementById('egFeatured').checked = !!g.is_featured;
    document.getElementById('egSolo').checked = !!g.supports_solo;
    document.getElementById('eg1v1').checked = !!g.supports_1v1;
    document.getElementById('egMulti').checked = !!g.supports_multiplayer;
    document.getElementById('egShared').checked = !!g.supports_shared_session;
    document.getElementById('egSpec').checked = !!g.supports_spectator;
    document.getElementById('egHostStart').checked = !!g.allow_host_start;
    document.getElementById('egViewerJoin').checked = !!g.allow_viewers_join;
    document.getElementById('egHostPart').checked = !!g.allow_host_participate;
    document.getElementById('egReconnect').checked = !!g.reconnection_support;
    document.getElementById('egMaxP').value = g.max_participants || 1;
    document.getElementById('egDailyLim').value = g.daily_play_limit ?? 0;
    document.getElementById('egWait').value = g.waiting_time_seconds || 20;
    document.getElementById('egDur').value = g.session_duration_seconds || 180;
    document.getElementById('egFree').checked = !!g.free_play_mode;
    document.getElementById('egNoWager').checked = !!g.disable_coin_wagering;
    document.getElementById('egXp').checked = !!g.enable_xp;
    document.getElementById('egLb').checked = !!g.leaderboard_eligible;
    document.getElementById('egWinXp').value = g.winner_xp ?? 50;
    document.getElementById('egPartXp').value = g.participation_xp ?? 15;
    document.getElementById('egHostXp').value = g.host_xp ?? 25;
    document.getElementById('egRtp').value = g.rtp_percentage || 95;
    document.getElementById('egMin').value = g.min_bet_coins || 10;
    document.getElementById('egMax').value = g.max_bet_coins || 10000;
    document.getElementById('editGameForm').action = "{{ url('/admin/games') }}/" + g.id;
    new bootstrap.Modal(document.getElementById('editGameModal')).show();
}

function previewModalThumb(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const prev = document.getElementById('egThumbPreview');
        const empty = document.getElementById('egThumbEmpty');
        prev.src = e.target.result;
        prev.style.display = 'block';
        empty.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}

function triggerQuickThumbUpload(gameId) {
    const inp = document.getElementById('quickThumbInput_' + gameId);
    if (inp) inp.click();
}

async function uploadQuickGameThumb(gameId, input) {
    if (!input.files || !input.files[0]) return;
    const fd = new FormData();
    fd.append('thumbnail_file', input.files[0]);
    fd.append('_token', "{{ csrf_token() }}");

    try {
        const res = await fetch("{{ url('/admin/games') }}/" + gameId + "/thumbnail", {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const data = await res.json();
        if (res.ok && data.success) {
            const img = document.getElementById('gameThumbImg_' + gameId);
            const fb = document.getElementById('gameThumbFallback_' + gameId);
            if (img) {
                img.src = data.thumbnail_url;
                img.style.display = 'block';
            }
            if (fb) fb.style.display = 'none';
            alert(data.message || 'Game image updated!');
        } else {
            alert(data.message || 'Image upload failed.');
        }
    } catch (e) {
        alert('Upload error: ' + e.message);
    } finally {
        input.value = '';
    }
}
</script>
@endsection
