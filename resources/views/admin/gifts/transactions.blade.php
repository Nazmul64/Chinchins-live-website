@extends('layouts.admin')

@section('title', 'Gift Transactions')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gift Transactions</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Gift Transactions</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Top 3 Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 40px; height: 40px; background: #fef3c7; color: #d97706;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div class="text-muted small mb-1">Coins spent (completed)</div>
                    <div class="fw-bolder fs-2">{{ number_format($totalCoinsSpent) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 40px; height: 40px; background: #e0f2fe; color: #0284c7;">
                        <i class="fa-regular fa-gem"></i>
                    </div>
                    <div class="text-muted small mb-1">Diamonds credited to recipients</div>
                    <div class="fw-bolder fs-2">{{ number_format($diamondsCredited) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 40px; height: 40px; background: #dcfce7; color: #16a34a;">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div class="text-muted small mb-1">Platform revenue (completed)</div>
                    <div class="fw-bolder fs-2">{{ number_format($platformRevenue) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gift Send Ledger -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Gift send ledger</h6>
                    <small class="text-muted">Every gift sent, from the backend's ledger.</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <form action="{{ route('admin.gifts.transactions') }}" method="GET" class="d-flex gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search sender, recipient, gift..." value="{{ $search }}" style="width: 210px;">
                    </form>
                    <a href="{{ route('admin.gifts.transactions', ['status' => 'all', 'search' => $search]) }}" class="btn btn-sm rounded-3 {{ $statusFilter === 'all' ? 'btn-primary' : 'btn-light' }}">All</a>
                    <a href="{{ route('admin.gifts.transactions', ['status' => 'completed', 'search' => $search]) }}" class="btn btn-sm rounded-3 {{ $statusFilter === 'completed' ? 'btn-primary' : 'btn-light' }}">Completed</a>
                    <a href="{{ route('admin.gifts.transactions', ['status' => 'failed', 'search' => $search]) }}" class="btn btn-sm rounded-3 {{ $statusFilter === 'failed' ? 'btn-primary' : 'btn-light' }}">Failed</a>
                    <a href="{{ route('admin.gifts.transactions', request()->query()) }}" class="btn btn-sm btn-outline-secondary rounded-3"><i class="fa-solid fa-rotate me-1"></i>Refresh</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Sender</th>
                            <th>Recipients</th>
                            <th>Gift</th>
                            <th>Qty</th>
                            <th>Coins</th>
                            <th>Diamonds</th>
                            <th>Platform</th>
                            <th>Share</th>
                            <th>Room / Live</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            @php
                                $coinsVal = (int) ($tx->total_coins ?? $tx->coins_spent ?? 0);
                                $diamondsVal = (int) round($coinsVal * ($sharePercent / 100));
                                $platformVal = $coinsVal - $diamondsVal;
                                $statusVal = $tx->status ?? 'completed';
                                $recipient = $useGiftTransactions ? $tx->receiver : $tx->user;
                                $roomRef = $useGiftTransactions ? ($tx->stream_id ?: ($tx->live_room_id ?: 'Direct')) : ($tx->context ?: 'Direct');
                            @endphp
                            <tr style="font-size: 13px;">
                                <td class="text-muted text-nowrap">{{ $tx->created_at?->format('M j, Y, g:i A') }}</td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 {{ $statusVal === 'completed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                        {{ $statusVal }}
                                    </span>
                                </td>
                                <td class="fw-semibold">{{ $tx->sender?->display_name ?? $tx->sender?->name ?? 'User #' . $tx->sender_id }}</td>
                                <td class="fw-semibold">{{ $recipient?->display_name ?? $recipient?->name ?? 'User #' . ($tx->receiver_id ?? $tx->user_id) }}</td>
                                <td>{{ $tx->gift?->name ?? 'Gift #' . $tx->gift_id }}</td>
                                <td class="fw-bold">{{ number_format($tx->quantity ?? 1) }}</td>
                                <td class="fw-bold">{{ number_format($coinsVal) }}</td>
                                <td class="fw-bold text-primary">{{ number_format($diamondsVal) }}</td>
                                <td class="fw-semibold text-success">{{ number_format($platformVal) }}</td>
                                <td class="text-muted">{{ $sharePercent }}%</td>
                                <td class="text-muted">{{ $roomRef }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">No gift transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
