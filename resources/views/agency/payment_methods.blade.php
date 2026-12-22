@extends('layouts.agency')
@section('title', 'Payment Method')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Payment Methods</h4>
    <p class="text-muted small mb-0">Available payout channels configured by Super Admin for Host &amp; Agency withdrawals.</p>
</div>

<div class="ag-card p-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>#</th>
                    <th>Method Name</th>
                    <th>Account / Details</th>
                    <th>Status</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                @forelse($methods as $index => $m)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $m->name }}</td>
                    <td class="small text-muted">{{ $m->account_number ?? $m->details ?? 'Standard Payout' }}</td>
                    <td><span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span></td>
                    <td class="small text-muted">{{ $m->updated_at?->format('d M Y') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">No active payment methods configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
