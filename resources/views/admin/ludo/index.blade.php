@extends('layouts.admin')

@section('title', 'Ludo Multiplayer Control Center')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-dice text-danger me-2"></i>Ludo Multiplayer — Live Streaming Control Center</h1>
            <p class="text-muted small mb-0">Server-authoritative 2–4 player Ludo rooms, Reverb real-time sync, independent Flutter App &amp; Live Room visibility, rules &amp; match audit.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('/ludo') }}" target="_blank" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">
                <i class="fa-solid fa-play me-1"></i> Open Playable Ludo Board
            </a>
            <a href="{{ route('admin.games.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-gamepad me-1"></i> All Games
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- KPI Dashboard Cards (SRS 13.1) -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Rooms</div>
                <div class="fs-3 fw-bold">{{ number_format($stats['total_rooms']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Active Matches</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['active_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Completed</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['completed_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Players</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($stats['total_players']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Online Now</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['active_players']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Daily Matches</div>
                <div class="fs-3 fw-bold text-danger">{{ number_format($stats['daily_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Waiting Rooms</div>
                <div class="fs-4 fw-bold text-secondary">{{ number_format($stats['waiting_rooms'] ?? 0) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Spectators</div>
                <div class="fs-4 fw-bold text-info">{{ number_format($stats['total_spectators'] ?? 0) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">In-Game Gifts (Coins)</div>
                <div class="fs-4 fw-bold text-warning">{{ number_format($stats['total_gift_coins'] ?? 0) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Pending Reports</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format($stats['pending_reports'] ?? 0) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left: Game Settings, Visibility & Rules (SRS 13.2, 13.3, 13.7) -->
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.ludo.settings') }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
                @csrf
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Game Visibility &amp; Rules Engine</span>
                    <span class="badge bg-{{ $game->status === 'active' ? 'success' : 'secondary' }} text-uppercase">{{ $game->status }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Game Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $game->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ $game->description }}</textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Master Status</label>
                            <select name="status" class="form-select">
                                <option value="active" {{ $game->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="disabled" {{ $game->status === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                <option value="maintenance" {{ $game->status === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Thumbnail Upload</label>
                            <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <!-- Independent Visibility Toggles (SRS 13.7) -->
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2 text-dark">Independent Visibility Toggles</div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="show_in_flutter_app" value="1" id="swApp" {{ $game->show_in_flutter_app ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="swApp">Show in Flutter App (Games Center)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="swLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="swLive">Show in Live Room (Host &amp; Viewers)</label>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Min Players</label>
                            <input type="number" name="min_players" class="form-control" min="2" max="4" value="{{ $rules['min_players'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Max Players</label>
                            <input type="number" name="max_players" class="form-control" min="2" max="4" value="{{ $rules['max_players'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Turn Timeout (sec)</label>
                            <input type="number" name="turn_timeout_seconds" class="form-control" min="10" max="120" value="{{ $rules['turn_timeout_seconds'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Disconnect Timeout (sec)</label>
                            <input type="number" name="disconnect_timeout_s" class="form-control" min="15" max="300" value="{{ $rules['disconnect_timeout_s'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Winner XP (Non-Monetary)</label>
                            <input type="number" name="winner_xp" class="form-control" min="0" max="5000" value="{{ $rules['winner_xp'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Participation XP</label>
                            <input type="number" name="participation_xp" class="form-control" min="0" max="2000" value="{{ $rules['participation_xp'] }}">
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2 text-dark">Game Modes &amp; Live Features</div>
                        <div class="row g-1">
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_2p" value="1" id="m2p" {{ ($rules['enable_2p'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="m2p">1 vs 1 (2P)</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_3p" value="1" id="m3p" {{ ($rules['enable_3p'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="m3p">3 Players</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_4p" value="1" id="m4p" {{ ($rules['enable_4p'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="m4p">4 Players FFA</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_2v2" value="1" id="m2v2" {{ ($rules['enable_2v2'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-bold text-primary" for="m2v2">2 vs 2 Team</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="auto_skip_enabled" value="1" id="mSkip" {{ ($rules['auto_skip_enabled'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="mSkip">Auto-Skip Timer</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="reconnect_enabled" value="1" id="mRec" {{ ($rules['reconnect_enabled'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="mRec">Reconnect</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="gifts_enabled" value="1" id="mGift" {{ ($rules['gifts_enabled'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="mGift">Live Gifts</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="chat_enabled" value="1" id="mChat" {{ ($rules['chat_enabled'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="mChat">Live Chat</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2 text-dark">Classic Ludo Rules</div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="extra_turn_on_6" value="1" id="r6" {{ $rules['extra_turn_on_6'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="r6">Extra Turn on Rolling 6</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="extra_turn_on_capture" value="1" id="rCapTurn" {{ $rules['extra_turn_on_capture'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="rCapTurn">Extra Turn on Token Capture</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="extra_turn_on_home" value="1" id="rHomeTurn" {{ $rules['extra_turn_on_home'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="rHomeTurn">Extra Turn on Reaching Final Home</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="exact_home_rule" value="1" id="rExact" {{ $rules['exact_home_rule'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="rExact">Exact Number Required to Enter Home</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="three_sixes_forfeit" value="1" id="r36" {{ $rules['three_sixes_forfeit'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="r36">Three Consecutive 6s Forfeit Turn</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="safe_zones_enabled" value="1" id="rSafe" {{ $rules['safe_zones_enabled'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="rSafe">Safe Star Zones Protect Tokens</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="capture_enabled" value="1" id="rCap" {{ $rules['capture_enabled'] ? 'checked' : '' }}>
                            <label class="form-check-label small" for="rCap">Opponent Capture Enabled</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Ludo Settings &amp; Rules
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Active Rooms, Match Monitoring & Leaderboard (SRS 13.4, 13.5, 13.6) -->
        <div class="col-lg-7 d-flex flex-column gap-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-door-open text-success me-2"></i>Live &amp; Recent Ludo Rooms
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Room</th>
                                <th>Host / Live ID</th>
                                <th>Type</th>
                                <th>Players</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rooms as $r)
                            <tr>
                                <td><span class="badge bg-dark font-monospace">{{ $r->room_code }}</span></td>
                                <td>
                                    <div class="fw-semibold">{{ $r->host?->name ?? 'User #'.$r->host_id }}</div>
                                    @if($r->live_room_id)
                                        <span class="text-muted" style="font-size:11px;">Live: {{ $r->live_room_id }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-info text-dark text-uppercase">{{ $r->room_type }}</span></td>
                                <td>{{ $r->players->count() }} / {{ $r->max_players }}</td>
                                <td>
                                    <span class="badge bg-{{ $r->status === 'playing' ? 'success' : ($r->status === 'waiting' ? 'warning text-dark' : 'secondary') }}">
                                        {{ strtoupper($r->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if(in_array($r->status, ['waiting', 'playing']))
                                    <form method="POST" action="{{ route('admin.ludo.rooms.close', $r->id) }}" onsubmit="return confirm('Close this Ludo room?')">
                                        @csrf
                                        <button class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0" style="font-size:11px;">Close</button>
                                    </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No Ludo multiplayer rooms yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-trophy text-warning me-2"></i>Top Ludo Players (Non-Monetary XP Ranking)
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr><th>#</th><th>Player</th><th>Matches</th><th>Wins</th><th>Captures</th><th>XP</th></tr>
                        </thead>
                        <tbody>
                            @forelse($leaderboard as $i => $row)
                            <tr>
                                <td class="fw-bold">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td>{{ $row->total_matches }}</td>
                                <td class="text-success fw-bold">{{ $row->total_wins }}</td>
                                <td>{{ $row->total_captures }}</td>
                                <td><span class="badge bg-warning text-dark">+{{ $row->total_xp }} XP</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No completed matches yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
