@extends('layouts.admin')

@section('title', 'Games Management Center')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="fa-solid fa-gamepad text-primary me-2"></i>Games Center ({{ $stats['total_games'] }} Games from F:\game)</h1>
            <p class="text-muted small mb-0">Checkmark which games appear in the Flutter App &amp; Live Streaming Rooms, configure RTP %, and preview the frontend.</p>
        </div>
        <a href="{{ route('games.lobby') }}" target="_blank" class="btn btn-primary rounded-pill px-4" style="background:linear-gradient(135deg,#7c3aed,#ec4899);border:none;">
            <i class="fa-solid fa-play me-1"></i> Open Frontend Games Lobby
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Top 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Integrated Games</div>
                <div class="fs-3 fw-bold">{{ $stats['total_games'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Active in Flutter App</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['active_games'] }} <small class="fs-6 text-muted">({{ $stats['live_games'] }} in Live)</small></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Total Bet Volume</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total_bets']) }} 💎</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Net House Profit</div>
                <div class="fs-3 fw-bold {{ $stats['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($stats['net_profit']) }} 💎</div>
            </div>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            @foreach(['all' => 'All (22)', 'slot' => 'Slots', 'dice' => 'Dice', 'card' => 'Cards', 'lottery' => 'Lottery', 'crash' => 'Crash'] as $ck => $cl)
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
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                <div class="fw-bold"><i class="fa-solid fa-check-double text-success me-2"></i>Select Which Games Show in Flutter App &amp; Live Streaming</div>
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-semibold">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Selected Games
                </button>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach($games as $g)
                    @php
                        $gPayload = [
                            'id' => $g->id,
                            'name' => $g->name,
                            'rtp_percentage' => (float) $g->rtp_percent,
                            'min_bet_coins' => (int) $g->min_bet_coins,
                            'max_bet_coins' => (int) $g->max_bet_coins,
                            'sort_order' => (int) $g->sort_order,
                            'is_featured' => (bool) $g->is_featured,
                        ];
                    @endphp
                    <div class="col-md-4 col-lg-3">
                        <div class="border rounded-4 overflow-hidden h-100 d-flex flex-column shadow-sm bg-white">
                            <div class="position-relative text-white d-flex flex-column justify-content-end" style="background:{{ $g->banner_gradient }};height:135px;overflow:hidden;">
                                @if(!empty($g->thumbnail_url))
                                    <img src="{{ str_starts_with($g->thumbnail_url, 'http') ? $g->thumbnail_url : asset($g->thumbnail_url) }}"
                                         alt="{{ $g->name }}"
                                         class="position-absolute top-0 start-0 w-100 h-100"
                                         style="object-fit:cover;">
                                    <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,rgba(0,0,0,0.08) 0%,rgba(0,0,0,0.78) 100%);"></div>
                                @endif
                                <span class="badge bg-dark bg-opacity-75 text-uppercase position-absolute top-0 end-0 m-2" style="font-size:10px;">{{ $g->category }}</span>
                                <div class="position-relative p-2 px-3">
                                    <div class="fw-bold small text-truncate">{{ $g->icon_emoji ?: '🎮' }} {{ $g->name }}</div>
                                </div>
                            </div>
                            <div class="p-3 flex-grow-1 small">
                                <div class="d-flex justify-content-between text-muted mb-2">
                                    <span>RTP: <strong class="text-dark">{{ $g->rtp_percent }}%</strong></span>
                                    <span>Bet: <strong class="text-dark">{{ $g->min_bet_coins }}-{{ number_format($g->max_bet_coins) }}</strong></span>
                                </div>
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="active_ids[]" value="{{ $g->id }}" id="act_{{ $g->id }}" {{ $g->is_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="act_{{ $g->id }}">Show in Flutter App</label>
                                </div>
                                <div class="form-check form-switch mb-2">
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

    <!-- Recent Game Rounds Ledger -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h6 class="fw-bold mb-3">Recent Game Rounds &amp; Payouts</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="table-light text-uppercase text-muted">
                    <tr>
                        <th>Ref</th>
                        <th>Player</th>
                        <th>Game</th>
                        <th>Bet</th>
                        <th>Win</th>
                        <th>Result</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentRounds as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r->round_ref }}</td>
                        <td>{{ $r->user?->display_name ?? 'User #'.$r->user_id }}</td>
                        <td>{{ $r->game?->icon_emoji }} {{ $r->game?->name ?? $r->game_key }}</td>
                        <td>{{ number_format($r->bet_coins) }} 💎</td>
                        <td class="fw-bold {{ $r->win_coins > 0 ? 'text-success' : 'text-muted' }}">{{ number_format($r->win_coins) }} 💎</td>
                        <td>{{ $r->result_summary }}</td>
                        <td class="text-muted">{{ $r->created_at?->diffForHumans() }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No game rounds played yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Game Modal -->
<div class="modal fade" id="editGameModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editGameForm" method="POST" class="modal-content rounded-4 border-0">
            @csrf @method('PUT')
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Configure Game Settings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Game Name</label>
                        <input type="text" name="name" id="egName" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">RTP %</label>
                        <input type="number" step="0.1" min="10" max="99" name="rtp_percentage" id="egRtp" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Min Bet</label>
                        <input type="number" min="1" name="min_bet_coins" id="egMin" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Max Bet</label>
                        <input type="number" min="1" name="max_bet_coins" id="egMax" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" min="0" name="sort_order" id="egSort" class="form-control">
                    </div>
                    <div class="col-md-6 d-flex align-items-end pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="egFeatured">
                            <label class="form-check-label small" for="egFeatured">Featured Game</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditGame(btn) {
    const g = JSON.parse(btn.getAttribute('data-game'));
    document.getElementById('egName').value = g.name || '';
    document.getElementById('egRtp').value = g.rtp_percentage || 92;
    document.getElementById('egMin').value = g.min_bet_coins || 10;
    document.getElementById('egMax').value = g.max_bet_coins || 50000;
    document.getElementById('egSort').value = g.sort_order || 0;
    document.getElementById('egFeatured').checked = !!g.is_featured;
    document.getElementById('editGameForm').action = "{{ url('/admin/games') }}/" + g.id;
    new bootstrap.Modal(document.getElementById('editGameModal')).show();
}
</script>
@endsection
