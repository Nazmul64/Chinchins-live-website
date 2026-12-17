@extends('layouts.agency')
@section('title', 'Agency Withdrawals')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Agency Withdrawals</h3>
        <small class="text-muted">Available: <strong class="text-success">৳{{ number_format($wallet->available_balance, 2) }}</strong> · Locked: ৳{{ number_format($wallet->locked_balance, 2) }}</small>
    </div>
    <button class="btn btn-success rounded-3" data-bs-toggle="modal" data-bs-target="#wdModal"><i class="fa-solid fa-money-bill-wave me-1"></i> Request Withdrawal</button>
</div>

<div class="card agency-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Ref</th><th>Amount</th><th>Method &amp; Account</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                @forelse($withdrawals as $w)
                    <tr>
                        <td><code>{{ $w->withdrawal_reference }}</code></td>
                        <td class="fw-bold">৳{{ number_format($w->amount, 2) }}</td>
                        <td>{{ strtoupper($w->payment_method) }} · {{ $w->account_number }}</td>
                        <td><span class="badge {{ $w->status === 'paid' ? 'bg-success' : (in_array($w->status, ['rejected','cancelled']) ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($w->status) }}</span></td>
                        <td><small class="text-muted">{{ $w->created_at?->format('Y-m-d H:i') }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No withdrawal requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent">{{ $withdrawals->links() }}</div>
</div>

<div class="modal fade" id="wdModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('agency.withdrawals.request') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Request Agency Payout</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label fw-semibold">Amount (BDT) *</label><input type="number" step="0.01" min="100" max="{{ $wallet->available_balance }}" name="amount" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Method *</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="paypal">PayPal</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label fw-semibold">Account Number *</label><input type="text" name="account_number" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">Account Holder Name *</label><input type="text" name="account_holder_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Note</label><textarea name="request_note" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Submit Withdrawal</button>
            </div>
        </form>
    </div>
</div>
@endsection
