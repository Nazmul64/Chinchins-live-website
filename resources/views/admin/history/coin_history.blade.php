@extends('layouts.admin')

@section('title', 'Coin History')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-3">
        <h1 class="h3 fw-bold mb-1">Coin History</h1>
        <p class="text-muted small mb-0">Review coin plan purchases, admin adjustments, and gift coin ledger</p>
    </div>

    <!-- 5 Category Tabs -->
    <div class="d-flex gap-2 flex-wrap mb-4">
        @php
            $tabs = [
                'plan_buy'     => 'Coin Plan Buy',
                'admin_add'    => 'Coin Add By Admin',
                'admin_deduct' => 'Coin Deduct By Admin',
                'spend_gift'   => 'Spend Gift Coin',
                'earned_gift'  => 'Earned Gift Coin',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.coin-history.index', ['tab' => $key, 'search' => $search, 'date' => $dateFilter]) }}"
               class="btn btn-sm rounded-3 px-3 py-2 fw-semibold {{ $tab === $key ? 'text-white' : 'btn-light text-muted' }}"
               style="{{ $tab === $key ? 'background:#ec4899;' : '' }}">
                <i class="fa-solid fa-coins me-1"></i> {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.coin-history.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="d-flex gap-2 align-items-center">
                    @if($tab === 'plan_buy')
                        <select name="gateway" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                            <option value="all">All gateways</option>
                            @foreach($gateways as $gw)
                                <option value="{{ $gw }}" {{ $gateway === $gw ? 'selected' : '' }}>{{ $gw }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by ID, Name, User..." value="{{ $search }}" style="width: 240px;">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Transaction ID</th>
                            <th>User</th>
                            <th>Gateway / Source</th>
                            <th>Plan / Item</th>
                            <th>Coin</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @if($tab === 'plan_buy')
                                <tr>
                                    <td class="fw-semibold">{{ $row->transaction_id ?: ('TXN' . $row->id) }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $row->user?->display_name ?? 'User #' . $row->user_id }}</div>
                                        <small class="text-muted">USR{{ $row->user?->account_id ?? $row->user_id }}</small>
                                    </td>
                                    <td><span class="badge rounded-pill bg-success-subtle text-success">&bull; {{ $row->paymentMethod?->name ?? 'Wallet' }}</span></td>
                                    <td>{{ $row->coinPackage?->title ?? 'Coin Plan' }}</td>
                                    <td class="fw-bold text-success">+{{ number_format($row->coins ?? 0) }}</td>
                                    <td class="fw-bold">${{ number_format($row->amount ?? 0, 2) }}</td>
                                    <td class="text-muted text-nowrap">{{ $row->created_at?->format('d/m/Y, h:i A') }}</td>
                                </tr>
                            @elseif($tab === 'admin_add' || $tab === 'admin_deduct')
                                <tr>
                                    <td class="fw-semibold">CTX{{ $row->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $row->user?->display_name ?? 'User #' . $row->user_id }}</div>
                                        <small class="text-muted">USR{{ $row->user?->account_id ?? $row->user_id }}</small>
                                    </td>
                                    <td><span class="badge bg-info-subtle text-info">{{ $row->type ?? 'Admin' }}</span></td>
                                    <td>{{ $row->description ?: 'Manual Adjustment' }}</td>
                                    <td class="fw-bold {{ $row->amount >= 0 ? 'text-success' : 'text-danger' }}">{{ $row->amount >= 0 ? '+' : '' }}{{ number_format($row->amount) }}</td>
                                    <td>—</td>
                                    <td class="text-muted text-nowrap">{{ $row->created_at?->format('d/m/Y, h:i A') }}</td>
                                </tr>
                            @else
                                @php $u = $tab === 'spend_gift' ? $row->sender : $row->user; @endphp
                                <tr>
                                    <td class="fw-semibold">GFT{{ $row->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $u?->display_name ?? 'User #' . ($u?->id ?? 0) }}</div>
                                        <small class="text-muted">USR{{ $u?->account_id ?? ($u?->id ?? 0) }}</small>
                                    </td>
                                    <td><span class="badge bg-warning-subtle text-warning">Gift</span></td>
                                    <td>{{ $row->gift?->name ?? 'Gift' }} &times; {{ $row->quantity ?? 1 }}</td>
                                    <td class="fw-bold {{ $tab === 'earned_gift' ? 'text-success' : 'text-danger' }}">
                                        {{ $tab === 'earned_gift' ? '+' : '-' }}{{ number_format($row->total_coins ?? 0) }}
                                    </td>
                                    <td>—</td>
                                    <td class="text-muted text-nowrap">{{ $row->created_at?->format('d/m/Y, h:i A') }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">No records found for this category.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $rows->links() }}</div>
        </div>
    </div>
</div>
@endsection
