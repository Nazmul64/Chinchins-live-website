@extends('layouts.admin')

@section('title', 'Blocked Users')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Blocked Users</h1>
        <p class="text-muted small mb-0">Manage users blocked by other users and review user-to-user block relationships.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.users.blocked') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search user..." value="{{ $search }}" style="width: 200px;">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-filter"></i></button>
                    @if($dateFilter || $search)
                        <a href="{{ route('admin.users.blocked') }}" class="btn btn-sm btn-light">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th>Blocker User</th>
                            <th>Blocker User Country</th>
                            <th>Blocked User</th>
                            <th>Blocked User Country</th>
                            <th>Blocked Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blocks as $b)
                            <tr style="font-size: 13px;">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $b->blocker?->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $b->blocker?->display_name ?? 'User #' . $b->user_id }}</div>
                                            <small class="text-muted">USR{{ $b->blocker?->account_id ?? $b->user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $b->blocker?->country_flag }} {{ $b->blocker?->country ?: '—' }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $b->blockedUser?->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $b->blockedUser?->display_name ?? 'User #' . $b->blocked_user_id }}</div>
                                            <small class="text-muted">USR{{ $b->blockedUser?->account_id ?? $b->blocked_user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $b->blockedUser?->country_flag }} {{ $b->blockedUser?->country ?: '—' }}</td>
                                <td class="text-muted text-nowrap">{{ $b->created_at?->format('d/m/Y, h:i:s A') }}</td>
                                <td class="text-end">
                                    <form action="{{ route('admin.users.blocked.unblock', $b->id) }}" method="POST" onsubmit="return confirm('Remove this block relationship?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Remove Block">
                                            <i class="fa-solid fa-user-check"></i> Unblock
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No user-to-user block records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <small class="text-muted">Showing {{ $blocks->firstItem() ?? 0 }}–{{ $blocks->lastItem() ?? 0 }} of {{ $blocks->total() }} entries</small>
                {{ $blocks->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
