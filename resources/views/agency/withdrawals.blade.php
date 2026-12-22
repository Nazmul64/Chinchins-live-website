@extends('layouts.agency')
@section('title', 'Agency Withdrawal')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Agency Withdrawal</h4>
        <p class="text-muted small mb-0">Available Balance: <strong class="text-success">{{ number_format((float) $wallet->available_balance, 2) }} {{ $wallet->currency ?? 'BDT' }}</strong></p>
    </div>
    <button class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;" data-bs-toggle="modal" data-bs-target="#addAgencyWithdrawModal">
        <i class="fa-solid fa-plus me-1"></i> Add Withdrawal Request
    </button>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Total Requests</div><div class="fs-4 fw-bold">{{ $counts['total'] }}</div></div></div>
    <div class="col-md-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Pending</div><div class="fs-4 fw-bold text-warning">{{ $counts['pending'] }}</div></div></div>
    <div class="col-md-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Accepted</div><div class="fs-4 fw-bold text-success">{{ $counts['accepted'] }}</div></div></div>
    <div class="col-md-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Declined</div><div class="fs-4 fw-bold text-danger">{{ $counts['declined'] }}</div></div></div>
</div>

<div class="ag-card p-4">
    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'pending' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.withdrawals', ['tab' => 'pending']) }}">
                Pending ({{ $counts['pending'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'accepted' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.withdrawals', ['tab' => 'accepted']) }}">
                Accepted ({{ $counts['accepted'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill {{ $tab === 'declined' ? 'active' : 'bg-light text-dark' }}" href="{{ route('agency.withdrawals', ['tab' => 'declined']) }}">
                Declined ({{ $counts['declined'] }})
            </a>
        </li>
    </ul>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Payment Method</th>
                    <th>Account Holder</th>
                    <th>Account Number</th>
                    <th>Amount</th>
                    <th>Requested At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($withdrawals as $w)
                <tr>
                    <td class="fw-semibold">{{ $w->payment_method }}</td>
                    <td>{{ $w->account_holder_name }}</td>
                    <td class="small text-muted">{{ $w->account_number }}</td>
                    <td class="fw-bold text-primary">{{ number_format((float) $w->amount, 2) }}</td>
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
                <tr><td colspan="6" class="text-center py-5 text-muted">No agency withdrawal requests in this tab.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $withdrawals->links() }}</div>
</div>

<!-- Add Agency Withdrawal Modal -->
<div class="modal fade" id="addAgencyWithdrawModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('agency.withdrawals.request') }}" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Request Agency Withdrawal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Amount (Available: {{ number_format((float) $wallet->available_balance, 2) }})</label>
                    <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                        @forelse($methods as $mName)
                            <option value="{{ $mName }}">{{ $mName }}</option>
                        @empty
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="USDT">USDT</option>
                        @endforelse
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Account Holder Name</label>
                    <input type="text" name="account_holder_name" class="form-control" required value="{{ $agency->name }}">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Account Number / Wallet Address</label>
                    <input type="text" name="account_number" class="form-control" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Note (Optional)</label>
                    <textarea name="request_note" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Submit to Admin</button>
            </div>
        </form>
    </div>
</div>
@endsection
