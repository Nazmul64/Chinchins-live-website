@extends('layouts.admin')

@section('title', 'Broadcast Gifts')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Broadcast Gift</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Broadcast Gift</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.gifts.index') }}" class="btn text-white rounded-pill px-4 fw-bold" style="background: linear-gradient(135deg, #f43f5e, #ec4899);">
            <i class="fa-solid fa-plus me-1"></i> Create Broadcast Gift
        </a>
    </div>

    <!-- Top 3 Cards: Total / Active / Inactive -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width: 38px; height: 38px; background: #e0e7ff; color: #4f46e5;">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div class="text-muted small">Total</div>
                    <div class="fw-bolder fs-2">{{ $totalBroadcast }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width: 38px; height: 38px; background: #dcfce7; color: #16a34a;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="text-muted small">Active</div>
                    <div class="fw-bolder fs-2">{{ $activeBroadcast }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width: 38px; height: 38px; background: #f1f5f9; color: #64748b;">
                        <i class="fa-solid fa-circle-pause"></i>
                    </div>
                    <div class="text-muted small">Inactive</div>
                    <div class="fw-bolder fs-2">{{ $inactiveBroadcast }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Broadcast Gift Items Table -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Broadcast Gift Catalog</h6>
                <div class="d-flex align-items-center gap-2">
                    <form action="{{ route('admin.gifts.broadcast') }}" method="GET" class="d-flex gap-2">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All</option>
                            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name or URL..." value="{{ $search }}" style="width: 220px;">
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Gift</th>
                            <th>Format</th>
                            <th>Coins Price</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($broadcastGifts as $gift)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $gift->image_url }}" alt="" style="width: 42px; height: 42px; border-radius: 10px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $gift->name }}</div>
                                            <small class="text-muted">{{ Str::limit($gift->animation_full_url, 48) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-danger-subtle text-danger">{{ strtoupper($gift->format ?: 'IMAGE') }}</span></td>
                                <td class="fw-bold text-warning">{{ number_format($gift->coins) }} Coins</td>
                                <td>{{ ucfirst($gift->category) }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $gift->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                        {{ $gift->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('admin.gifts.toggle-broadcast', $gift->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Remove Broadcast</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No broadcast gift records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $broadcastGifts->links() }}
        </div>
    </div>

    <!-- Broadcast Gift Incoming/Outgoing Audit Ledger -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h6 class="fw-bold mb-1">Live Broadcast Gift Audit Log (Incoming & Outgoing Verification)</h6>
            <p class="text-muted small mb-3">Track every gift sent inside live broadcasts with exact sender, host recipient, coins deducted, and admin platform revenue.</p>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Time</th>
                            <th>Sender</th>
                            <th>Host / Recipient</th>
                            <th>Gift</th>
                            <th>Qty</th>
                            <th>Total Coins</th>
                            <th>Host Share (50%)</th>
                            <th>Admin Rev (50%)</th>
                            <th>Stream / Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBroadcastLogs as $log)
                            @php
                                $coinsVal = (int) ($log->total_coins ?? $log->coins_spent ?? 0);
                                $hostVal = (int) round($coinsVal * 0.5);
                                $adminVal = $coinsVal - $hostVal;
                                $rcpt = $log->receiver ?? $log->user;
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $log->created_at?->format('M j, Y g:i A') }}</td>
                                <td class="fw-semibold">{{ $log->sender?->display_name ?? 'User #' . $log->sender_id }}</td>
                                <td class="fw-semibold">{{ $rcpt?->display_name ?? 'User #' . ($log->receiver_id ?? $log->user_id) }}</td>
                                <td>{{ $log->gift?->name ?? 'Gift #' . $log->gift_id }}</td>
                                <td class="fw-bold">{{ $log->quantity ?? 1 }}</td>
                                <td class="fw-bold text-warning">{{ number_format($coinsVal) }}</td>
                                <td class="fw-bold text-primary">{{ number_format($hostVal) }}</td>
                                <td class="fw-bold text-success">{{ number_format($adminVal) }}</td>
                                <td class="text-muted">{{ $log->stream_id ?? $log->live_room_id ?? ($log->context ?? 'Broadcast') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">No live broadcast gift transfers recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
