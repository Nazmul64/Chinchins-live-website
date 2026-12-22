@extends('layouts.agency')
@section('title', 'Host Request')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Host Request</h4>
        <p class="text-muted small mb-0">Review, accept, or decline host applications for {{ $agency->name }}.</p>
    </div>
    <button class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;" data-bs-toggle="modal" data-bs-target="#recruitHostModal">
        <i class="fa-solid fa-user-plus me-1"></i> Recruit Host
    </button>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Total Requests</div>
            <div class="fs-4 fw-bold text-primary">{{ $counts['total'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Pending</div>
            <div class="fs-4 fw-bold text-warning">{{ $counts['pending'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Accepted</div>
            <div class="fs-4 fw-bold text-success">{{ $counts['accepted'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Declined</div>
            <div class="fs-4 fw-bold text-danger">{{ $counts['rejected'] }}</div>
        </div>
    </div>
</div>

<!-- Tabs & Search -->
<div class="ag-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <ul class="nav nav-pills gap-2">
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ $tab === 'pending' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-requests', ['tab' => 'pending']) }}">
                    Pending ({{ $counts['pending'] }})
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ $tab === 'accepted' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-requests', ['tab' => 'accepted']) }}">
                    Accepted ({{ $counts['accepted'] }})
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ $tab === 'declined' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-requests', ['tab' => 'declined']) }}">
                    Declined ({{ $counts['rejected'] }})
                </a>
            </li>
        </ul>

        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search host name or ID...">
            <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Search</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Applicant</th>
                    <th>Account ID</th>
                    <th>Country</th>
                    <th>Phone / Email</th>
                    <th>Applied At</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $app)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $app->user?->avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode($app->full_name) }}" class="rounded-circle object-fit-cover" style="width:38px;height:38px;">
                            <div>
                                <div class="fw-semibold">{{ $app->full_name ?: $app->user?->display_name }}</div>
                                <div class="text-muted small">{{ $app->user?->gender ? ucfirst($app->user->gender) : 'N/A' }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $app->user?->account_id ?? 'N/A' }}</span></td>
                    <td>{{ $app->country ?: ($app->user?->country ?? 'Global') }}</td>
                    <td class="small">
                        <div>{{ $app->email ?: $app->user?->email }}</div>
                        <div class="text-muted">{{ $app->phone ?: $app->user?->phone }}</div>
                    </td>
                    <td class="small text-muted">{{ $app->created_at?->format('d M Y, h:i A') }}</td>
                    <td>
                        @if($app->status === 'approved')
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Accepted</span>
                        @elseif($app->status === 'rejected')
                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3">Declined</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning rounded-pill px-3">Pending</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if(in_array($app->status, ['pending', 'under_review']))
                            <form method="POST" action="{{ route('agency.host-requests.accept', $app->id) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success rounded-pill px-3"><i class="fa-solid fa-check me-1"></i>Accept</button>
                            </form>
                            <form method="POST" action="{{ route('agency.host-requests.decline', $app->id) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger rounded-pill px-3"><i class="fa-solid fa-xmark me-1"></i>Decline</button>
                            </form>
                        @else
                            <span class="text-muted small">{{ $app->rejection_reason ?: 'Processed' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">No host requests found in this tab.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $applications->links() }}</div>
</div>

<!-- Recruit Host Modal -->
<div class="modal fade" id="recruitHostModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('agency.hosts.recruit') }}" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Recruit New Host</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">User Account ID / Email</label>
                    <input type="text" name="user_identifier" class="form-control" required placeholder="e.g. 100234 or user@email.com">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Phone (Optional)</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Note</label>
                    <textarea name="application_note" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Submit Request</button>
            </div>
        </form>
    </div>
</div>
@endsection
