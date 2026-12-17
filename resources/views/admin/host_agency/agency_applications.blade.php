@extends('layouts.admin')

@section('title', 'Agency Applications')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header">
        <h1 class="page-title"><i class="fa-solid fa-building-circle-check text-primary"></i><span>Agency Applications</span></h1>
        <p class="page-subtitle">Review incoming Agency partner applications and activate official Agency accounts.</p>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Agency Name</th>
                        <th>Applicant User</th>
                        <th>Contact &amp; Country</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td class="fw-bold">{{ $app->agency_name }}</td>
                            <td>{{ $app->user?->display_name ?? $app->user?->name }} <small class="text-muted">(#{{ $app->user_id }})</small></td>
                            <td><small>{{ $app->phone }} · {{ $app->email }} · {{ $app->country }}</small></td>
                            <td><span class="badge {{ $app->status === 'approved' ? 'bg-success' : ($app->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($app->status) }}</span></td>
                            <td><small class="text-muted">{{ $app->created_at?->diffForHumans() }}</small></td>
                            <td class="text-end">
                                @if(in_array($app->status, ['pending', 'under_review']))
                                    <form method="POST" action="{{ route('admin.host-agency.agency-applications.approve', $app->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3">Approve &amp; Create</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.host-agency.agency-applications.reject', $app->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Reject</button>
                                    </form>
                                @else
                                    <small class="text-muted">Processed</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No agency applications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $applications->links() }}</div>
    </div>
</div>
@endsection
