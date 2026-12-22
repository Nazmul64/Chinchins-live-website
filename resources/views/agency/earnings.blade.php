@extends('layouts.agency')
@section('title', 'Agency Earning')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Agency Earning</h4>
        <p class="text-muted small mb-0">Detailed breakdown of agency commissions across gifts, calls, and chats.</p>
    </div>
    <form method="GET" class="d-flex gap-2 align-items-center">
        <input type="date" name="date" value="{{ $dateFilter }}" class="form-control form-control-sm rounded-pill px-3">
        <button class="btn btn-sm btn-primary rounded-pill px-3" style="background:#7c3aed;border:none;">Select Date</button>
        @if($dateFilter)
            <a href="{{ route('agency.earnings') }}" class="btn btn-sm btn-light border rounded-pill px-3">Reset</a>
        @endif
    </form>
</div>

<!-- 8 Earning Breakdown KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Total Earning</div><div class="fs-4 fw-bold text-primary">{{ number_format($breakdown['total'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Live Gift</div><div class="fs-4 fw-bold text-success">{{ number_format($breakdown['live_gift'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Video Call Gift</div><div class="fs-4 fw-bold text-info">{{ number_format($breakdown['video_gift'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Chat With Host</div><div class="fs-4 fw-bold text-warning">{{ number_format($breakdown['chat_host'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Chat Gift</div><div class="fs-4 fw-bold" style="color:#ec4899;">{{ number_format($breakdown['chat_gift'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Private Audio Call</div><div class="fs-4 fw-bold" style="color:#8b5cf6;">{{ number_format($breakdown['private_audio'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Private Video Call</div><div class="fs-4 fw-bold" style="color:#0ea5e9;">{{ number_format($breakdown['private_video'], 2) }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Random Video Call</div><div class="fs-4 fw-bold" style="color:#f97316;">{{ number_format($breakdown['random_video'], 2) }}</div></div></div>
</div>

<!-- Earning Ledger Table -->
<div class="ag-card p-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Host (Receiver)</th>
                    <th>Description / Source</th>
                    <th>Gross Coins</th>
                    <th>Host Share</th>
                    <th>Agency Commission</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($earnings as $e)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $e->host?->user?->display_name ?? 'Host #'.$e->host_id }}</div>
                        <div class="text-muted small">ID: {{ $e->host?->user?->account_id ?? $e->host_id }}</div>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', (string) ($e->source_type ?? 'commission'))) }}</span></td>
                    <td class="small">{{ number_format((float) ($e->hostEarning?->gross_amount ?? 0), 2) }}</td>
                    <td class="small text-success">{{ number_format((float) ($e->hostEarning?->host_amount ?? 0), 2) }}</td>
                    <td class="fw-bold text-primary">+{{ number_format((float) $e->commission_amount, 2) }}</td>
                    <td class="small text-muted">{{ $e->created_at?->format('d M Y, h:i A') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No agency earnings recorded for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $earnings->links() }}</div>
</div>
@endsection
