@extends('layouts.agency')
@section('title', 'Agency Dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <img src="{{ $agency->logo_url }}" class="rounded-4 shadow-sm" width="56" height="56" alt="">
        <div>
            <h3 class="fw-bold mb-0">{{ $agency->name }} <span class="badge bg-primary-subtle text-primary fs-6">{{ $agency->agency_code }}</span></h3>
            <small class="text-muted">Invite Code: <code>{{ $agency->invite_code }}</code> · Tier {{ $agency->tier_level }} · Status: {{ ucfirst($agency->status) }}</small>
        </div>
    </div>
    <a href="{{ route('agency.hosts') }}" class="btn btn-primary rounded-3"><i class="fa-solid fa-user-plus me-1"></i> Recruit Host</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card agency-card p-3"><div class="text-muted small">Active / Total Hosts</div><div class="fs-3 fw-bold">{{ $stats['active_hosts'] }} / {{ $stats['total_hosts'] }}</div><small class="text-muted">{{ $stats['pending_applications'] }} Pending Apps</small></div></div>
    <div class="col-6 col-lg-3"><div class="card agency-card p-3"><div class="text-muted small">Available Balance</div><div class="fs-3 fw-bold text-success">৳{{ number_format($stats['available_balance'], 2) }}</div><small class="text-muted">Locked: ৳{{ number_format($stats['locked_balance'], 2) }}</small></div></div>
    <div class="col-6 col-lg-3"><div class="card agency-card p-3"><div class="text-muted small">Last 30d Commission</div><div class="fs-3 fw-bold text-primary">৳{{ number_format($stats['last_30d_commission'], 2) }}</div><small class="text-muted">{{ number_format($stats['last_30d_gross_coins']) }} Gift Coins</small></div></div>
    <div class="col-6 col-lg-3"><div class="card agency-card p-3"><div class="text-muted small">Total Host Live Hours</div><div class="fs-3 fw-bold">{{ $stats['total_live_hours'] }}h</div><small class="text-muted">Lifetime Commission: ৳{{ number_format($stats['total_commission'], 2) }}</small></div></div>
</div>

<div class="card agency-card">
    <div class="card-header bg-transparent border-bottom py-3"><h5 class="mb-0 fw-bold">Top Performing Agency Hosts</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Host</th><th>Live Hours</th><th>Received Gifts</th><th>Host Earnings</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($topHosts as $h)
                    <tr>
                        <td class="fw-bold">{{ $h->user?->display_name ?? $h->user?->name }} <small class="text-muted">({{ $h->host_code }})</small></td>
                        <td>{{ $h->total_live_hours }} hrs</td>
                        <td>{{ number_format($h->total_received_gifts_coins) }} Coins</td>
                        <td class="text-success fw-bold">৳{{ number_format($h->total_earned ?? 0, 2) }}</td>
                        <td><span class="badge {{ $h->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($h->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No hosts in your agency yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
