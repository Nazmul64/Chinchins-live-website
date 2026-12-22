@extends('layouts.admin')

@section('title', 'Coin Sellers')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Coin Seller</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Coin Seller</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.resellers.create') }}" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #3b82f6, #6366f1);">
            <i class="fa-solid fa-plus me-1"></i> Add Coin Seller
        </a>
    </div>

    <!-- Top 3 Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #f1f5f9; color: #334155;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="text-muted small mb-1">Total Sellers</div>
                    <div class="fw-bolder fs-2">{{ number_format($totalSellers) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #dcfce7; color: #16a34a;">
                        <i class="fa-regular fa-circle-check"></i>
                    </div>
                    <div class="text-muted small mb-1">Active Sellers</div>
                    <div class="fw-bolder fs-2">{{ number_format($activeSellers) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #ffedd5; color: #ea580c;">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div class="text-muted small mb-1">Pending Approval</div>
                    <div class="fw-bolder fs-2">{{ number_format($pendingApproval) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Coin Sellers List Card -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <!-- Tabs -->
            <ul class="nav nav-tabs border-bottom mb-4">
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'all' ? 'active fw-bold text-primary' : 'text-muted' }}" href="{{ route('admin.coin-sellers.index', ['tab' => 'all', 'search' => $search]) }}">All</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'approved' ? 'active fw-bold text-primary' : 'text-muted' }}" href="{{ route('admin.coin-sellers.index', ['tab' => 'approved', 'search' => $search]) }}">Approved</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'pending' ? 'active fw-bold text-primary' : 'text-muted' }}" href="{{ route('admin.coin-sellers.index', ['tab' => 'pending', 'search' => $search]) }}">
                        Pending @if($pendingApproval > 0)<span class="text-warning fw-bold">({{ $pendingApproval }})</span>@endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'rejected' ? 'active fw-bold text-primary' : 'text-muted' }}" href="{{ route('admin.coin-sellers.index', ['tab' => 'rejected', 'search' => $search]) }}">Rejected</a>
                </li>
            </ul>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Coin Sellers List</h6>
                <form action="{{ route('admin.coin-sellers.index') }}" method="GET" class="input-group input-group-sm" style="max-width: 280px;">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or ID..." value="{{ $search }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Seller</th>
                            <th>UID</th>
                            <th>Phone</th>
                            <th>Balance</th>
                            <th>Tier</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sellers as $seller)
                            @php
                                $status = $hasApprovalCol ? ($seller->approval_status ?: 'approved') : ($seller->is_active ? 'approved' : 'rejected');
                                $statusBadge = match($status) {
                                    'pending'  => 'bg-warning-subtle text-warning',
                                    'rejected' => 'bg-danger-subtle text-danger',
                                    default    => 'bg-success-subtle text-success',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $seller->avatar_url }}" alt="{{ $seller->name }}" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $seller->name }}</div>
                                            <small class="text-muted">ID: {{ $seller->account_id ?: $seller->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">{{ $seller->account_id ?: $seller->id }}</td>
                                <td class="text-muted">{{ $seller->phone ?: '—' }}</td>
                                <td class="fw-bold text-primary">{{ number_format($seller->coins_balance) }} Coins</td>
                                <td>
                                    <form action="{{ route('admin.coin-sellers.tier', $seller->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <select name="tier" class="form-select form-select-sm border-0 bg-light" style="width: 125px;" onchange="this.form.submit()">
                                            <option value="">—</option>
                                            @foreach(['First Tier', 'Second Tier', 'Third Tier', 'VIP Tier'] as $t)
                                                <option value="{{ $t }}" {{ ($seller->tier ?? '') === $t ? 'selected' : '' }}>{{ $t }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 {{ $statusBadge }}">{{ ucfirst($status) }}</span>
                                </td>
                                <td class="text-end">
                                    @if($status !== 'approved')
                                        <form action="{{ route('admin.coin-sellers.approve', $seller->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2" title="Approve Seller">
                                                <i class="fa-solid fa-check"></i> Approve
                                            </button>
                                        </form>
                                    @endif
                                    @if($status !== 'rejected')
                                        <form action="{{ route('admin.coin-sellers.reject', $seller->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Reject Seller">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.resellers.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Manage Wallet & Settings">
                                        <i class="fa-solid fa-sliders"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No coin sellers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <small class="text-muted">Showing {{ $sellers->firstItem() ?? 0 }}–{{ $sellers->lastItem() ?? 0 }} of {{ $sellers->total() }} sellers</small>
                {{ $sellers->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
