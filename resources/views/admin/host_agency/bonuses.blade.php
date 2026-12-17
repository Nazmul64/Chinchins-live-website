@extends('layouts.admin')

@section('title', 'Host Salary & Bonuses')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-award text-warning"></i><span>Host Salary, Bonuses &amp; Incentives</span></h1>
            <p class="page-subtitle">Reward hosts for monthly targets, live hours, gift milestones, and special campaigns.</p>
        </div>
        <button type="button" class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#addBonusModal">
            <i class="fa-solid fa-gift"></i> Award Host Bonus
        </button>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Host</th><th>Type</th><th>Title &amp; Period</th><th>Target / Achieved</th><th>Amount</th><th>Status</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                    @forelse($bonuses as $b)
                        <tr>
                            <td class="fw-bold">{{ $b->host?->user?->display_name ?? $b->host?->host_code }}</td>
                            <td><span class="badge bg-info-subtle text-info">{{ str_replace('_', ' ', ucfirst($b->bonus_type)) }}</span></td>
                            <td><div>{{ $b->title }}</div><small class="text-muted">{{ $b->period_key }}</small></td>
                            <td>{{ $b->achieved_value }} / {{ $b->target_value }}</td>
                            <td class="fw-bold text-success">৳{{ number_format($b->bonus_amount, 2) }}</td>
                            <td><span class="badge {{ $b->status === 'paid' ? 'bg-success' : ($b->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($b->status) }}</span></td>
                            <td class="text-end">
                                @if($b->status === 'pending')
                                    <form method="POST" action="{{ route('admin.host-agency.bonuses.approve', $b->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success rounded-3">Approve &amp; Credit</button></form>
                                    <form method="POST" action="{{ route('admin.host-agency.bonuses.reject', $b->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger rounded-3">Reject</button></form>
                                @else
                                    <small class="text-muted">{{ ucfirst($b->status) }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No host bonuses created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $bonuses->links() }}</div>
    </div>
</div>

<!-- Award Bonus Modal -->
<div class="modal fade" id="addBonusModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.host-agency.bonuses.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom"><h5 class="modal-title fw-bold">Award Host Bonus</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Host *</label>
                    <select name="host_id" class="form-select" required>
                        @foreach($hosts as $h)
                            <option value="{{ $h->id }}">{{ $h->host_code }} - {{ $h->user?->display_name ?? $h->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Bonus Type *</label>
                    <select name="bonus_type" class="form-select" required>
                        <option value="monthly_target">Monthly Target Bonus</option>
                        <option value="weekly_target">Weekly Target Bonus</option>
                        <option value="live_hour">Live Hour Bonus</option>
                        <option value="gift_collection">Gift Collection Bonus</option>
                        <option value="new_host_joining">New Host Joining Bonus</option>
                        <option value="performance">Performance Bonus</option>
                        <option value="campaign">Special Campaign Bonus</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label fw-semibold">Title *</label><input type="text" name="title" class="form-control" required placeholder="e.g. 60 Hours Monthly Live Bonus"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Target Value</label><input type="number" step="0.01" name="target_value" class="form-control" value="60"></div>
                    <div class="col-6"><label class="form-label">Achieved Value</label><input type="number" step="0.01" name="achieved_value" class="form-control" value="60"></div>
                </div>
                <div class="mb-3"><label class="form-label fw-semibold">Bonus Amount (BDT) *</label><input type="number" step="0.01" name="bonus_amount" class="form-control" required></div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="credit_now" value="1" id="creditNow" checked>
                    <label class="form-check-label" for="creditNow">Approve &amp; credit immediately to Host Wallet</label>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Save Bonus</button>
            </div>
        </form>
    </div>
</div>
@endsection
