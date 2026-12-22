@extends('layouts.admin')

@section('title', 'Games Center Management')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-gamepad text-primary me-2"></i>Games Center (29 Games from F:\game)</h1>
            <p class="text-muted small mb-0">Check the games you want visible in the Flutter App &amp; Live Streaming Rooms. Changes sync instantly via <code>GET /api/games</code>.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.games.index', ['tab' => 'games']) }}" class="btn btn-sm rounded-pill px-3 {{ $tab === 'games' ? 'btn-primary' : 'btn-light border' }}">All Games ({{ $stats['total_games'] }})</a>
            <a href="{{ route('admin.games.index', ['tab' => 'history']) }}" class="btn btn-sm rounded-pill px-3 {{ $tab === 'history' ? 'btn-primary' : 'btn-light border' }}">Bet History</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Top 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Games</div>
                <div class="fs-3 fw-bold text-dark">{{ $stats['total_games'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Active in Flutter App</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['enabled_games'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Live Room Enabled</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['live_room_games'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Plays / House Net</div>
                <div class="fs-5 fw-bold text-warning">{{ number_format($stats['total_plays']) }} plays</div>
                <div class="small text-muted">Net: {{ number_format($stats['total_bet_coins'] - $stats['total_win_coins']) }} coins</div>
            </div>
        </div>
    </div>

    @if($tab === 'history')
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h5 class="fw-bold mb-3">Recent Game Bet History</h5>
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light text-uppercase text-muted">
                        <tr><th>Ref</th><th>Game</th><th>Player</th><th>Bet</th><th>Multiplier</th><th>Win</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($bets as $b)
                        <tr>
                            <td class="fw-semibold">{{ $b->bet_ref }}</td>
                            <td>{{ $b->game?->icon_emoji }} {{ $b->game?->name }}</td>
                            <td>{{ $b->user?->display_name ?? 'User #'.$b->user_id }}</td>
                            <td>{{ number_format($b->bet_coins) }}</td>
                            <td class="fw-bold">{{ $b->multiplier }}x</td>
                            <td class="fw-bold text-success">{{ number_format($b->win_coins) }}</td>
                            <td><span class="badge {{ $b->result_status === 'win' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ strtoupper($b->result_status) }}</span></td>
                            <td class="text-muted">{{ $b->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No game bets placed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $bets->links() }}</div>
        </div>
    @else
        <!-- Category Filter + Bulk Checkmark Save -->
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap gap-1">
                    @foreach(['all' => 'All', 'lottery' => 'Lottery', 'crash' => 'Crash', 'slot' => 'Slots', 'card' => 'Card', 'arcade' => 'Arcade'] as $ck => $cl)
                        <a href="{{ route('admin.games.index', ['category' => $ck, 'search' => $search]) }}"
                           class="btn btn-sm rounded-pill px-3 {{ $category === $ck ? 'text-white' : 'btn-light border text-dark' }}"
                           style="{{ $category === $ck ? 'background:#7c3aed;' : '' }}">{{ $cl }}</a>
                    @endforeach
                </div>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search game...">
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Search</button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.games.bulk-sync') }}">
                @csrf
                <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3 mb-3 flex-wrap gap-2">
                    <div class="small text-muted"><i class="fa-solid fa-circle-check text-success me-1"></i>Tick the checkbox next to any game and click <strong>Save Selected to Flutter App</strong>.</div>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4" style="background:linear-gradient(135deg,#7c3aed,#ec4899);border:none;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Selected to Flutter App
                    </button>
                </div>

                <div class="row g-3">
                    @foreach($games as $g)
                    @php
                        $gPayload = [
                            'id' => $g->id,
                            'name' => $g->name,
                            'category' => $g->category,
                            'icon_emoji' => $g->icon_emoji,
                            'min_bet_coins' => $g->min_bet_coins,
                            'max_bet_coins' => $g->max_bet_coins,
                            'rtp_percent' => (float) $g->rtp_percent,
                            'sort_order' => $g->sort_order,
                            'thumbnail_url' => $g->thumbnail_url,
                            'launch_url' => $g->launch_url,
                            'description' => $g->description,
                        ];
                    @endphp
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="card h-100 rounded-4 border {{ $g->is_enabled ? 'border-success shadow-sm' : 'border-light' }}" style="background:{{ $g->is_enabled ? '#f0fdf4' : '#ffffff' }};">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-3 d-inline-flex align-items-center justify-content-center fs-4" style="width:46px;height:46px;background:{{ $g->accent_color }}22;border:1px solid {{ $g->accent_color }}55;">
                                            {{ $g->icon_emoji }}
                                        </span>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $g->name }}</div>
                                            <div class="small text-muted">
                                                <span class="badge bg-light text-dark border text-uppercase" style="font-size:10px;">{{ $g->category }}</span>
                                                <span class="ms-1">RTP: {{ $g->rtp_percent }}%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="enabled_ids[]" value="{{ $g->id }}" {{ $g->is_enabled ? 'checked' : '' }} style="width:2.4em;height:1.25em;cursor:pointer;">
                                    </div>
                                </div>

                                <p class="small text-muted mb-2">{{ $g->description }}</p>

                                <div class="d-flex justify-content-between align-items-center small text-muted border-top pt-2">
                                    <span>Bet: {{ $g->min_bet_coins }}–{{ number_format($g->max_bet_coins) }}</span>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('games.play.web', $g->slug) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0" style="font-size:11px;">
                                            <i class="fa-solid fa-play me-1"></i>Preview UI
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0" style="font-size:11px;" data-game='@json($gPayload)' onclick="openEditGame(this)">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </form>
        </div>
    @endif
</div>

<!-- Edit Game Modal -->
<div class="modal fade" id="editGameModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editGameForm" method="POST" class="modal-content rounded-4 border-0">
            @csrf @method('PUT')
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Configure Game</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label small fw-semibold">Game Name *</label><input type="text" name="name" id="egName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Icon Emoji</label><input type="text" name="icon_emoji" id="egEmoji" class="form-control"></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" id="egCat" class="form-select">
                            <option value="lottery">Lottery</option><option value="crash">Crash</option><option value="slot">Slot</option><option value="card">Card</option><option value="arcade">Arcade</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">RTP %</label><input type="number" step="0.1" name="rtp_percent" id="egRtp" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Min Bet</label><input type="number" name="min_bet_coins" id="egMin" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Max Bet</label><input type="number" name="max_bet_coins" id="egMax" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Sort Order</label><input type="number" name="sort_order" id="egSort" class="form-control"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Description</label><textarea name="description" id="egDesc" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Update Game</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditGame(btn) {
    const g = JSON.parse(btn.getAttribute('data-game'));
    document.getElementById('egName').value = g.name || '';
    document.getElementById('egEmoji').value = g.icon_emoji || '🎮';
    document.getElementById('egCat').value = g.category || 'slot';
    document.getElementById('egRtp').value = g.rtp_percent || 95;
    document.getElementById('egMin').value = g.min_bet_coins || 10;
    document.getElementById('egMax').value = g.max_bet_coins || 10000;
    document.getElementById('egSort').value = g.sort_order || 0;
    document.getElementById('egDesc').value = g.description || '';
    document.getElementById('editGameForm').action = "{{ url('/admin/games') }}/" + g.id;
    new bootstrap.Modal(document.getElementById('editGameModal')).show();
}
</script>
@endsection
