@extends('layouts.admin')

@section('title', 'Carrom & Interactive Live Games')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-bullseye text-warning me-2"></i>Carrom &amp; Interactive Live Games (BIGO Style)</h1>
            <p class="text-muted small mb-0">Server-authoritative 1v1 &amp; 2v2 Carrom Physics, Video Live Room + Voice Room integration, Spectators &amp; Reverb Sync.</p>
        </div>
        <a href="{{ url('/carrom') }}" target="_blank" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">
            <i class="fa-solid fa-play me-1"></i> Open Playable Carrom Board
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Monitoring KPIs (SRS 12) -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Active Rooms</div><div class="fs-3 fw-bold text-primary">{{ $stats['active_rooms'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Total Players</div><div class="fs-3 fw-bold text-info">{{ $stats['total_players'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Spectators</div><div class="fs-3 fw-bold text-warning">{{ $stats['total_spectators'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Ongoing Matches</div><div class="fs-3 fw-bold text-success">{{ $stats['ongoing_matches'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Completed</div><div class="fs-3 fw-bold">{{ $stats['completed_matches'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small">Cancelled</div><div class="fs-3 fw-bold text-danger">{{ $stats['cancelled_matches'] }}</div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.interactive-games.config') }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
                @csrf
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-sliders text-primary me-2"></i>Carrom Configuration &amp; Independent Visibility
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
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Game Thumbnail</label>
                        <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2">Independent Availability Toggles</div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="igEn" {{ $game->is_enabled ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-success" for="igEn">Master Enabled</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="show_in_flutter_app" value="1" id="igApp" {{ $game->show_in_flutter_app ? 'checked' : '' }}>
                            <label class="form-check-label" for="igApp">Show in Flutter App (Games Center)</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="igLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                            <label class="form-check-label" for="igLive">Show in Video Live Room</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="show_in_voice_room" value="1" id="igVoice" {{ $game->show_in_voice_room ? 'checked' : '' }}>
                            <label class="form-check-label" for="igVoice">Show in Voice Chat Room</label>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small fw-bold">Min Players</label><input type="number" name="min_players" class="form-control" min="2" max="4" value="{{ $game->min_players }}"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Max Players</label><input type="number" name="max_players" class="form-control" min="2" max="4" value="{{ $game->max_players }}"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Game Duration (s)</label><input type="number" name="game_duration_seconds" class="form-control" value="{{ $game->game_duration_seconds }}"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Turn Duration (s)</label><input type="number" name="turn_duration_seconds" class="form-control" value="{{ $game->turn_duration_seconds }}"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Reconnect Timeout (s)</label><input type="number" name="reconnection_timeout_seconds" class="form-control" value="{{ $game->reconnection_timeout_seconds }}"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Spectator Limit</label><input type="number" name="spectator_limit" class="form-control" value="{{ $game->spectator_limit }}"></div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-tower-broadcast text-success me-2"></i>Live Interactive Game Rooms (Video &amp; Voice)
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr><th>Room</th><th>Host</th><th>Context</th><th>Mode</th><th>Players / Spec</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @forelse($rooms as $r)
                            <tr>
                                <td><span class="badge bg-dark font-monospace">{{ $r->room_code }}</span></td>
                                <td class="fw-semibold">{{ $r->host?->name ?? '#'.$r->host_id }}</td>
                                <td><span class="badge bg-info text-dark">{{ $r->context_type }}</span></td>
                                <td><span class="badge bg-warning text-dark">{{ strtoupper($r->mode_key) }}</span></td>
                                <td>{{ $r->players->count() }}/{{ $r->max_players }} • 👁️ {{ $r->spectators->count() }}</td>
                                <td><span class="badge bg-{{ $r->status === 'playing' ? 'success' : ($r->status === 'waiting' ? 'primary' : 'secondary') }}">{{ strtoupper($r->status) }}</span></td>
                                <td>
                                    @if(in_array($r->status, ['waiting', 'playing', 'paused']))
                                    <form method="POST" action="{{ route('admin.interactive-games.rooms.close', $r->id) }}" onsubmit="return confirm('Close this room?')">
                                        @csrf
                                        <button class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0" style="font-size:11px;">Close</button>
                                    </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No interactive Carrom rooms yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
