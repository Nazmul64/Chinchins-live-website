@extends('layouts.admin')

@section('title', 'Live Banned Users')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Live Banned Users</h1>
            <p class="text-muted small mb-0">Manage users restricted from hosting or joining Live broadcasts & rooms.</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #ef4444, #f97316);" data-bs-toggle="modal" data-bs-target="#liveBanModal">
            <i class="fa-solid fa-video-slash me-1"></i> Ban User from Live
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Live Restricted Accounts</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $totalLiveBanned }} live banned</span>
                </div>
                <form action="{{ route('admin.users.live-banned') }}" method="GET" class="input-group input-group-sm" style="max-width: 260px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search user..." value="{{ $search }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Total Coins</th>
                            <th>Banned At</th>
                            <th>Reason</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($liveBannedUsers as $u)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $u->avatar_url }}" alt="" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $u->display_name ?? $u->name }}</div>
                                            <small class="text-muted">@USR{{ $u->account_id ?: $u->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-bold"><i class="fa-solid fa-coins text-warning me-1"></i>{{ number_format($u->coins ?? 0) }}</td>
                                <td class="text-muted small">{{ $u->live_banned_at ? \Carbon\Carbon::parse($u->live_banned_at)->format('d/m/Y, h:i A') : '—' }}</td>
                                <td class="text-muted small">{{ $u->live_ban_reason ?: 'Restricted from Live by Admin' }}</td>
                                <td class="text-end">
                                    <form action="{{ route('admin.users.live-unban', $u->id) }}" method="POST" onsubmit="return confirm('Lift live ban for {{ addslashes($u->display_name ?? $u->name) }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-3">
                                            <i class="fa-solid fa-video me-1"></i> Unban Live
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No live banned users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $liveBannedUsers->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Live Ban Modal -->
<div class="modal fade" id="liveBanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('admin.users.live-ban') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Ban User from Live Streaming</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select User</label>
                        <select name="user_id" class="form-select" required>
                            @foreach($candidates as $cand)
                                <option value="{{ $cand->id }}">{{ $cand->display_name ?? $cand->name }} (ID: {{ $cand->account_id ?: $cand->id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Reason</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Inappropriate content during live broadcast..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Confirm Live Ban</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
