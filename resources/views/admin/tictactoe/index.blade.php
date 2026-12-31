@extends('layouts.admin')

@section('title', 'Play Tic Tac Toe Control Center')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="mb-1 fw-bold"><i class="fa-solid fa-hashtag text-primary me-2"></i>Play Tic Tac Toe Control Center</h3>
            <p class="text-muted mb-0">Manage Classic 3×3 &amp; Custom N×N Tic Tac Toe settings, timer, rewards, and Live Room matches.</p>
        </div>
        <a href="{{ url('/tictactoe') }}" target="_blank" class="btn btn-primary fw-semibold">
            <i class="fa-solid fa-play me-1"></i> Launch Game Preview
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Matches</div>
                    <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total_matches']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Completed Matches</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($stats['finished_matches']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Custom Board Matches</div>
                    <div class="fs-3 fw-bold text-info">{{ number_format($stats['custom_matches']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Rounds Played</div>
                    <div class="fs-3 fw-bold text-warning">{{ number_format($stats['total_rounds']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Game Configuration</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.tictactoe.settings') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Display Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $game->name) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Default Mode</label>
                    <select name="default_mode" class="form-select">
                        <option value="classic" {{ $game->default_mode === 'classic' ? 'selected' : '' }}>Classic (3×3)</option>
                        <option value="custom" {{ $game->default_mode === 'custom' ? 'selected' : '' }}>Custom (N×N)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Default Size (3–7)</label>
                    <input type="number" name="default_board_size" min="3" max="7" class="form-control" value="{{ old('default_board_size', $game->default_board_size) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Default Win (3–7)</label>
                    <input type="number" name="default_win_length" min="3" max="7" class="form-control" value="{{ old('default_win_length', $game->default_win_length) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Timer (Seconds)</label>
                    <input type="number" name="match_duration_seconds" min="30" max="600" class="form-control" value="{{ old('match_duration_seconds', $game->match_duration_seconds) }}">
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
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tttActive" {{ $game->is_active ? 'checked' : '' }}>
                        <label class="form-check-label" for="tttActive">Active</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_in_live_room" value="1" id="tttLive" {{ $game->show_in_live_room ? 'checked' : '' }}>
                        <label class="form-check-label" for="tttLive">Show in Live Room</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_in_voice_room" value="1" id="tttVoice" {{ $game->show_in_voice_room ? 'checked' : '' }}>
                        <label class="form-check-label" for="tttVoice">Show in Voice Room</label>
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
        <div class="card-header bg-white fw-bold">Recent Matches</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Match Code</th>
                        <th>Mode</th>
                        <th>Board</th>
                        <th>Players</th>
                        <th>Score</th>
                        <th>Winner</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($matches as $m)
                        <tr>
                            <td class="fw-semibold">{{ $m->match_code }}</td>
                            <td><span class="badge bg-info text-dark text-uppercase">{{ $m->mode }} ({{ $m->opponent_mode }})</span></td>
                            <td>{{ $m->board_size }}×{{ $m->board_size }} ({{ $m->win_length }} win)</td>
                            <td>{{ $m->player1_name }} vs {{ $m->player2_name }}</td>
                            <td>{{ $m->player1_wins }} - {{ $m->player2_wins }} ({{ $m->total_rounds }} rounds)</td>
                            <td class="fw-semibold text-success">{{ $m->winner_name ?? '—' }}</td>
                            <td><span class="badge {{ $m->status === 'finished' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($m->status) }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.tictactoe.matches.destroy', $m) }}" onsubmit="return confirm('Delete this match?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No Tic Tac Toe matches recorded yet.</td></tr>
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
