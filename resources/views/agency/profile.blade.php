@extends('layouts.agency')
@section('title', 'Agency Profile & Setting')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Agency Profile &amp; Settings</h4>
    <p class="text-muted small mb-0">Manage your agency account overview, contact details, and password.</p>
</div>

<div class="row g-4">
    <!-- Account Overview -->
    <div class="col-lg-4">
        <div class="ag-card p-4 text-center mb-4">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold fs-2 mb-3" style="width:84px;height:84px;background:linear-gradient(135deg,#7c3aed,#ec4899);">
                {{ strtoupper(substr($agency->name, 0, 1)) }}
            </div>
            <h5 class="fw-bold mb-1">{{ $agency->name }}</h5>
            <div class="text-muted small mb-2">Agency Code: <span class="badge bg-light text-dark border">{{ $agency->code }}</span></div>
            <span class="badge rounded-pill px-3 {{ $agency->status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                {{ ucfirst($agency->status) }}
            </span>
        </div>

        <div class="ag-card p-4">
            <h6 class="fw-bold mb-3">Account Overview</h6>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Host Coins</span>
                <span class="fw-bold text-warning">{{ number_format($hostCoins) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Total Earning</span>
                <span class="fw-bold text-primary">{{ number_format((float) $wallet->total_earnings, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Net Available</span>
                <span class="fw-bold text-success">{{ number_format((float) $wallet->available_balance, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Total Withdraw</span>
                <span class="fw-bold">{{ number_format($totalWithdraw, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 small">
                <span class="text-muted">Commission Rate</span>
                <span class="fw-bold">{{ number_format((float) $agency->commission_rate, 1) }}%</span>
            </div>
        </div>
    </div>

    <!-- Editable Profile Details -->
    <div class="col-lg-8">
        <div class="ag-card p-4">
            <h6 class="fw-bold mb-3">Profile Details</h6>
            <form method="POST" action="{{ route('agency.profile.update') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Agency Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $agency->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $agency->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $agency->phone) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Country</label>
                        <input type="text" name="country" class="form-control" value="{{ old('country', $agency->country) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description / Notes</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $agency->notes) }}</textarea>
                    </div>
                </div>
                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
