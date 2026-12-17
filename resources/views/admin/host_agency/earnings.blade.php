@extends('layouts.admin')

@section('title', 'Host & Agency Earnings')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-sack-dollar text-success"></i><span>Host &amp; Agency Earnings Ledger</span></h1>
            <p class="page-subtitle">Immutable server-side commission splits with historical snapshots. Independent Hosts always generate ৳0.00 Agency Commission.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.host-agency.export', ['type' => 'host_earnings']) }}" class="btn btn-outline-success rounded-3"><i class="fa-solid fa-download"></i> Export Host CSV</a>
            <a href="{{ route('admin.host-agency.export', ['type' => 'agency_earnings']) }}" class="btn btn-outline-primary rounded-3"><i class="fa-solid fa-download"></i> Export Agency CSV</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="stat-card stat-card-blue"><div class="stat-icon-box stat-icon-blue"><i class="fa-solid fa-coins"></i></div><div><div class="stat-title">Gross Gift Coins</div><div class="stat-value">{{ number_format($summary['gross_coins']) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card stat-card-green"><div class="stat-icon-box stat-icon-green"><i class="fa-solid fa-user-check"></i></div><div><div class="stat-title">Host Earnings</div><div class="stat-value">৳{{ number_format($summary['host_total'], 2) }}</div><small class="text-muted">Direct: ৳{{ number_format($summary['independent_earn'], 2) }}</small></div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card stat-card-purple"><div class="stat-icon-box stat-icon-purple"><i class="fa-solid fa-building"></i></div><div><div class="stat-title">Agency Commission</div><div class="stat-value">৳{{ number_format($summary['agency_total'], 2) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card stat-card-yellow"><div class="stat-icon-box stat-icon-yellow"><i class="fa-solid fa-landmark"></i></div><div><div class="stat-title">Platform Revenue</div><div class="stat-value">৳{{ number_format($summary['platform_total'], 2) }}</div></div></div></div>
    </div>

    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item"><a class="nav-link rounded-3 {{ $tab === 'host' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.earnings', ['tab' => 'host']) }}">Host Earnings</a></li>
        <li class="nav-item"><a class="nav-link rounded-3 {{ $tab === 'agency' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.earnings', ['tab' => 'agency']) }}">Agency Commissions</a></li>
    </ul>

    @if($tab === 'agency')
        <div class="card border-0 shadow-sm rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Agency</th><th>Host</th><th>Gross Coins</th><th>Commission %</th><th>Commission Amount</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($agencyEarnings as $ae)
                            <tr>
                                <td class="fw-bold">{{ $ae->agency?->name }} <small class="text-muted">({{ $ae->agency?->agency_code }})</small></td>
                                <td>{{ $ae->host?->user?->display_name ?? $ae->host?->host_code }}</td>
                                <td>{{ number_format($ae->gross_coins) }}</td>
                                <td>{{ $ae->commission_percentage }}%</td>
                                <td class="fw-bold text-primary">৳{{ number_format($ae->commission_amount, 2) }}</td>
                                <td><small class="text-muted">{{ $ae->created_at?->format('Y-m-d H:i') }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">No agency commission records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent">{{ $agencyEarnings->links() }}</div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Ref</th><th>Host</th><th>Type</th><th>Coins</th><th>Host Share</th><th>Agency Share</th><th>Platform</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($hostEarnings as $he)
                            <tr>
                                <td><code>{{ $he->earning_reference }}</code></td>
                                <td>{{ $he->host?->user?->display_name ?? $he->host?->host_code }}</td>
                                <td><span class="badge {{ $he->host_type_snapshot === 'agency' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success' }}">{{ ucfirst($he->host_type_snapshot) }}</span></td>
                                <td class="fw-bold">{{ number_format($he->gross_coins) }}</td>
                                <td class="text-success fw-bold">৳{{ number_format($he->host_amount, 2) }} <small>({{ $he->host_percentage_snapshot }}%)</small></td>
                                <td class="text-primary">৳{{ number_format($he->agency_amount, 2) }} <small>({{ $he->agency_percentage_snapshot }}%)</small></td>
                                <td>৳{{ number_format($he->platform_amount, 2) }} <small>({{ $he->platform_percentage_snapshot }}%)</small></td>
                                <td><small class="text-muted">{{ $he->created_at?->format('Y-m-d H:i') }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5">No host earnings recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent">{{ $hostEarnings->links() }}</div>
        </div>
    @endif
</div>
@endsection
