@extends('layouts.admin')

@section('title', 'Facebook Ads Analytics & Reports')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none small">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-semibold small">Facebook Content</span>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold small">Analytics & Reports</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-chart-line text-success"></i>
                <span>Landing Page Analytics & Campaign Reports</span>
            </h1>
            <p class="page-subtitle">Track Facebook Ads visitors, UTM campaigns, Download Click CTR, and deduplicated Browser vs Meta CAPI delivery.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.facebook-content.analytics.export', request()->query()) }}" class="btn btn-success rounded-3 px-4 py-2 fw-semibold shadow-sm">
                <i class="fa-solid fa-file-csv me-1"></i> Export CSV / Excel
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <form method="GET" action="{{ route('admin.facebook-content.analytics.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Landing Page</label>
                <select name="landing_page_id" class="form-select form-select-sm">
                    <option value="">All Landing Pages</option>
                    @foreach($landingPages as $lp)
                        <option value="{{ $lp->id }}" {{ $filters['landing_page_id'] == $lp->id ? 'selected' : '' }}>{{ $lp->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Pixel</label>
                <select name="pixel_id" class="form-select form-select-sm">
                    <option value="">All Pixels</option>
                    @foreach($pixels as $px)
                        <option value="{{ $px->id }}" {{ $filters['pixel_id'] == $px->id ? 'selected' : '' }}>{{ $px->pixel_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Campaign (UTM)</label>
                <select name="utm_campaign" class="form-select form-select-sm">
                    <option value="">All Campaigns</option>
                    @foreach($campaignsList as $camp)
                        <option value="{{ $camp }}" {{ $filters['utm_campaign'] === $camp ? 'selected' : '' }}>{{ $camp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Report</label>
                <select name="period" class="form-select form-select-sm">
                    <option value="daily" {{ $filters['period'] === 'daily' ? 'selected' : '' }}>Daily</option>
                    <option value="weekly" {{ $filters['period'] === 'weekly' ? 'selected' : '' }}>Weekly</option>
                    <option value="monthly" {{ $filters['period'] === 'monthly' ? 'selected' : '' }}>Monthly</option>
                </select>
            </div>
            <div class="col-6 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Apply</button>
            </div>
        </form>
    </div>

    <!-- Primary KPI Cards (SRS Section 9) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Total Visitors</span>
                    <span class="rounded-3 p-2" style="background:rgba(59,130,246,0.12);color:#3b82f6;"><i class="fa-solid fa-users"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ number_format($totalVisitors) }}</div>
                <div class="text-muted small mt-1">All recorded page visits</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Unique Visitors</span>
                    <span class="rounded-3 p-2" style="background:rgba(139,92,246,0.12);color:#8b5cf6;"><i class="fa-solid fa-user-check"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ number_format($uniqueVisitors) }}</div>
                <div class="text-muted small mt-1">First-party visitor tokens</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Download Clicks</span>
                    <span class="rounded-3 p-2" style="background:rgba(236,72,153,0.12);color:#ec4899;"><i class="fa-brands fa-google-play"></i></span>
                </div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($downloadClicks) }}</div>
                <div class="text-muted small mt-1">Deduplicated <code>DownloadClick</code></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Click Rate (CTR)</span>
                    <span class="rounded-3 p-2" style="background:rgba(16,185,129,0.12);color:#10b981;"><i class="fa-solid fa-percent"></i></span>
                </div>
                <div class="fs-3 fw-bold text-success">{{ number_format($ctr, 2) }}%</div>
                <div class="text-muted small mt-1">Download Clicks / Unique Visitors</div>
            </div>
        </div>
    </div>

    <!-- Separate Laravel Database vs Meta CAPI Delivery Comparison (SRS Section 9) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-database text-primary me-2"></i> Laravel Database Events (Local Source of Truth)</h6>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Zero Double Counting</span>
                </div>
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">Unique Events</div>
                            <div class="fw-bold fs-5">{{ number_format($localDbTotalUniqueEvents) }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">Leads</div>
                            <div class="fw-bold fs-5 text-warning">{{ number_format($leadCount) }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">Registrations</div>
                            <div class="fw-bold fs-5 text-success">{{ number_format($registrationCount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="fa-brands fa-meta text-info me-2"></i> Meta Pixel & CAPI Delivery Status</h6>
                    <span class="badge bg-info-subtle text-info rounded-pill">Shared event_id Deduplication</span>
                </div>
                <div class="row g-2 text-center">
                    <div class="col-3">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">Browser (`fbq`)</div>
                            <div class="fw-bold fs-5">{{ number_format($browserFiredUniqueEvents) }}</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">CAPI Sent</div>
                            <div class="fw-bold fs-5">{{ number_format($capiDispatchedCount) }}</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">CAPI OK</div>
                            <div class="fw-bold fs-5 text-success">{{ number_format($capiSuccessCount) }}</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 rounded-3 bg-light">
                            <div class="small text-muted">Deduped Pairs</div>
                            <div class="fw-bold fs-5 text-primary">{{ number_format($deduplicatedBothCount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-chart-area text-primary me-2"></i> {{ ucfirst($filters['period']) }} Visitors vs Download Clicks</h6>
                <div style="height:280px;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-chart-bar text-warning me-2"></i> Event Activity (Deduplicated)</h6>
                <div style="height:280px;">
                    <canvas id="eventsBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Landing Page Wise & Pixel Wise Reports -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="p-3 border-bottom fw-bold"><i class="fa-solid fa-layer-group text-primary me-2"></i> Landing Page Wise Report</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-3">Page</th>
                                <th class="text-end">Visitors</th>
                                <th class="text-end">Unique</th>
                                <th class="text-end">Downloads</th>
                                <th class="text-end pe-3">CTR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pageReports as $row)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $row['title'] }}</div>
                                    <code class="text-muted">/{{ $row['slug'] }}</code>
                                </td>
                                <td class="text-end">{{ number_format($row['total_visitors']) }}</td>
                                <td class="text-end">{{ number_format($row['unique_visitors']) }}</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($row['download_clicks']) }}</td>
                                <td class="text-end pe-3"><span class="badge bg-success-subtle text-success">{{ $row['ctr'] }}%</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No landing page data in this range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="p-3 border-bottom fw-bold"><i class="fa-brands fa-meta text-info me-2"></i> Pixel Wise Report</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-3">Pixel</th>
                                <th class="text-end">PageView</th>
                                <th class="text-end">Download</th>
                                <th class="text-end pe-3">CAPI OK</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pixelReports as $px)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $px['pixel_name'] }}</div>
                                    <code class="text-muted">{{ $px['pixel_id'] }}</code>
                                </td>
                                <td class="text-end">{{ number_format($px['page_views']) }}</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($px['clicks']) }}</td>
                                <td class="text-end pe-3">{{ number_format($px['capi_ok']) }} / {{ number_format($px['capi_sent']) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">No pixels configured.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Campaign Wise (UTM) Report -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="p-3 border-bottom fw-bold"><i class="fa-solid fa-bullhorn text-danger me-2"></i> Campaign Wise Report (UTM Parameters)</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="bg-light text-muted">
                    <tr>
                        <th class="ps-3">UTM Source</th>
                        <th>UTM Medium</th>
                        <th>UTM Campaign</th>
                        <th>UTM Content</th>
                        <th class="text-end">Visitors</th>
                        <th class="text-end">Unique</th>
                        <th class="text-end">Download Clicks</th>
                        <th class="text-end pe-3">CTR</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaignReports as $camp)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $camp->utm_source ?? 'Direct / Organic' }}</td>
                        <td>{{ $camp->utm_medium ?? '-' }}</td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ $camp->utm_campaign ?? '-' }}</span></td>
                        <td>{{ $camp->utm_content ?? '-' }}</td>
                        <td class="text-end">{{ number_format($camp->total_visitors) }}</td>
                        <td class="text-end">{{ number_format($camp->unique_visitors) }}</td>
                        <td class="text-end fw-bold text-primary">{{ number_format($camp->download_clicks) }}</td>
                        <td class="text-end pe-3"><span class="badge bg-success-subtle text-success">{{ $camp->ctr }}%</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No campaign visits recorded in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Device / Country / Browser Breakdowns -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-mobile-screen text-primary me-2"></i> Device Wise Visitors</h6>
                @forelse($deviceBreakdown as $d)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <span>{{ $d->device_type ?: 'Unknown' }}</span>
                    <span class="fw-bold">{{ number_format($d->total) }}</span>
                </div>
                @empty
                <div class="text-muted small">No device data yet.</div>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-globe text-success me-2"></i> Country Wise Visitors</h6>
                @forelse($countryBreakdown as $c)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <span>{{ $c->country ?: 'Unknown' }}</span>
                    <span class="fw-bold">{{ number_format($c->total) }}</span>
                </div>
                @empty
                <div class="text-muted small">No country data yet.</div>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-window-maximize text-warning me-2"></i> Browser Wise Visitors</h6>
                @forelse($browserBreakdown as $b)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <span>{{ $b->browser ?: 'Unknown' }}</span>
                    <span class="fw-bold">{{ number_format($b->total) }}</span>
                </div>
                @empty
                <div class="text-muted small">No browser data yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Event Logs -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="p-3 border-bottom fw-bold"><i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i> Recent Event Activity Log</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="bg-light text-muted">
                    <tr>
                        <th class="ps-3">Time</th>
                        <th>Event</th>
                        <th>Event ID (Dedup)</th>
                        <th>Page</th>
                        <th>Pixel</th>
                        <th>Channel</th>
                        <th>Campaign</th>
                        <th class="pe-3">Device</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentEvents as $ev)
                    <tr>
                        <td class="ps-3 text-muted">{{ $ev->occurred_at?->format('M d, H:i:s') }}</td>
                        <td><span class="fw-bold">{{ $ev->event_name }}</span></td>
                        <td><code style="font-size:11px;">{{ \Illuminate\Support\Str::limit($ev->event_id, 22) }}</code></td>
                        <td>/{{ $ev->landingPage?->slug ?? '-' }}</td>
                        <td>{{ $ev->pixel?->pixel_name ?? 'Local Only' }}</td>
                        <td>
                            @if($ev->source === 'both')
                                <span class="badge bg-success-subtle text-success">Browser + CAPI</span>
                            @elseif($ev->source === 'server')
                                <span class="badge bg-info-subtle text-info">CAPI Only</span>
                            @else
                                <span class="badge bg-primary-subtle text-primary">Browser</span>
                            @endif
                        </td>
                        <td>{{ $ev->utm_campaign ?? '-' }}</td>
                        <td class="pe-3">{{ $ev->device_type ?? '-' }} / {{ $ev->browser ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No event logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx && window.Chart) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: @json($trendData['labels']),
                datasets: [
                    {
                        label: 'Total Visitors',
                        data: @json($trendData['visitors']),
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59,130,246,0.12)',
                        fill: true,
                        tension: 0.35
                    },
                    {
                        label: 'Unique Visitors',
                        data: @json($trendData['unique']),
                        borderColor: '#8b5cf6',
                        tension: 0.35
                    },
                    {
                        label: 'Download Clicks',
                        data: @json($trendData['clicks']),
                        borderColor: '#ec4899',
                        backgroundColor: 'rgba(236,72,153,0.12)',
                        fill: true,
                        tension: 0.35
                    }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    const barCtx = document.getElementById('eventsBarChart');
    if (barCtx && window.Chart) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: ['PageView', 'ViewContent', 'DownloadClick', 'Lead', 'Registration', 'Contact'],
                datasets: [{
                    label: 'Unique Events',
                    data: [
                        {{ $pageViewCount }},
                        {{ $viewContentCount }},
                        {{ $downloadClicks }},
                        {{ $leadCount }},
                        {{ $registrationCount }},
                        {{ $contactCount }}
                    ],
                    backgroundColor: ['#3b82f6', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#06b6d4'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>
@endpush
