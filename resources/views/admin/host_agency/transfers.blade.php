@extends('layouts.admin')

@section('title', 'Host Transfers & Type Conversion')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-right-left text-primary"></i><span>Host Transfers &amp; Type Conversion</span></h1>
            <p class="page-subtitle">Transfer hosts between agencies or convert Independent ↔ Agency Host with complete immutable audit history.</p>
        </div>
        <button type="button" class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#newTransferModal">
            <i class="fa-solid fa-shuffle"></i> Initiate Transfer / Conversion
        </button>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger rounded-3">{{ session('error') }}</div>@endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Host</th>
                        <th>Request Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Status</th>
                        <th>Effective</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $tr)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $tr->host?->user?->display_name ?? $tr->host?->host_code }}</div>
                                <small class="text-muted">{{ $tr->host?->host_code }}</small>
                            </td>
                            <td><span class="badge bg-info-subtle text-info">{{ str_replace('_', ' ', ucfirst($tr->request_type)) }}</span></td>
                            <td>
                                <small>{{ ucfirst($tr->previous_host_type ?? 'new') }}</small>
                                <div>{{ $tr->previousAgency?->name ?? 'Direct (No Agency)' }}</div>
                            </td>
                            <td>
                                <small>{{ ucfirst($tr->new_host_type) }}</small>
                                <div class="fw-semibold">{{ $tr->newAgency?->name ?? 'Independent (Direct)' }}</div>
                            </td>
                            <td><span class="badge {{ $tr->transfer_status === 'approved' ? 'bg-success' : ($tr->transfer_status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($tr->transfer_status) }}</span></td>
                            <td><small class="text-muted">{{ $tr->effective_at?->format('Y-m-d H:i') ?? 'Pending' }}</small></td>
                            <td class="text-end">
                                @if(in_array($tr->transfer_status, ['pending', 'agency_accepted']))
                                    <form method="POST" action="{{ route('admin.host-agency.transfers.approve', $tr->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success rounded-3">Approve</button></form>
                                    <form method="POST" action="{{ route('admin.host-agency.transfers.reject', $tr->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger rounded-3">Reject</button></form>
                                @else
                                    <small class="text-muted">Finalized</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No host transfers recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $transfers->links() }}</div>
    </div>
</div>

<!-- New Transfer Modal -->
<div class="modal fade" id="newTransferModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.host-agency.transfers.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Transfer / Convert Host</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Select Host *</label>
                    <select name="host_id" class="form-select" required>
                        @foreach($hosts as $h)
                            <option value="{{ $h->id }}">{{ $h->host_code }} - {{ $h->user?->display_name ?? $h->user?->name }} ({{ ucfirst($h->host_type) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Target Host Type *</label>
                    <select name="new_host_type" id="transferHostType" class="form-select" required onchange="document.getElementById('transferAgencyId').disabled = (this.value === 'independent')">
                        <option value="agency">Agency Host</option>
                        <option value="independent">Independent Host (Direct Admin · Remove Agency)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Target Agency</label>
                    <select name="new_agency_id" id="transferAgencyId" class="form-select">
                        <option value="">-- Select Target Agency --</option>
                        @foreach($agencies as $ag)
                            <option value="{{ $ag->id }}">{{ $ag->name }} ({{ $ag->agency_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason / Note</label>
                    <textarea name="reason" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Execute Transfer</button>
            </div>
        </form>
    </div>
</div>
@endsection
