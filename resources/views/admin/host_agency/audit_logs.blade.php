@extends('layouts.admin')

@section('title', 'Fraud & Activity Logs')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header">
        <h1 class="page-title"><i class="fa-solid fa-shield-halved text-danger"></i><span>Fraud Detection &amp; Financial Audit Logs</span></h1>
        <p class="page-subtitle">Immutable audit trail for duplicate live sessions, high-value gifting alerts, transfers, commission changes, and withdrawals.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Time</th><th>Category</th><th>Severity</th><th>Action</th><th>Description</th><th>Actor / IP</th></tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td><small class="text-muted">{{ $log->created_at?->format('Y-m-d H:i:s') }}</small></td>
                            <td><span class="badge bg-secondary-subtle text-secondary">{{ ucfirst($log->category) }}</span></td>
                            <td>
                                <span class="badge {{ $log->severity === 'critical' ? 'bg-danger' : ($log->severity === 'warning' ? 'bg-warning text-dark' : 'bg-info-subtle text-info') }}">
                                    {{ ucfirst($log->severity) }}
                                </span>
                            </td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->description }}</td>
                            <td>
                                <small>{{ $log->actor?->display_name ?? $log->actor?->name ?? 'System' }}</small>
                                <div><small class="text-muted">{{ $log->ip_address }}</small></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No audit logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
