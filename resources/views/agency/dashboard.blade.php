@extends('layouts.agency')
@section('title', 'Dashboard')

@section('content')
@php
    $chartLabels = $chartRows->pluck('d')->values()->toArray();
    $chartValues = $chartRows->pluck('amt')->map(fn($v) => round((float) $v, 2))->values()->toArray();
@endphp

<div class="mb-4">
    <h3 class="fw-bold mb-1">Welcome Back, {{ $agency->name }}! 👋</h3>
    <p class="text-muted small mb-0">Here's what's happening with your agency today.</p>
</div>

<!-- Host Overview -->
<div class="mb-4">
    <div class="fw-bold mb-0">Host Overview</div>
    <div class="text-muted small mb-3">Active, live, suspended &amp; total hosts</div>
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#f5f3ff;color:#7c3aed;">
                        <i class="fa-solid fa-microphone-lines"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Active Host</div>
                        <div class="fs-4 fw-bold">{{ $stats['active_hosts'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#7c3aed;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#fef2f2;color:#ef4444;">
                        <i class="fa-solid fa-tower-broadcast"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Live Host</div>
                        <div class="fs-4 fw-bold">{{ $stats['live_hosts'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#ef4444;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#fdf2f8;color:#ec4899;">
                        <i class="fa-solid fa-user-slash"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Suspended Host</div>
                        <div class="fs-4 fw-bold">{{ $stats['suspended_hosts'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#ec4899;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#ecfdf5;color:#10b981;">
                        <i class="fa-solid fa-users"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Host</div>
                        <div class="fs-4 fw-bold">{{ $stats['total_hosts'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#10b981;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Payouts & Earnings -->
<div class="mb-4">
    <div class="fw-bold mb-0">Payouts &amp; Earnings</div>
    <div class="text-muted small mb-3">Agency payouts and earnings summary</div>
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#fffbeb;color:#f59e0b;">
                        <i class="fa-regular fa-hourglass-half"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Payout Pending</div>
                        <div class="fs-4 fw-bold">{{ $stats['payout_pending'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#f59e0b;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#ecfdf5;color:#10b981;">
                        <i class="fa-solid fa-money-bill-transfer"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Payout Completed</div>
                        <div class="fs-4 fw-bold">{{ $stats['payout_completed'] }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#10b981;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#eff6ff;color:#3b82f6;">
                        <i class="fa-solid fa-wallet"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Total Agency Earnings</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['agency_earnings'], 2) }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#3b82f6;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="ag-card p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:#fff7ed;color:#f97316;">
                        <i class="fa-solid fa-coins"></i>
                    </span>
                    <div>
                        <div class="text-muted small">Under Host Earnings</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['under_host_earnings'], 2) }}</div>
                    </div>
                </div>
                <div style="height:3px;background:#f97316;border-radius:4px;opacity:.6;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Data Analysis Chart -->
<div class="ag-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#f5f3ff;color:#7c3aed;">
                <i class="fa-solid fa-chart-line"></i>
            </span>
            <div>
                <div class="fw-bold">Data Analysis</div>
                <div class="text-muted small">Track agency and host earnings over the last 14 days</div>
            </div>
        </div>
        <a href="{{ route('agency.earnings') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="fa-regular fa-calendar me-1"></i> Full Earning Report
        </a>
    </div>

    @if(count($chartLabels) > 0)
        <div style="height: 280px;">
            <canvas id="agencyEarningsChart"></canvas>
        </div>
    @else
        <div class="text-center py-5 text-muted">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:52px;height:52px;background:#f5f3ff;color:#7c3aed;">
                <i class="fa-solid fa-chart-line fs-5"></i>
            </div>
            <div class="fw-semibold text-dark">Earning Data</div>
            <div class="small">No agency commission data recorded in the last 14 days yet.</div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if(count($chartLabels) > 0)
<script>
const agChartLabels = @json($chartLabels);
const agChartValues = @json($chartValues);
new Chart(document.getElementById('agencyEarningsChart'), {
    type: 'line',
    data: {
        labels: agChartLabels,
        datasets: [{
            label: 'Agency Commission',
            data: agChartValues,
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124, 58, 237, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
@endif
@endpush
