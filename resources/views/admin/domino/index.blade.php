@extends('layouts.admin')

@section('title', 'Domino Block — Control Center')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-dice-six text-warning me-2"></i>Domino Block — Control Center</h1>
            <p class="text-muted small mb-0">Manage 2, 3 &amp; 4-player Domino Block matches, goal points (100 / 150 / 200), and independent Flutter App / Live Room visibility.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('/domino') }}" target="_blank" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">
                <i class="fa-solid fa-play me-1"></i> Open Playable Domino Block
            </a>
            <a href="{{ route('admin.games.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-gamepad me-1"></i> All Games
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Matches</div>
                <div class="fs-3 fw-bold">{{ number_format($stats['total_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Active Now</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['active_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Completed</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['completed_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Today</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['daily_matches']) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.domino.settings') }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
                @csrf
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="fa-solid fa-sliders text-warning me-2"></i>Game Settings &amp; Visibility</span>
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
                            <label class="form-label small fw-bold">Default Goal (PTS)</label>
                            <select name="default_goal" class="form-select">
                                <option value="100" {{ $game->default_goal == 100 ? 'selected' : '' }}>100 Points</option>
                                <option value="150" {{ $game->default_goal == 150 ? 'selected' : '' }}>150 Points</option>
                                <option value="200" {{ $game->default_goal == 200 ? 'selected' : '' }}>200 Points</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Master Status</label>
                            <select name="status" class="form-select">
                                <option value="active" {{ $game->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="disabled" {{ $game->status === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                <option value="maintenance" {{ $game->status === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Thumbnail Upload</label>
                        <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2 text-dark">Independent Visibility</div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="show_in_flutter_app" value="1" id="domApp" {{ $game->show_in_flutter_app ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="domApp">Show in Flutter App (Games Center)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="domLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="domLive">Show in Live Room</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning text-dark w-100 rounded-pill fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Domino Block Settings
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-trophy text-warning me-2"></i>Recent Domino Block Matches
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Match</th>
                                <th>Players / Goal</th>
                                <th>Winner / Score</th>
                                <th>Rounds</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($matches as $m)
                            <tr>
                                <td><span class="badge bg-dark font-monospace">{{ $m->match_code }}</span></td>
                                <td>{{ $m->player_count }}P • {{ $m->goal_points }} PTS</td>
                                <td>
                                    @if($m->winner_name)
                                        <strong>{{ $m->winner_name }}</strong> ({{ $m->final_score }} PTS)
                                    @else
                                        <span class="text-muted">In progress</span>
                                    @endif
                                </td>
                                <td>{{ $m->rounds_played }}</td>
                                <td><span class="badge bg-{{ $m->status === 'playing' ? 'success' : ($m->status === 'finished' ? 'primary' : 'secondary') }}">{{ ucfirst($m->status) }}</span></td>
                                <td>
                                    @if($m->status === 'playing')
                                    <form method="POST" action="{{ route('admin.domino.matches.close', $m->id) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0">Close</button>
                                    </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No Domino matches recorded yet. Click "Open Playable Domino Block" to test!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
