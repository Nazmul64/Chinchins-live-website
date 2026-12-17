@extends('layouts.agency')
@section('title', 'My Agency Hosts')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Agency Hosts &amp; Recruitment</h3>
    <button class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#recruitModal"><i class="fa-solid fa-user-plus me-1"></i> Recruit New Host</button>
</div>

<div class="card agency-card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Host</th><th>Joined</th><th>Live Hours</th><th>Gift Coins</th><th>Earnings</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($hosts as $h)
                    <tr>
                        <td class="fw-bold">{{ $h->user?->display_name ?? $h->user?->name }} <small class="text-muted">({{ $h->host_code }})</small></td>
                        <td><small>{{ $h->joined_at?->format('Y-m-d') }}</small></td>
                        <td>{{ $h->total_live_hours }} hrs</td>
                        <td>{{ number_format($h->total_received_gifts_coins) }}</td>
                        <td class="text-success fw-bold">৳{{ number_format($h->monthly_earned ?? 0, 2) }}</td>
                        <td><span class="badge {{ $h->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($h->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No hosts assigned to your agency yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent">{{ $hosts->links() }}</div>
</div>

<div class="card agency-card">
    <div class="card-header bg-transparent border-bottom py-3"><h5 class="mb-0 fw-bold">Recent Recruitment Applications</h5></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Applicant</th><th>User ID</th><th>Status</th><th>Submitted</th></tr></thead>
            <tbody>
                @forelse($applications as $a)
                    <tr>
                        <td class="fw-bold">{{ $a->full_name }}</td>
                        <td>#{{ $a->user_id }}</td>
                        <td><span class="badge {{ $a->status === 'approved' ? 'bg-success' : ($a->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($a->status) }}</span></td>
                        <td><small class="text-muted">{{ $a->created_at?->diffForHumans() }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No recruitment applications submitted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="recruitModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('agency.hosts.recruit') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Recruit New Agency Host</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label fw-semibold">Chinchins User Account ID / Email *</label><input type="text" name="user_identifier" class="form-control" required placeholder="e.g. 12345678 or user@email.com"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Application Note</label><textarea name="application_note" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit for Admin Approval</button>
            </div>
        </form>
    </div>
</div>
@endsection
