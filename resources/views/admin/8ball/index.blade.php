@extends('layouts.admin')

@section('title', '8 Ball Pool 3D — Control Center')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-circle-dot text-primary me-2"></i>8 Ball Pool 3D/2D — Control Center</h1>
            <p class="text-muted small mb-0">Manage 3D &amp; 2D camera defaults, Blue/Black/Green table themes, Practice/CPU/2P modes, independent Flutter App &amp; Live Room visibility, and live matches.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('/8ball') }}" target="_blank" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">
                <i class="fa-solid fa-play me-1"></i> Open Playable 8 Ball Pool
            </a>
            <a href="{{ route('admin.games.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-gamepad me-1"></i> All Games
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Matches</div>
                <div class="fs-3 fw-bold">{{ number_format($stats['total_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Active Now</div>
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
                <div class="text-muted small">Total Shots</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($stats['total_shots']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Today</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['daily_matches']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Fouls</div>
                <div class="fs-3 fw-bold text-danger">{{ number_format($stats['total_fouls']) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Settings Form -->
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.8ball.settings') }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
                @csrf
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Game Settings &amp; Visibility</span>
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
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Default Camera View</label>
                            <select name="default_view_mode" class="form-select">
                                <option value="3d" {{ $game->default_view_mode === '3d' ? 'selected' : '' }}>3D Perspective</option>
                                <option value="2d" {{ $game->default_view_mode === '2d' ? 'selected' : '' }}>2D Top-Down</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Default Table Felt</label>
                            <select name="default_table_theme" class="form-select">
                                <option value="blue" {{ $game->default_table_theme === 'blue' ? 'selected' : '' }}>Blue Wood</option>
                                <option value="black" {{ $game->default_table_theme === 'black' ? 'selected' : '' }}>Black Obsidian</option>
                                <option value="green" {{ $game->default_table_theme === 'green' ? 'selected' : '' }}>Classic Green</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold small mb-2 text-dark">Visibility &amp; Game Modes</div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="show_in_flutter_app" value="1" id="ebApp" {{ $game->show_in_flutter_app ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="ebApp">Show in Flutter App (Games Center)</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="ebLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="ebLive">Show in Live Room</label>
                        </div>
                        <div class="row g-1">
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_practice" value="1" id="ebPrac" {{ $game->enable_practice ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="ebPrac">Practice Mode</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_vs_cpu" value="1" id="ebCpu" {{ $game->enable_vs_cpu ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="ebCpu">Vs CPU</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_2p_local" value="1" id="eb2p" {{ $game->enable_2p_local ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="eb2p">2P Local</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_online_multiplayer" value="1" id="ebOn" {{ $game->enable_online_multiplayer ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="ebOn">Live Multiplayer</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save 8 Ball Pool Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Matches Table -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="fa-solid fa-trophy text-warning me-2"></i>Recent 8 Ball Pool Matches
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Match</th>
                                <th>Mode</th>
                                <th>Players</th>
                                <th>Shots / Fouls</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($matches as $m)
                            <tr>
                                <td><span class="badge bg-dark font-monospace">{{ $m->match_code }}</span></td>
                                <td class="text-uppercase fw-semibold">{{ $m->mode }}</td>
                                <td>
                                    <div class="fw-bold">{{ $m->player1_name }} @if($m->mode !== 'practice') vs {{ $m->player2_name }} @endif</div>
                                    <div class="text-muted" style="font-size:11px;">{{ strtoupper($m->view_mode) }} • {{ ucfirst($m->table_theme) }} felt</div>
                                </td>
                                <td>{{ $m->total_shots }} / <span class="text-danger">{{ $m->fouls_count }}</span></td>
                                <td>
                                    <span class="badge bg-{{ $m->status === 'playing' ? 'success' : ($m->status === 'finished' ? 'primary' : 'secondary') }}">
                                        {{ ucfirst($m->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if($m->status === 'playing')
                                    <form method="POST" action="{{ route('admin.8ball.matches.close', $m->id) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0">Close</button>
                                    </form>
                                    @else
                                    <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No 8 Ball Pool matches recorded yet. Click "Open Playable 8 Ball Pool" to test!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
