@extends('layouts.agency')
@section('title', 'Agency Commissions')
@section('content')
<h3 class="fw-bold mb-4">Agency Commission Ledger</h3>
<div class="card agency-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Host</th><th>Gross Gift Coins</th><th>Rate</th><th>Commission Earned</th><th>Date</th></tr></thead>
            <tbody>
                @forelse($earnings as $e)
                    <tr>
                        <td class="fw-bold">{{ $e->host?->user?->display_name ?? $e->host?->host_code }}</td>
                        <td>{{ number_format($e->gross_coins) }}</td>
                        <td>{{ $e->commission_percentage }}%</td>
                        <td class="text-primary fw-bold">৳{{ number_format($e->commission_amount, 2) }}</td>
                        <td><small class="text-muted">{{ $e->created_at?->format('Y-m-d H:i') }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No commissions earned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent">{{ $earnings->links() }}</div>
</div>
@endsection
