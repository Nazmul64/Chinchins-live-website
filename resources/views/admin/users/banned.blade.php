@extends('layouts.admin')

@section('title', 'Banned Users')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Banned Users</h1>
            <p class="text-muted small mb-0">Manage permanently blocked and temporarily suspended users by Admin.</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" data-bs-toggle="modal" data-bs-target="#banUserModal">
            <i class="fa-solid fa-ban me-1"></i> Ban User
        </button>
    </div>

    <!-- Permanent / Temporary Tabs -->
    <div class="d-flex gap-2 mb-4">
        <a href="{{ route('admin.users.banned', ['type' => 'permanent', 'search' => $search]) }}"
           class="btn rounded-3 px-4 fw-semibold {{ $type === 'permanent' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $type === 'permanent' ? 'background:#ec4899;' : '' }}">
            <i class="fa-solid fa-ban me-1"></i> Permanent
        </a>
        <a href="{{ route('admin.users.banned', ['type' => 'temporary', 'search' => $search]) }}"
           class="btn rounded-3 px-4 fw-semibold {{ $type === 'temporary' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $type === 'temporary' ? 'background:#ec4899;' : '' }}">
            <i class="fa-regular fa-clock me-1"></i> Temporary
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #ffe4e6; color: #e11d48;">
                    <i class="fa-solid fa-user-slash"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0">Banned Users</h6>
                        <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $totalBanned }} banned</span>
                    </div>
                    <small class="text-muted">Review and manage accounts restricted from the platform</small>
                </div>
            </div>

            <form action="{{ route('admin.users.banned') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="type" value="{{ $type }}">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="input-group input-group-sm" style="max-width: 300px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Name, Username, UniqueID..." value="{{ $search }}">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Total Coins</th>
                            <th>Ban Type</th>
                            <th>Reason</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bannedUsers as $u)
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
                                <td>
                                    @if(($u->ban_type ?? 'permanent') === 'temporary')
                                        <span class="badge rounded-pill bg-warning-subtle text-warning px-3 py-1">&bull; Temporary @if($u->banned_until) (until {{ \Carbon\Carbon::parse($u->banned_until)->format('M j, Y') }}) @endif</span>
                                    @else
                                        <span class="badge rounded-pill bg-danger-subtle text-danger px-3 py-1">&bull; Blocked</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $u->ban_reason ?: ($u->locked_reason ?: 'Banned by Admin') }}</td>
                                <td class="text-end">
                                    <form action="{{ route('admin.users.unban', $u->id) }}" method="POST" onsubmit="return confirm('Unban {{ addslashes($u->display_name ?? $u->name) }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-3" title="Unban User">
                                            <i class="fa-solid fa-user-check me-1"></i> Unban
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No {{ $type }} banned users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $bannedUsers->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Ban User Modal -->
<div class="modal fade" id="banUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('admin.users.ban') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Ban User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select User</label>
                        <select name="user_id" class="form-select" required>
                            @foreach($banCandidates as $cand)
                                <option value="{{ $cand->id }}">{{ $cand->display_name ?? $cand->name }} (ID: {{ $cand->account_id ?: $cand->id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ban Type</label>
                        <select name="ban_type" id="banTypeSelect" class="form-select" onchange="document.getElementById('tempDaysBox').classList.toggle('d-none', this.value !== 'temporary')">
                            <option value="permanent">Permanent Ban</option>
                            <option value="temporary">Temporary Suspension</option>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="tempDaysBox">
                        <label class="form-label small fw-semibold">Duration (Days)</label>
                        <input type="number" name="days" class="form-control" value="7" min="1" max="365">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Reason</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Violation of community guidelines..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Confirm Ban</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
