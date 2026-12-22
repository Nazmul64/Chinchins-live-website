@extends('layouts.admin')

@section('title', 'R-Coin & Gift Monetization')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">R-Coin Earnings &amp; Gift Monetization</h1>
        <p class="text-muted small mb-0">Configure Diamond-to-R-Coin conversion, Platform Commission %, Withdrawal Limits, and monitor Host / Co-Host financial ledgers.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3">{{ $errors->first() }}</div>
    @endif

    <!-- Financial Summary Cards (Daily / Weekly / Monthly / Co-Host) -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Today (Diamonds / R-Coins)</div>
                <div class="fs-5 fw-bold text-primary">{{ number_format($reports['today_diamonds']) }} 💎</div>
                <div class="small text-success fw-semibold">{{ number_format($reports['today_rcoins'], 2) }} R-Coins</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Weekly (Diamonds / R-Coins)</div>
                <div class="fs-5 fw-bold text-info">{{ number_format($reports['weekly_diamonds']) }} 💎</div>
                <div class="small text-success fw-semibold">{{ number_format($reports['weekly_rcoins'], 2) }} R-Coins</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Monthly Commission</div>
                <div class="fs-5 fw-bold text-warning">{{ number_format($reports['monthly_commission'], 2) }} 💎</div>
                <div class="small text-muted">From {{ number_format($reports['monthly_diamonds']) }} Diamonds</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Co-Host Direct Earnings</div>
                <div class="fs-5 fw-bold" style="color:#ec4899;">{{ number_format($reports['cohost_rcoins_total'], 2) }} R</div>
                <div class="small text-muted">Pending Withdrawals: <strong>{{ $reports['pending_withdrawals'] }}</strong></div>
            </div>
        </div>
    </div>

    <!-- Admin Conversion & Commission Settings Form -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h5 class="fw-bold mb-3"><i class="fa-solid fa-sliders text-primary me-2"></i>Conversion &amp; Commission Configuration</h5>
        <form method="POST" action="{{ route('admin.monetization-rules.update') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Platform Commission (%)</label>
                    <input type="number" step="0.01" min="0" max="95" name="platform_commission_percent" class="form-control" value="{{ $settings->platform_commission_percent }}" required>
                    <div class="form-text">Creator receives {{ number_format(100 - $settings->platform_commission_percent, 2) }}%</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Diamond → R-Coin Rate</label>
                    <input type="number" step="0.0001" min="0.0001" name="diamond_to_rcoin_rate" class="form-control" value="{{ $settings->diamond_to_rcoin_rate }}" required>
                    <div class="form-text">1 Net Diamond = X R-Coins</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">R-Coin → Payout Rate</label>
                    <input type="number" step="0.0001" min="0.0001" name="rcoin_to_currency_rate" class="form-control" value="{{ $settings->rcoin_to_currency_rate }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Min Withdraw (R-Coin)</label>
                    <input type="number" min="1" name="min_withdrawal_rcoins" class="form-control" value="{{ $settings->min_withdrawal_rcoins }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Max Withdraw (R-Coin)</label>
                    <input type="number" min="1" name="max_withdrawal_rcoins" class="form-control" value="{{ $settings->max_withdrawal_rcoins }}" required>
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center pt-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="allow_cohost_direct_gifts" value="1" id="cohostDirect" {{ $settings->allow_cohost_direct_gifts ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold" for="cohostDirect">Enable Direct Co-Host Gift Earnings (Separate from Main Host)</label>
                    </div>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Save Rules</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabs: Financial Ledger vs Creator Withdrawals -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <ul class="nav nav-pills gap-2 mb-3">
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ $tab === 'ledger' ? 'active' : 'bg-light text-dark' }}" href="{{ route('admin.monetization-rules.index', ['tab' => 'ledger']) }}">
                    Financial Audit Ledger
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ $tab === 'withdrawals' ? 'active' : 'bg-light text-dark' }}" href="{{ route('admin.monetization-rules.index', ['tab' => 'withdrawals']) }}">
                    R-Coin Withdrawals ({{ $reports['pending_withdrawals'] }} Active)
                </a>
            </li>
        </ul>

        @if($tab === 'withdrawals')
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th>Ref</th>
                            <th>Creator</th>
                            <th>R-Coins</th>
                            <th>Payout</th>
                            <th>Method / Account</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($withdrawals as $w)
                        <tr>
                            <td class="fw-semibold">{{ $w->reference_code }}</td>
                            <td>{{ $w->user?->display_name ?? 'User #'.$w->user_id }}</td>
                            <td class="fw-bold text-primary">{{ number_format((float) $w->rcoins_amount, 2) }} R</td>
                            <td class="fw-bold text-success">{{ number_format((float) $w->payout_amount, 2) }} {{ $w->currency_code }}</td>
                            <td><div>{{ $w->payment_method }}</div><small class="text-muted">{{ $w->account_holder_name }} • {{ $w->account_number }}</small></td>
                            <td><span class="badge bg-light text-dark border rounded-pill px-3">{{ ucfirst($w->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                @if(!in_array($w->status, ['completed', 'rejected']))
                                    <form method="POST" action="{{ route('admin.monetization-rules.withdrawal-status', $w->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="completed">
                                        <button class="btn btn-sm btn-success rounded-pill px-3">Complete</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.monetization-rules.withdrawal-status', $w->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="processing">
                                        <button class="btn btn-sm btn-outline-primary rounded-pill px-2">Process</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.monetization-rules.withdrawal-status', $w->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2">Reject &amp; Refund</button>
                                    </form>
                                @else
                                    <span class="text-muted">Finalized</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No R-Coin withdrawal requests yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $withdrawals->links() }}</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th>Ref</th>
                            <th>Type</th>
                            <th>Sender → Recipient</th>
                            <th>Role</th>
                            <th>Diamonds</th>
                            <th>Commission</th>
                            <th>R-Coins</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ledger as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row->ledger_ref }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $row->entry_type }}</span></td>
                            <td>{{ $row->sender?->display_name ?? 'System' }} → <strong>{{ $row->recipient?->display_name ?? 'User #'.$row->recipient_id }}</strong></td>
                            <td><span class="badge {{ $row->recipient_role === 'co_host' ? 'bg-info-subtle text-info' : 'bg-primary-subtle text-primary' }}">{{ $row->recipient_role }}</span></td>
                            <td>{{ number_format((float) $row->diamond_value, 2) }}</td>
                            <td class="text-warning">{{ number_format((float) $row->commission_diamonds, 2) }} ({{ $row->commission_percent }}%)</td>
                            <td class="fw-bold {{ $row->rcoins_amount >= 0 ? 'text-success' : 'text-danger' }}">{{ $row->rcoins_amount >= 0 ? '+' : '' }}{{ number_format((float) $row->rcoins_amount, 2) }} R</td>
                            <td class="text-muted">{{ $row->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No financial ledger entries recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $ledger->links() }}</div>
        @endif
    </div>
</div>
@endsection
