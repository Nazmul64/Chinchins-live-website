@extends('layouts.admin')

@section('title', 'Host Management')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Host Management</h1>
            <p class="text-muted small mb-0">Manage and monitor application hosts</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" data-bs-toggle="modal" data-bs-target="#registerHostModal">
            <i class="fa-solid fa-plus me-1"></i> Add Host
        </button>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL HOSTS</div>
                <div class="fw-bolder fs-2">{{ $totalHosts }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE HOSTS</div>
                <div class="fw-bolder fs-2 text-danger">{{ $activeHosts }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">VERIFIED HOSTS</div>
                <div class="fw-bolder fs-2 text-warning">{{ $verifiedHosts }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">LIVE HOSTS</div>
                <div class="fw-bolder fs-2 text-danger">{{ $liveHosts }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Host List</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $hosts->total() }} hosts</span>
                </div>
                <form action="{{ route('admin.hosts-manage.index') }}" method="GET" class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Name, Username, UniqueID..." value="{{ $search }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Host</th>
                            <th>Unique ID</th>
                            <th>Host Level</th>
                            <th>Agency</th>
                            <th>Earned Coins</th>
                            <th>Total Coins</th>
                            <th>Net Coins</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($hosts as $host)
                            @php
                                $u = $host->user;
                                $earned = (int) ($u?->received_coins ?? 0);
                                $lvlObj = $hostLevels->where('required_coins', '<=', $earned)->last() ?? $hostLevels->first();
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $u?->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $u?->display_name ?? 'Host #' . $host->user_id }}</div>
                                            <small class="text-muted">{{ $u?->nickname ?: ('@host_' . $host->user_id) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">USR{{ $u?->account_id ?? $host->user_id }}</td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 text-white" style="background: {{ $lvlObj?->badge_color ?? '#10b981' }};">
                                        {{ $lvlObj?->title ?? 'LEVEL 1' }}
                                    </span>
                                </td>
                                <td>{{ $host->agency?->name ?? 'Independent' }}</td>
                                <td class="fw-bold text-warning">{{ number_format($earned) }}</td>
                                <td class="fw-bold">{{ number_format($u?->coins ?? 0) }}</td>
                                <td class="fw-bold text-success">{{ number_format(($u?->coins ?? 0) + $earned) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">No hosts registered yet. Click "Add Host" to register one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $hosts->links() }}</div>
        </div>
    </div>
</div>

<!-- Register New Host Modal -->
<div class="modal fade" id="registerHostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('admin.hosts-manage.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold">Register New Host</h5>
                        <small class="text-muted">Select an existing user and link them to a verified agency.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select User *</label>
                        <select name="user_id" class="form-select" required>
                            @foreach($usersForHost as $u)
                                <option value="{{ $u->id }}">{{ $u->display_name ?? $u->name }} (ID: {{ $u->account_id ?: $u->id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Select Agency (Optional)</label>
                        <select name="agency_id" class="form-select">
                            <option value="">Independent Host (No Agency)</option>
                            @foreach($agencies as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">+ Add Host</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
