@extends('layouts.admin')

@section('title', 'Host Applications')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header">
        <h1 class="page-title"><i class="fa-solid fa-file-signature text-primary"></i><span>Host Applications</span></h1>
        <p class="page-subtitle">Review and approve Agency-recruited and Independent Host applications. Earnings commission only activates after Admin approval.</p>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger rounded-3">{{ session('error') }}</div>@endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Applicant</th>
                        <th>Host Type</th>
                        <th>Agency / Source</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $app->full_name ?: ($app->user?->display_name ?? $app->user?->name) }}</div>
                                <small class="text-muted">User #{{ $app->user_id }} ({{ $app->user?->account_id }})</small>
                            </td>
                            <td>
                                <span class="badge {{ $app->host_type === 'agency' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success' }}">
                                    {{ ucfirst($app->host_type) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $app->agency?->name ?? 'Direct (Independent)' }}</div>
                                <small class="text-muted">Source: {{ ucfirst($app->recruitment_source) }}</small>
                            </td>
                            <td><small>{{ $app->phone ?: $app->email }}</small></td>
                            <td><span class="badge {{ $app->status === 'approved' ? 'bg-success' : ($app->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($app->status) }}</span></td>
                            <td><small class="text-muted">{{ $app->created_at?->diffForHumans() }}</small></td>
                            <td class="text-end">
                                @if(in_array($app->status, ['pending', 'under_review']))
                                    <form method="POST" action="{{ route('admin.host-agency.host-applications.approve', $app->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.host-agency.host-applications.reject', $app->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Reject</button>
                                    </form>
                                @else
                                    <small class="text-muted">Reviewed</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No host applications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $applications->links() }}</div>
    </div>
</div>
@endsection
