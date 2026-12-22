@extends('layouts.admin')

@section('title', 'Withdraw Manage')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Withdraw Manage</h1>
        <p class="text-muted small mb-0">Review and process User, Host, and Agency withdrawal requests</p>
    </div>

    <!-- 3 Breakdown Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL REQUESTS</div>
                <div class="fw-bolder fs-2 mb-3">{{ number_format($stats['total_requests']) }}</div>
                <div class="d-flex justify-content-between small border-top pt-2">
                    <div><span class="text-muted">Approved</span><div class="fw-bold text-success">{{ $stats['approved_count'] }}</div></div>
                    <div><span class="text-muted">Pending</span><div class="fw-bold text-warning">{{ $stats['pending_count'] }}</div></div>
                    <div><span class="text-muted">Rejected</span><div class="fw-bold text-danger">{{ $stats['rejected_count'] }}</div></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL AMOUNT</div>
                <div class="fw-bolder fs-2 mb-3 text-success">${{ number_format($stats['total_amount'], 2) }}</div>
                <div class="d-flex justify-content-between small border-top pt-2">
                    <div><span class="text-muted">Approved</span><div class="fw-bold text-success">${{ number_format($stats['approved_amount'], 2) }}</div></div>
                    <div><span class="text-muted">Pending</span><div class="fw-bold text-warning">${{ number_format($stats['pending_amount'], 2) }}</div></div>
                    <div><span class="text-muted">Rejected</span><div class="fw-bold text-danger">${{ number_format($stats['rejected_amount'], 2) }}</div></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL COINS</div>
                <div class="fw-bolder fs-2 mb-3 text-warning">{{ number_format($stats['total_coins']) }}</div>
                <div class="d-flex justify-content-between small border-top pt-2">
                    <div><span class="text-muted">Approved</span><div class="fw-bold text-success">{{ number_format($stats['approved_coins']) }}</div></div>
                    <div><span class="text-muted">Pending</span><div class="fw-bold text-warning">{{ number_format($stats['pending_coins']) }}</div></div>
                    <div><span class="text-muted">Rejected</span><div class="fw-bold text-danger">{{ number_format($stats['rejected_coins']) }}</div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Tabs + Status Filter -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex gap-2">
            @foreach(['user' => 'User', 'host' => 'Host', 'agency' => 'Agency'] as $rk => $rl)
                <a href="{{ route('admin.withdraw-manage.index', ['role' => $rk, 'status' => $status, 'search' => $search]) }}"
                   class="btn btn-sm rounded-3 px-4 py-2 fw-semibold {{ $roleTab === $rk ? 'text-white' : 'btn-light text-muted' }}"
                   style="{{ $roleTab === $rk ? 'background:#ec4899;' : '' }}">{{ $rl }}</a>
            @endforeach
        </div>

        <form action="{{ route('admin.withdraw-manage.index') }}" method="GET" class="d-flex gap-2">
            <input type="hidden" name="role" value="{{ $roleTab }}">
            <select name="status" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Status</option>
            </select>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search user or ID..." value="{{ $search }}" style="width: 200px;">
            <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Request ID</th>
                            <th>Coins</th>
                            <th>Amount</th>
                            <th>Payment Gateway</th>
                            <th>Status</th>
                            <th>Request Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            @php
                                $reqUser = $isHostAgencyModel ? $req->requestedByUser : $req->user;
                                $reqName = $reqUser?->display_name ?? $reqUser?->name ?? ($req->account_holder_name ?? ('User #' . ($req->user_id ?? $req->owner_id)));
                                $reqUid = $reqUser?->account_id ?? ($req->user_id ?? $req->owner_id);
                                $reqAmount = $isHostAgencyModel ? ($req->amount ?? 0) : ($req->net_payable_amount ?? $req->gross_amount ?? 0);
                                $reqGateway = $req->payment_method_name ?? $req->payment_method ?? 'Bank / Wallet';
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $reqName }}</div>
                                    <small class="text-muted">ID: {{ $reqUid }}</small>
                                </td>
                                <td class="fw-semibold">WD{{ $req->id }}</td>
                                <td class="fw-bold text-warning">{{ number_format((int) ($req->coins ?? 0)) }}</td>
                                <td class="fw-bold text-success">৳{{ number_format((float) $reqAmount, 2) }}</td>
                                <td>
                                    <div>{{ $reqGateway }}</div>
                                    @if(!empty($req->account_number))
                                        <small class="text-muted">{{ $req->account_number }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 {{ $req->status === 'approved' ? 'bg-success-subtle text-success' : ($req->status === 'rejected' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td class="text-muted text-nowrap">{{ $req->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($req->status === 'pending')
                                        @if(!$isHostAgencyModel)
                                            <form action="{{ route('admin.withdrawals.approve', $req->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-3">Approve</button>
                                            </form>
                                            <form action="{{ route('admin.withdrawals.reject', $req->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Reject</button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.host-agency.withdrawals.approve', $req->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-3">Approve</button>
                                            </form>
                                            <form action="{{ route('admin.host-agency.withdrawals.reject', $req->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Reject</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted">No withdrawal requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $requests->links() }}</div>
        </div>
    </div>
</div>
@endsection
