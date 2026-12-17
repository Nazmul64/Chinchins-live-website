@extends('layouts.admin')

@section('title', 'Host & Agency Withdrawals')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header">
        <h1 class="page-title"><i class="fa-solid fa-money-bill-transfer text-success"></i><span>Host &amp; Agency Withdrawals</span></h1>
        <p class="page-subtitle">Separate payout workflow for Host Earnings and Agency Commissions with atomic balance-lock protection.</p>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger rounded-3">{{ session('error') }}</div>@endif

    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item"><a class="nav-link rounded-3 {{ $ownerType === 'all' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.withdrawals', ['owner_type' => 'all']) }}">All Requests</a></li>
        <li class="nav-item"><a class="nav-link rounded-3 {{ $ownerType === 'host' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.withdrawals', ['owner_type' => 'host']) }}">Host Withdrawals <span class="badge bg-warning text-dark ms-1">{{ $counts['pending_host'] }}</span></a></li>
        <li class="nav-item"><a class="nav-link rounded-3 {{ $ownerType === 'agency' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.withdrawals', ['owner_type' => 'agency']) }}">Agency Withdrawals <span class="badge bg-warning text-dark ms-1">{{ $counts['pending_agency'] }}</span></a></li>
    </ul>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Ref</th><th>Owner</th><th>Amount</th><th>Method &amp; Account</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($withdrawals as $wd)
                        <tr>
                            <td><code>{{ $wd->withdrawal_reference }}</code></td>
                            <td>
                                <span class="badge {{ $wd->owner_type === 'agency' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success' }}">{{ ucfirst($wd->owner_type) }}</span>
                                <div class="fw-bold">{{ $wd->user?->display_name ?? $wd->user?->name }}</div>
                            </td>
                            <td class="fw-bold text-dark">৳{{ number_format($wd->amount, 2) }}</td>
                            <td>
                                <div class="fw-semibold">{{ strtoupper($wd->payment_method) }}</div>
                                <small class="text-muted">{{ $wd->account_number }} ({{ $wd->account_holder_name }})</small>
                            </td>
                            <td>
                                <span class="badge {{ $wd->status === 'paid' ? 'bg-success' : (in_array($wd->status, ['rejected','cancelled']) ? 'bg-danger' : 'bg-warning text-dark') }}">
                                    {{ ucfirst($wd->status) }}
                                </span>
                                @if($wd->transaction_reference)<div><small class="text-muted">Tx: {{ $wd->transaction_reference }}</small></div>@endif
                            </td>
                            <td><small class="text-muted">{{ $wd->created_at?->format('Y-m-d H:i') }}</small></td>
                            <td class="text-end">
                                @if(!in_array($wd->status, ['paid', 'rejected', 'cancelled']))
                                    <form method="POST" action="{{ route('admin.host-agency.withdrawals.approve', $wd->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="target_status" value="paid">
                                        <button type="submit" class="btn btn-sm btn-success rounded-3">Mark Paid</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.host-agency.withdrawals.reject', $wd->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Reject &amp; Refund</button>
                                    </form>
                                @else
                                    <small class="text-muted">Completed</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No withdrawal requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent">{{ $withdrawals->links() }}</div>
    </div>
</div>
@endsection
