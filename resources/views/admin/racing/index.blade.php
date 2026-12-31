@extends('layouts.admin')

@section('title', 'Tail Wind 3D Racing Control Center')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="mb-1 fw-bold"><i class="fa-solid fa-flag-checkered text-warning me-2"></i>Tail Wind 3D Racing Control Center</h3>
            <p class="text-muted mb-0">Manage Breeze Cup tracks (Storm Coast, Harbor Sunset, Red Highlands), laps, rewards, and Live Room races.</p>
        </div>
        <a href="{{ url('/racing') }}" target="_blank" class="btn btn-warning text-dark fw-bold">
            <i class="fa-solid fa-play me-1"></i> Launch 3D Racing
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
                <div class="text-muted small">Total Races</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total_races']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Finished Races</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['finished_races']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">1st Place Wins</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['first_places']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Record Top Speed</div>
                <div class="fs-3 fw-bold text-info">{{ $stats['top_speed'] }} km/h</div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Race Configuration</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.racing.settings') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Display Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $game->name) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Default Track</label>
                    <select name="default_track" class="form-select">
                        <option value="storm_coast" {{ $game->default_track === 'storm_coast' ? 'selected' : '' }}>Storm Coast (Day)</option>
                        <option value="storm_sunset" {{ $game->default_track === 'storm_sunset' ? 'selected' : '' }}>Harbor Sunset</option>
                        <option value="red_highlands" {{ $game->default_track === 'red_highlands' ? 'selected' : '' }}>Red Highlands (Night)</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label fw-semibold">Laps</label>
                    <input type="number" name="default_laps" min="1" max="5" class="form-control" value="{{ old('default_laps', $game->default_laps) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Cars (4–12)</label>
                    <input type="number" name="total_cars" min="4" max="12" class="form-control" value="{{ old('total_cars', $game->total_cars) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Difficulty</label>
                    <select name="difficulty" class="form-select">
                        <option value="easy" {{ $game->difficulty === 'easy' ? 'selected' : '' }}>Easy</option>
                        <option value="medium" {{ $game->difficulty === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="hard" {{ $game->difficulty === 'hard' ? 'selected' : '' }}>Hard</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Entry Fee (Coins)</label>
                    <input type="number" name="entry_fee" min="0" class="form-control" value="{{ old('entry_fee', $game->entry_fee) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Winner Reward (Coins)</label>
                    <input type="number" name="winner_reward" min="0" class="form-control" value="{{ old('winner_reward', $game->winner_reward) }}">
                </div>
                <div class="col-md-6 d-flex align-items-end gap-4 pb-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="rcActive" {{ $game->is_active ? 'checked' : '' }}>
                        <label class="form-check-label" for="rcActive">Active</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="rcLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                        <label class="form-check-label" for="rcLive">Show in Live Room</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_in_voice_room" value="1" id="rcVoice" {{ $game->show_in_voice_room ? 'checked' : '' }}>
                        <label class="form-check-label" for="rcVoice">Show in Voice Room</label>
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success fw-semibold px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Recent Races</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Track</th>
                        <th>Player</th>
                        <th>Position</th>
                        <th>Top Speed</th>
                        <th>Turbos</th>
                        <th>Points</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($matches as $m)
                        <tr>
                            <td class="fw-semibold">{{ $m->match_code }}</td>
                            <td>{{ $m->track_name }} ({{ $m->laps }} Laps)</td>
                            <td>{{ $m->player_name }}</td>
                            <td>
                                @if($m->finish_position)
                                    <span class="badge {{ $m->finish_position === 1 ? 'bg-warning text-dark' : 'bg-primary' }}">#{{ $m->finish_position }}</span>
                                @else — @endif
                            </td>
                            <td>{{ $m->top_speed_kmh }} km/h</td>
                            <td>⚡ {{ $m->turbos_collected }}</td>
                            <td class="fw-bold text-success">+{{ $m->cup_points }}</td>
                            <td><span class="badge {{ $m->status === 'finished' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($m->status) }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.racing.matches.destroy', $m) }}" onsubmit="return confirm('Delete this race?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No races recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($matches->hasPages())
            <div class="card-footer bg-white">{{ $matches->links() }}</div>
        @endif
    </div>
</div>
@endsection
