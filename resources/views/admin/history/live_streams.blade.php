@extends('layouts.admin')

@section('title', 'Live Stream History')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Live Stream History</h1>
        <p class="text-muted small mb-0">Browse past live sessions by stream type, date, and host.</p>
    </div>

    <!-- 6 KPI Cards -->
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">ENDED STREAMS</div>
                <div class="fw-bolder fs-4">{{ number_format($endedStreams) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100" style="background: linear-gradient(135deg, #ecfeff, #ffffff);">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">ENDED TODAY</div>
                <div class="fw-bolder fs-4 text-info">{{ number_format($endedToday) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">UNIQUE VIEWERS</div>
                <div class="fw-bolder fs-4 text-danger">{{ number_format($uniqueViewers) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">AVG VIEWERS / STREAM</div>
                <div class="fw-bolder fs-4 text-success">{{ number_format($avgViewers) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">GIFT EARNINGS</div>
                <div class="fw-bolder fs-4 text-warning">{{ number_format($giftEarnings) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100" style="background: linear-gradient(135deg, #fdf2f8, #ffffff);">
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">AVG DURATION</div>
                <div class="fw-bolder fs-4">{{ floor($avgDurationSecs / 60) }}m {{ $avgDurationSecs % 60 }}s</div>
            </div>
        </div>
    </div>

    <!-- Stream Type Filter Pills -->
    <div class="d-flex gap-2 flex-wrap mb-3">
        @foreach(['all' => 'All', 'video' => 'Video Live', 'audio' => 'Audio Live', 'multi' => 'Multi Live'] as $k => $lbl)
            <a href="{{ route('admin.live-stream-history.index', ['type' => $k, 'search' => $search, 'date' => $dateFilter]) }}"
               class="btn btn-sm rounded-3 px-3 fw-semibold {{ $type === $k ? 'text-white' : 'btn-light text-muted' }}"
               style="{{ $type === $k ? 'background:#ec4899;' : '' }}">{{ $lbl }}</a>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.live-stream-history.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Live Stream History</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $sessions->total() }} sessions</span>
                </div>
                <div class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search host or session..." value="{{ $search }}" style="width: 220px;">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Session</th>
                            <th>Type</th>
                            <th>Viewers</th>
                            <th>Coins</th>
                            <th>Status</th>
                            <th>Started</th>
                            <th>Ended</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $s)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $s->host?->avatar_url }}" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $s->host?->display_name ?? 'Host #' . $s->host_id }}</div>
                                            <small class="text-muted">USR{{ $s->host?->account_id ?? $s->host_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">{{ $s->channel_name ?: ('Live_' . $s->id) }}</td>
                                <td>
                                    @php $st = strtolower($s->stream_type ?? 'video'); @endphp
                                    <span class="badge rounded-pill px-2 py-1 {{ $st === 'audio' ? 'bg-info-subtle text-info' : 'bg-danger-subtle text-danger' }}">
                                        {{ $st === 'audio' ? 'Audio Live' : ($st === 'multi' ? 'Multi Live' : 'Video Live') }}
                                    </span>
                                </td>
                                <td class="fw-bold">{{ number_format($s->viewer_count ?? 0) }}</td>
                                <td class="fw-bold text-warning">{{ number_format($s->total_gifts_coins ?? 0) }}</td>
                                <td><span class="badge bg-secondary-subtle text-secondary">{{ ucfirst($s->status ?? 'ended') }}</span></td>
                                <td class="text-muted text-nowrap">{{ $s->started_at?->format('d/m/Y, h:i A') ?? $s->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-muted text-nowrap">{{ $s->ended_at?->format('d/m/Y, h:i A') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted">No live stream sessions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $sessions->links() }}</div>
        </div>
    </div>
</div>
@endsection
