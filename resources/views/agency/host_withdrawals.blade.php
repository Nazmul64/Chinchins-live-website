@extends('layouts.agency')
@section('title', 'Host Withdrawal')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Host Withdrawal</h4>
    <p class="text-muted small mb-0">Track withdrawal requests submitted by hosts under {{ $agency->name }}.</p>
</div>

<!-- 8 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Total Requests</div><div class="fs-4 fw-bold">{{ $counts['total'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Pending</div><div class="fs-4 fw-bold text-warning">{{ $counts['pending'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Accepted</div><div class="fs-4 fw-bold text-success">{{ $counts['accepted'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Declined</div><div class="fs-4 fw-bold text-danger">{{ $counts['declined'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Pending Amount</div><div class="fs-4 fw-bold text-primary">{{ number_format($counts['pending_amount'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Received Today</div><div class="fs-4 fw-bold">{{ $counts['received_today'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Accepted Today</div><div class="fs-4 fw-bold text-success">{{ $counts['accepted_today'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Declined Today</div><div class="fs-4 fw-bold text-danger">{{ $counts['declined_today'] }}</div></div></div>
</div>

<div class="ag-card p-4">
    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'pending' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-withdrawals', ['tab' => 'pending']) }}">
                Pending ({{ $counts['pending'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'accepted' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-withdrawals', ['tab' => 'accepted']) }}">
                Accepted ({{ $counts['accepted'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'declined' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.host-withdrawals', ['tab' => 'declined']) }}">
                Declined ({{ $counts['declined'] }})
            </a>
        </li>
    </ul>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Host</th>
                    <th>Payment Method</th>
                    <th>Account</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($withdrawals as $w)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $w->requestedByUser?->display_name ?? $w->account_holder_name }}</div>
                        <div class="text-muted small">ID: {{ $w->requestedByUser?->account_id ?? $w->owner_id }}</div>
                    </td>
                    <td class="small">{{ $w->payment_method }}</td>
                    <td class="small text-muted">{{ $w->account_number }}</td>
                    <td class="fw-bold">{{ number_format((float) $w->amount, 2) }}</td>
                    <td class="small text-muted">{{ $w->created_at?->format('d M Y, h:i A') }}</td>
                    <td>
                        @if($w->status === 'approved')
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Accepted</span>
                        @elseif($w->status === 'rejected')
                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3">Declined</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning rounded-pill px-3">Pending</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No host withdrawal requests in this tab.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $withdrawals->links() }}</div>
</div>
@endsection
