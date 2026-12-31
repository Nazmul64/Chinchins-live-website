@extends('layouts.admin')

@section('title', 'Live Gaming Integration Center')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="mb-1 fw-bold"><i class="fa-solid fa-gamepad text-primary me-2"></i>Live Streaming Gaming Center</h3>
            <p class="text-muted mb-0">Monitor real-time Live Room gaming sessions, Host/Guest seats, Agora/LiveKit RTC reuse, and enabled multiplayer games.</p>
        </div>
        <a href="{{ route('admin.games.index') }}" class="btn btn-primary fw-semibold">
            <i class="fa-solid fa-sliders me-1"></i> Manage All Games
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total Gaming Sessions</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total_sessions']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Active Live Gaming Rooms</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['active_rooms']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total Seated Players</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($stats['total_players']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Most Popular Live Game</div>
                <div class="fs-5 fw-bold text-warning mt-1">{{ $stats['popular_game'] }}</div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Enabled Live Room Games ({{ $liveGames->count() }})</div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                @foreach($liveGames as $g)
                    <a href="{{ $g->effective_launch_url }}" target="_blank" class="btn btn-sm btn-outline-dark d-flex align-items-center gap-2">
                        <span class="badge bg-primary">#{{ $g->sort_order }}</span>
                        <strong>{{ $g->name }}</strong>
                        <span class="badge bg-success">LIVE</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Live Gaming Sessions (Host + Guest Players + RTC)</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Session</th>
                        <th>Live Room</th>
                        <th>Game &amp; Mode</th>
                        <th>Host</th>
                        <th>Players</th>
                        <th>RTC Provider</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $s)
                        <tr>
                            <td class="fw-semibold">{{ $s->session_uid }}</td>
                            <td><code>{{ $s->live_room_id }}</code></td>
                            <td>{{ $s->game?->name ?? $s->game_type }} <span class="badge bg-light text-dark">{{ $s->game_mode }}</span></td>
                            <td>
                                {{ $s->host?->name ?? ('User #' . $s->host_id) }}
                                <span class="badge {{ $s->host_is_playing ? 'bg-info text-dark' : 'bg-secondary' }}">
                                    {{ $s->host_is_playing ? 'Playing' : 'Moderator' }}
                                </span>
                            </td>
                            <td>{{ $s->current_players }} / {{ $s->max_players }}</td>
                            <td><span class="badge bg-dark text-uppercase">{{ $s->rtc_provider }}</span></td>
                            <td>
                                <span class="badge {{ in_array($s->session_status, ['playing','waiting','inviting']) ? 'bg-success' : 'bg-secondary' }}">
                                    {{ ucfirst($s->session_status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if(!in_array($s->session_status, ['finished','cancelled']))
                                    <form method="POST" action="{{ route('admin.live-gaming.sessions.close', $s) }}" onsubmit="return confirm('Force close this live gaming session?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Close</button>
                                    </form>
                                @else
                                    <span class="text-muted small">Ended</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No Live Room gaming sessions started yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="card-footer bg-white">{{ $sessions->links() }}</div>
        @endif
    </div>
</div>
@endsection
