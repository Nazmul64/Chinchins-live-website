@extends('layouts.admin')

@section('title', 'Analytics & Business Intelligence')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Analytics &amp; Business Intelligence</h1>
            <p class="text-muted small mb-0">Comprehensive analytics dashboard with real-time metrics and insights</p>
        </div>
        <form action="{{ route('admin.analytics.index') }}" method="GET" class="d-flex gap-2 align-items-center">
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3 text-nowrap"><i class="fa-regular fa-calendar me-1"></i> Filter by Date</button>
        </form>
    </div>

    <!-- Top 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">REVENUE (MTD)</div>
                <div class="fw-bolder fs-2 text-success">${{ number_format($revenueMtd, 2) }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">PLANS PURCHASED</div>
                <div class="fw-bolder fs-2">{{ number_format($plansPurchased) }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">AVG SESSION LENGTH</div>
                <div class="fw-bolder fs-2">{{ $avgSessionMinutes }} min</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">CHURN RATE</div>
                <div class="fw-bolder fs-2 text-danger">{{ $churnRate }} %</div>
            </div>
        </div>
    </div>

    <!-- User Growth Trend + Platform Distribution -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-0">User Growth Trend</h6>
                    <small class="text-muted d-block mb-3">New user registrations over time</small>
                    <div style="height: 240px;"><canvas id="userGrowthChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-0">Platform Distribution</h6>
                    <small class="text-muted d-block mb-3">User share across Android and iOS platforms</small>
                    <div style="height: 180px;"><canvas id="platformDistChart"></canvas></div>
                    @php
                        $iosPct = $totalUsers > 0 ? round(($iosCount / $totalUsers) * 100, 1) : 0;
                        $andPct = $totalUsers > 0 ? round(($androidCount / $totalUsers) * 100, 1) : 0;
                    @endphp
                    <div class="mt-3 small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span><i class="fa-solid fa-circle text-primary me-2" style="font-size: 9px;"></i>iOS</span>
                            <strong>{{ $iosPct }}%</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span><i class="fa-solid fa-circle text-danger me-2" style="font-size: 9px;"></i>Android</span>
                            <strong>{{ $andPct }}%</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Countries + Revenue by Country + Top 10 Coin Spenders -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Top Countries (Users)</h6>
                <small class="text-muted d-block mb-3">Countries with the highest user counts</small>
                @php $maxCountry = max(1, (int) ($topCountries->max('cnt') ?? 1)); @endphp
                @forelse($topCountries as $c)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $c->country_name }}</span>
                            <span class="fw-bold">{{ $c->cnt }}</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-danger" style="width: {{ round(($c->cnt / $maxCountry) * 100) }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small">No country data yet.</p>
                @endforelse
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Revenue by Country</h6>
                <small class="text-muted d-block mb-3">Country-wise revenue contribution</small>
                @php $maxRev = max(1, (float) ($revenueByCountry->max('total_amount') ?? 1)); @endphp
                @forelse($revenueByCountry as $r)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $r->country_name }}</span>
                            <span class="fw-bold text-success">${{ number_format($r->total_amount, 2) }}</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: {{ round(($r->total_amount / $maxRev) * 100) }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small">No revenue data yet.</p>
                @endforelse
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Top 10 Coin Spenders</h6>
                <small class="text-muted d-block mb-3">Users who spent the most coins</small>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="text-muted"><tr><th>Spender</th><th>ID</th><th class="text-end">Total Coins</th></tr></thead>
                        <tbody>
                            @forelse($topSpenders as $sp)
                                <tr>
                                    <td class="fw-semibold">{{ $sp->sender?->display_name ?? 'User #' . $sp->sender_id }}</td>
                                    <td class="text-muted">USR{{ $sp->sender?->account_id ?? $sp->sender_id }}</td>
                                    <td class="text-end fw-bold text-warning">{{ number_format($sp->total_spent) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No spenders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Inflow vs Outflow + Call Traffic + Engagement Averages -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Call Traffic Analytics</h6>
                        <small class="text-muted">Audio and video call volume &amp; coin inflow/outflow</small>
                    </div>
                    <div class="d-flex gap-3 small">
                        <div>Video: <strong class="text-danger">{{ $videoCallsCount }}</strong></div>
                        <div>Audio: <strong class="text-info">{{ $audioCallsCount }}</strong></div>
                        <div>Coins: <strong class="text-warning">{{ number_format($callCoinsSpent) }}</strong></div>
                        <div>Duration: <strong class="text-success">{{ $callDurationMin }}m</strong></div>
                    </div>
                </div>
                <div style="height: 200px;"><canvas id="callTrafficChart"></canvas></div>
                <div class="row g-2 mt-3 pt-3 border-top small">
                    <div class="col-6">Total Coin Inflow: <strong class="text-success">+{{ number_format($coinInflow) }}</strong></div>
                    <div class="col-6 text-end">Total Coin Outflow: <strong class="text-danger">-{{ number_format($coinOutflow) }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Engagement Averages</h6>
                <small class="text-muted d-block mb-3">Average engagement metrics</small>
                <div class="p-3 rounded-3 bg-light d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 bg-danger text-white d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                        <i class="fa-solid fa-video"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">AVG. LIVE STREAM VIEWS</div>
                        <div class="fw-bolder fs-4">{{ $engagement['avg_live_views'] }}</div>
                    </div>
                </div>
                <div class="row g-3 small">
                    <div class="col-6 border-end">
                        <div class="fw-bold text-danger mb-2">POSTS</div>
                        <div class="mb-1">Views: <strong>{{ $engagement['post_views'] }}</strong></div>
                        <div class="mb-1">Likes: <strong>{{ $engagement['post_likes'] }}</strong></div>
                        <div>Comments: <strong>{{ $engagement['post_comments'] }}</strong></div>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold text-danger mb-2">SHORTS</div>
                        <div class="mb-1">Views: <strong>{{ $engagement['short_views'] }}</strong></div>
                        <div class="mb-1">Likes: <strong>{{ $engagement['short_likes'] }}</strong></div>
                        <div>Comments: <strong>{{ $engagement['short_comments'] }}</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Earning Hosts + Top Earning Agencies -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Top Earning Hosts</h6>
                <small class="text-muted d-block mb-3">Hosts ranked by total earned coins</small>
                <table class="table table-sm align-middle small mb-0">
                    <thead class="text-muted"><tr><th>Host Name</th><th class="text-end">Total Coins</th></tr></thead>
                    <tbody>
                        @forelse($topHosts as $h)
                            <tr>
                                <td class="fw-semibold">{{ $h->display_name ?? $h->name }}</td>
                                <td class="text-end fw-bold text-warning">{{ number_format($h->received_coins ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">No host earnings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                <h6 class="fw-bold mb-0">Top Earning Agencies</h6>
                <small class="text-muted d-block mb-3">Agencies ranked by host count &amp; activity</small>
                <table class="table table-sm align-middle small mb-0">
                    <thead class="text-muted"><tr><th>Agency</th><th class="text-center">Hosts</th><th class="text-end">Status</th></tr></thead>
                    <tbody>
                        @forelse($topAgencies as $ag)
                            <tr>
                                <td class="fw-semibold">{{ $ag->name }}</td>
                                <td class="text-center fw-bold">{{ $ag->hosts_count }}</td>
                                <td class="text-end"><span class="badge bg-success-subtle text-success">{{ ucfirst($ag->status ?? 'active') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No agencies yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- AI Flagged Content Status & Reasons -->
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold mb-1">AI Flagged Content Status</h6>
                <small class="text-muted d-block mb-3">Status-wise count (Pending / Approved / Removed)</small>
                <div class="row text-center g-2">
                    <div class="col-4 p-3 rounded-3 bg-warning-subtle"><div class="fw-bold fs-4 text-warning">{{ $flagStats['pending'] }}</div><small>Pending</small></div>
                    <div class="col-4 p-3 rounded-3 bg-success-subtle"><div class="fw-bold fs-4 text-success">{{ $flagStats['approved'] }}</div><small>Approved</small></div>
                    <div class="col-4 p-3 rounded-3 bg-danger-subtle"><div class="fw-bold fs-4 text-danger">{{ $flagStats['removed'] }}</div><small>Removed</small></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold mb-1">AI Flagging Reasons</h6>
                <small class="text-muted d-block mb-3">Distribution across flagged content types</small>
                @forelse($flagReasons as $fr)
                    <div class="d-flex justify-content-between py-1 border-bottom small">
                        <span class="fw-semibold">{{ strtoupper($fr->content_type) }}</span>
                        <span class="badge bg-danger-subtle text-danger">{{ $fr->cnt }}</span>
                    </div>
                @empty
                    <div class="text-center text-muted py-3 small">No flagging reason data available</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $growthLabels = $growthRows->pluck('d')->values();
    $growthData = $growthRows->pluck('cnt')->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('userGrowthChart'), {
        type: 'line',
        data: {
            labels: @json($growthLabels),
            datasets: [{
                label: 'Registrations',
                data: @json($growthData),
                borderColor: '#ec4899',
                backgroundColor: 'rgba(236,72,153,0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
    new Chart(document.getElementById('platformDistChart'), {
        type: 'doughnut',
        data: {
            labels: ['Android', 'iOS'],
            datasets: [{ data: [{{ $androidCount }}, {{ $iosCount }}], backgroundColor: ['#ec4899', '#8b5cf6'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false } } }
    });
    new Chart(document.getElementById('callTrafficChart'), {
        type: 'bar',
        data: {
            labels: ['Video Calls', 'Audio Calls'],
            datasets: [{ data: [{{ $videoCallsCount }}, {{ $audioCallsCount }}], backgroundColor: ['#f43f5e', '#06b6d4'], borderRadius: 8, barThickness: 48 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
