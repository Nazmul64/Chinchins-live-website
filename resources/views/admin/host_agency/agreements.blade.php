@extends('layouts.admin')

@section('title', 'Digital Agreements')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-file-contract text-primary"></i><span>Host &amp; Agency Digital Agreements</span></h1>
            <p class="page-subtitle">Manage versioned contracts for Agency Hosts, Independent Hosts, and Official Agencies.</p>
        </div>
        <button class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#newAgreementModal">
            <i class="fa-solid fa-plus-circle"></i> Publish Agreement
        </button>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif

    <div class="row g-4">
        @forelse($agreements as $ag)
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge bg-primary-subtle text-primary mb-1">{{ str_replace('_', ' ', ucfirst($ag->agreement_type)) }}</span>
                                <h5 class="fw-bold mb-0">{{ $ag->title }} <small class="text-muted">v{{ $ag->version }}</small></h5>
                            </div>
                            <span class="badge {{ $ag->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $ag->is_active ? 'Active' : 'Archived' }}</span>
                        </div>
                        <p class="small text-muted mb-2">{{ $ag->commission_summary }}</p>
                        <div class="bg-light rounded-3 p-3 small" style="white-space: pre-line; max-height: 180px; overflow-y: auto;">{{ $ag->content }}</div>
                    </div>
                    <div class="card-footer bg-transparent border-top d-flex justify-content-between small text-muted">
                        <span>Min Hours: {{ $ag->min_live_hours }}h/mo</span>
                        <span>Accepted by: <strong>{{ $ag->acceptances_count }}</strong> users</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">No agreements published yet.</div></div>
        @endforelse
    </div>
</div>

<div class="modal fade" id="newAgreementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.host-agency.agreements.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom"><h5 class="modal-title fw-bold">Publish Digital Agreement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Type *</label>
                        <select name="agreement_type" class="form-select" required>
                            <option value="agency_host">Agency Host</option>
                            <option value="independent_host">Independent Host</option>
                            <option value="agency">Official Agency</option>
                        </select>
                    </div>
                    <div class="col-md-5"><label class="form-label fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">Version *</label><input type="text" name="version" class="form-control" value="1.1" required></div>
                    <div class="col-md-6"><label class="form-label">Commission Summary</label><input type="text" name="commission_summary" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Min Live Hours</label><input type="number" step="0.5" name="min_live_hours" class="form-control" value="60"></div>
                    <div class="col-md-3"><label class="form-label">Monthly Target</label><input type="number" name="monthly_target" class="form-control" value="100000"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Agreement Terms *</label><textarea name="content" class="form-control" rows="6" required></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Publish Agreement</button>
            </div>
        </form>
    </div>
</div>
@endsection
