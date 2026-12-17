@extends('layouts.admin')

@section('title', 'Host Attendance & Live Performance')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header">
        <h1 class="page-title"><i class="fa-solid fa-clock text-primary"></i><span>Host Attendance &amp; Live Sessions</span></h1>
        <p class="page-subtitle">Server-side verified Live Stream &amp; Party Room durations with automatic duplicate multi-device session detection.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-bottom py-3">
            <h5 class="mb-0 fw-bold">Backend-Verified Live Sessions</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Host</th><th>Session Type</th><th>Started</th><th>Ended</th><th>Total Duration</th><th>Valid Attendance</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($sessions as $s)
                        <tr>
                            <td class="fw-bold">{{ $s->host?->user?->display_name ?? $s->host?->host_code }}</td>
                            <td><span class="badge bg-info-subtle text-info">{{ str_replace('_', ' ', ucfirst($s->session_type)) }}</span></td>
                            <td><small>{{ $s->started_at?->format('Y-m-d H:i:s') }}</small></td>
                            <td><small>{{ $s->ended_at?->format('Y-m-d H:i:s') ?? 'Live Now' }}</small></td>
                            <td>{{ gmdate('H:i:s', $s->duration_seconds) }}</td>
                            <td class="fw-bold text-success">{{ gmdate('H:i:s', $s->valid_duration_seconds) }}</td>
                            <td>
                                <span class="badge {{ $s->status === 'completed' ? 'bg-success' : ($s->status === 'flagged_duplicate' ? 'bg-danger' : ($s->status === 'live' ? 'bg-primary' : 'bg-warning text-dark')) }}">
                                    {{ str_replace('_', ' ', ucfirst($s->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No host live sessions tracked yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $sessions->links() }}</div>
    </div>
</div>
@endsection
