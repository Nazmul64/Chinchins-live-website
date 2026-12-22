@extends('layouts.agency')
@section('title', 'Live Host')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Live Host</h4>
    <p class="text-muted small mb-0">Real-time overview of hosts currently live streaming under {{ $agency->name }}.</p>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Total Live Hosts</div>
            <div class="fs-4 fw-bold text-danger">{{ $counts['total'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Male Live Hosts</div>
            <div class="fs-4 fw-bold text-primary">{{ $counts['male'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Female Live Hosts</div>
            <div class="fs-4 fw-bold" style="color:#ec4899;">{{ $counts['female'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Real Live Hosts</div>
            <div class="fs-4 fw-bold text-success">{{ $counts['real'] }}</div>
        </div>
    </div>
</div>

<div class="ag-card p-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Host</th>
                    <th>Room Title</th>
                    <th>Channel</th>
                    <th>Viewers</th>
                    <th>Started At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($liveStreams as $stream)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $stream->host?->avatar_url ?? 'https://ui-avatars.com/api/?name=Live' }}" class="rounded-circle object-fit-cover" style="width:38px;height:38px;">
                            <div>
                                <div class="fw-semibold">{{ $stream->host?->display_name ?? 'Host' }}</div>
                                <div class="text-muted small">ID: {{ $stream->host?->account_id ?? $stream->host_id }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="fw-semibold">{{ $stream->title ?? 'Live Room' }}</td>
                    <td class="small text-muted">{{ $stream->channel_name ?? '—' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $stream->viewer_count ?? 0 }}</span></td>
                    <td class="small text-muted">{{ $stream->created_at?->diffForHumans() }}</td>
                    <td><span class="badge bg-danger rounded-pill px-3">● LIVE</span></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No hosts from your agency are live streaming right now.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
