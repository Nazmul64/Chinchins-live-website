@extends('layouts.admin')

@section('title', 'Commission Settings')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-percent text-primary"></i><span>Commission Settings</span></h1>
            <p class="page-subtitle">Configure Global, Agency-specific, Independent Host, and Campaign commission splits. Changes only affect future transactions.</p>
        </div>
        <button type="button" class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#addCommissionModal">
            <i class="fa-solid fa-plus-circle"></i> New Commission Rule
        </button>
    </div>

    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger rounded-3">{{ session('error') }}</div>@endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Rule Name</th>
                        <th>Scope / Host Type</th>
                        <th>Host %</th>
                        <th>Agency %</th>
                        <th>Platform %</th>
                        <th>Coin → BDT Rate</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($configs as $cfg)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $cfg->name }} @if($cfg->is_default)<span class="badge bg-primary ms-1">Default</span>@endif</div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary">{{ str_replace('_', ' ', ucfirst($cfg->scope)) }}</span>
                                <span class="badge {{ $cfg->host_type === 'independent' ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info' }}">{{ ucfirst($cfg->host_type) }}</span>
                            </td>
                            <td class="fw-bold text-success">{{ $cfg->host_percentage }}%</td>
                            <td class="fw-bold text-primary">{{ $cfg->agency_percentage }}%</td>
                            <td class="fw-bold">{{ $cfg->platform_percentage }}%</td>
                            <td>1 Coin = {{ $cfg->coin_to_currency_rate }} {{ $cfg->currency }}</td>
                            <td><span class="badge {{ $cfg->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($cfg->status) }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.host-agency.commissions.toggle', $cfg->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary rounded-3">{{ $cfg->status === 'active' ? 'Disable' : 'Enable' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">No commission configurations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Commission Modal -->
<div class="modal fade" id="addCommissionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.host-agency.commissions.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Create Commission Configuration</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Rule Name *</label><input type="text" name="name" class="form-control" required placeholder="e.g. VIP Agency Split 65/10/25"></div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Scope *</label>
                        <select name="scope" class="form-select" required>
                            <option value="global_agency">Global Agency</option>
                            <option value="global_independent">Global Independent</option>
                            <option value="agency">Agency-Specific</option>
                            <option value="host">Host-Specific</option>
                            <option value="campaign">Campaign</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Host Type *</label>
                        <select name="host_type" id="commHostType" class="form-select" required onchange="if(this.value==='independent'){document.getElementById('commAgencyPct').value=0;document.getElementById('commAgencyPct').readOnly=true;}else{document.getElementById('commAgencyPct').readOnly=false;}">
                            <option value="agency">Agency Host</option>
                            <option value="independent">Independent Host</option>
                            <option value="both">Both</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Host % *</label><input type="number" step="0.01" name="host_percentage" class="form-control" value="60" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Agency % *</label><input type="number" step="0.01" name="agency_percentage" id="commAgencyPct" class="form-control" value="10" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Platform % *</label><input type="number" step="0.01" name="platform_percentage" class="form-control" value="30" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Coin → Currency Rate (1 Coin =) *</label><input type="number" step="0.0001" name="coin_to_currency_rate" class="form-control" value="0.1000" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Currency *</label><input type="text" name="currency" class="form-control" value="BDT" required></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDefaultRule">
                            <label class="form-check-label" for="isDefaultRule">Set as Default rule for this Scope</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Save Commission Rule</button>
            </div>
        </form>
    </div>
</div>
@endsection
