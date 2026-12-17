@extends('layouts.admin')

@section('title', 'Host & Agency Dashboard')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none" style="font-size: 13px;">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold" style="font-size: 13px;">Host &amp; Agency Management</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-crown text-primary"></i>
                <span>Host &amp; Agency Management Hub</span>
            </h1>
            <p class="page-subtitle">Dual Host Architecture (Agency Hosts &amp; Independent Direct Hosts), automated commission splits, live attendance &amp; payouts.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.host-agency.hosts', ['type' => 'independent']) }}" class="btn btn-outline-primary rounded-3">
                <i class="fa-solid fa-user-check"></i> Independent Hosts
            </a>
            <a href="{{ route('admin.host-agency.agencies') }}" class="btn btn-outline-secondary rounded-3">
                <i class="fa-solid fa-building-user"></i> Agencies
            </a>
            <a href="{{ route('admin.host-agency.export', ['type' => 'host_earnings']) }}" class="btn-ch-primary">
                <i class="fa-solid fa-file-csv"></i> Export Financial CSV
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Primary KPI Grid -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card stat-card-blue">
                <div class="stat-icon-box stat-icon-blue"><i class="fa-solid fa-microphone-lines"></i></div>
                <div>
                    <div class="stat-title">Total Hosts</div>
                    <div class="stat-value">{{ number_format($stats['total_hosts']) }}</div>
                    <small class="text-muted">{{ $stats['agency_hosts'] }} Agency · {{ $stats['independent_hosts'] }} Independent</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card stat-card-purple">
                <div class="stat-icon-box stat-icon-purple"><i class="fa-solid fa-building"></i></div>
                <div>
                    <div class="stat-title">Agencies</div>
                    <div class="stat-value">{{ number_format($stats['total_agencies']) }}</div>
                    <small class="text-muted">{{ $stats['active_agencies'] }} Active · {{ $stats['pending_agency_apps'] }} Pending Apps</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card stat-card-green">
                <div class="stat-icon-box stat-icon-green"><i class="fa-solid fa-sack-dollar"></i></div>
                <div>
                    <div class="stat-title">Total Host Earnings</div>
                    <div class="stat-value">৳{{ number_format($stats['total_host_earnings'], 2) }}</div>
                    <small class="text-muted">From {{ number_format($stats['total_gift_coins']) }} Gift Coins</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card stat-card-yellow">
                <div class="stat-icon-box stat-icon-yellow"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                <div>
                    <div class="stat-title">Agency Commission</div>
                    <div class="stat-value">৳{{ number_format($stats['total_agency_earnings'], 2) }}</div>
                    <small class="text-muted">Platform Rev: ৳{{ number_format($stats['total_platform_rev'], 2) }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Queues -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.host-agency.host-applications', ['status' => 'pending']) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Pending Host Apps</div>
                        <div class="fs-4 fw-bold text-dark">{{ $stats['pending_host_apps'] }}</div>
                    </div>
                    <span class="badge bg-warning-subtle text-warning p-2 rounded-3"><i class="fa-solid fa-user-plus"></i></span>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.host-agency.transfers', ['status' => 'pending']) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Pending Transfers</div>
                        <div class="fs-4 fw-bold text-dark">{{ $stats['pending_transfers'] }}</div>
                    </div>
                    <span class="badge bg-info-subtle text-info p-2 rounded-3"><i class="fa-solid fa-right-left"></i></span>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.host-agency.withdrawals', ['status' => 'pending']) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Pending Withdrawals</div>
                        <div class="fs-4 fw-bold text-dark">{{ $stats['pending_withdrawals'] }}</div>
                    </div>
                    <span class="badge bg-danger-subtle text-danger p-2 rounded-3"><i class="fa-solid fa-money-bill-transfer"></i></span>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.host-agency.audit-logs', ['category' => 'fraud']) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Fraud Alerts (7d)</div>
                        <div class="fs-4 fw-bold text-dark">{{ $stats['fraud_alerts_count'] }}</div>
                    </div>
                    <span class="badge bg-dark-subtle text-dark p-2 rounded-3"><i class="fa-solid fa-shield-halved"></i></span>
                </div>
            </a>
        </div>
    </div>

    <!-- Top Performers & Recent Earnings -->
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-chart-line text-success me-2"></i>Recent Commission Splits</h5>
                    <a href="{{ route('admin.host-agency.earnings') }}" class="btn btn-sm btn-outline-primary rounded-3">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Host</th>
                                <th>Type</th>
                                <th>Coins</th>
                                <th>Host Share</th>
                                <th>Agency Share</th>
                                <th>Platform</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentEarnings as $earn)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $earn->host?->user?->display_name ?? $earn->host?->host_code }}</div>
                                        <small class="text-muted">{{ $earn->earning_reference }}</small>
                                    </td>
                                    <td>
                                        @if($earn->host_type_snapshot === 'agency')
                                            <span class="badge bg-primary-subtle text-primary">Agency</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">Independent</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold">{{ number_format($earn->gross_coins) }}</td>
                                    <td class="text-success fw-semibold">৳{{ number_format($earn->host_amount, 2) }} <small class="text-muted">({{ $earn->host_percentage_snapshot }}%)</small></td>
                                    <td>
                                        @if($earn->agency_amount > 0)
                                            <span class="text-primary fw-semibold">৳{{ number_format($earn->agency_amount, 2) }}</span>
                                            <small class="text-muted">({{ $earn->agency_percentage_snapshot }}%)</small>
                                        @else
                                            <span class="text-muted">৳0.00 (0%)</span>
                                        @endif
                                    </td>
                                    <td>৳{{ number_format($earn->platform_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No host earnings recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-trophy text-warning me-2"></i>Top Performing Agencies</h5>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($topAgencies as $ag)
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $ag->logo_url }}" class="rounded-circle" width="40" height="40" alt="">
                                <div>
                                    <div class="fw-bold">{{ $ag->name }} <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $ag->agency_code }}</span></div>
                                    <small class="text-muted">Owner: {{ $ag->owner?->display_name ?? $ag->owner?->name }} · {{ $ag->hosts_count }} Hosts</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-primary">৳{{ number_format($ag->total_commission ?? 0, 2) }}</div>
                                <small class="text-muted">Tier {{ $ag->tier_level }}</small>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-muted">No agencies created yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
