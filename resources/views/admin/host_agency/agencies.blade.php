@extends('layouts.admin')

@section('title', 'Agency Management')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-building-user text-primary"></i><span>Agency Management</span></h1>
            <p class="page-subtitle">Create and manage official Chinchins Live Agencies separately from Coin Resellers.</p>
        </div>
        <button type="button" class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#createAgencyModal">
            <i class="fa-solid fa-plus-circle"></i> Create New Agency
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3">{{ $errors->first() }}</div>
    @endif

    <!-- Public Agency Portal Links Info Bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4" style="background: linear-gradient(135deg, #f5f3ff, #ffffff);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="small">
                <div class="fw-bold text-primary mb-1"><i class="fa-solid fa-link me-1"></i> Official Agency Portal URLs</div>
                <div>
                    <span class="text-muted">Agency Login:</span>
                    <a href="{{ route('agency.login') }}" target="_blank" class="fw-semibold">{{ route('agency.login') }}</a>
                    <span class="mx-2 text-muted">|</span>
                    <span class="text-muted">Agency Registration / Apply:</span>
                    <a href="{{ route('agency.register') }}" target="_blank" class="fw-semibold">{{ route('agency.register') }}</a>
                </div>
            </div>
            <a href="{{ route('agency.dashboard') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Agency Portal
            </a>
        </div>
    </div>

    <div class="row g-4">
        @forelse($agencies as $ag)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $ag->logo_url }}" class="rounded-3" width="48" height="48" alt="">
                                <div>
                                    <h5 class="mb-0 fw-bold">{{ $ag->name }}</h5>
                                    <small class="text-muted">{{ $ag->agency_code }} · Invite: <code>{{ $ag->invite_code }}</code></small>
                                </div>
                            </div>
                            <span class="badge {{ $ag->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($ag->status) }}</span>
                        </div>
                        <div class="row g-2 text-center bg-light rounded-3 p-2 mb-3">
                            <div class="col-4">
                                <div class="small text-muted">Hosts</div>
                                <div class="fw-bold">{{ $ag->active_hosts_count }} / {{ $ag->hosts_count }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">Commission</div>
                                <div class="fw-bold text-primary">৳{{ number_format($ag->total_commission ?? 0, 2) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">Tier</div>
                                <div class="fw-bold">{{ $ag->tier_level }}</div>
                            </div>
                        </div>
                        <div class="small text-muted mb-2">
                            <div><i class="fa-solid fa-user-tie me-1"></i> Owner: <strong>{{ $ag->owner?->display_name ?? $ag->owner?->name }}</strong></div>
                            <div><i class="fa-solid fa-envelope me-1"></i> {{ $ag->email ?: 'N/A' }} · {{ $ag->phone ?: 'N/A' }}</div>
                            <div><i class="fa-solid fa-globe me-1"></i> {{ $ag->country ?: 'Bangladesh' }}</div>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center gap-1 flex-wrap">
                        <a href="{{ route('admin.host-agency.hosts', ['type' => 'agency', 'agency_id' => $ag->id]) }}" class="btn btn-sm btn-outline-primary rounded-3">View Hosts</a>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3"
                                    onclick="openResetAgencyPwd({{ $ag->id }}, '{{ addslashes($ag->name) }}', '{{ addslashes($ag->email ?: ($ag->owner?->email ?? '')) }}', '{{ $ag->status }}')">
                                <i class="fa-solid fa-key"></i> Password
                            </button>
                            <form method="POST" action="{{ route('admin.host-agency.agencies.update', $ag->id) }}" class="d-inline">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $ag->name }}">
                                <input type="hidden" name="status" value="{{ $ag->status === 'active' ? 'suspended' : 'active' }}">
                                <button type="submit" class="btn btn-sm {{ $ag->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }} rounded-3">
                                    {{ $ag->status === 'active' ? 'Suspend' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">No agencies created yet. Click "Create New Agency" to start.</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $agencies->links() }}</div>
</div>

<!-- Create Agency Modal -->
<div class="modal fade" id="createAgencyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.host-agency.agencies.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Create Official Agency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Agency Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. BD Official Agency" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Existing User (Optional)</label>
                        <select name="owner_user_id" class="form-select">
                            <option value="">-- Create Brand New Agency Account Below --</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->display_name ?? $u->name }} (ID: {{ $u->account_id ?? $u->id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Agency Owner Name</label>
                        <input type="text" name="owner_name" class="form-control" placeholder="Required if creating new account">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Login Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Min 6 characters (for /agency/login)">
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Login Email</label><input type="email" name="email" class="form-control" placeholder="agency@example.com"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Phone Number</label><input type="text" name="phone" class="form-control" placeholder="+8801XXXXXXXXX"></div>
                    <div class="col-md-4"><label class="form-label">Country</label><input type="text" name="country" class="form-control" value="Bangladesh"></div>
                    <div class="col-md-6">
                        <label class="form-label">Commission Rule</label>
                        <select name="commission_config_id" class="form-select">
                            <option value="">Default Global Agency Rule</option>
                            @foreach($commissionConfigs as $cfg)
                                <option value="{{ $cfg->id }}">{{ $cfg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Custom Agency %</label><input type="number" step="0.01" min="0" max="50" name="custom_agency_percentage" class="form-control" placeholder="10"></div>
                    <div class="col-md-3">
                        <label class="form-label">Tier Level</label>
                        <select name="tier_level" class="form-select">
                            <option value="D">D</option><option value="C">C</option><option value="B">B</option><option value="A">A</option><option value="S">S</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Min Host Requirement</label><input type="number" name="min_host_requirement" class="form-control" value="5"></div>
                    <div class="col-md-6"><label class="form-label">Monthly Target Coins</label><input type="number" name="monthly_target_coins" class="form-control" value="500000"></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_act_as_reseller" value="1" id="canReseller">
                            <label class="form-check-label" for="canReseller">Allow this Agency Owner to also operate as Coin Reseller (separate ledger)</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Create Agency</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Agency Password Modal -->
<div class="modal fade" id="resetAgencyPwdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="resetAgencyPwdForm" method="POST" class="modal-content rounded-4 border-0">
            @csrf @method('PUT')
            <input type="hidden" name="name" id="rpAgencyNameInput">
            <input type="hidden" name="status" id="rpAgencyStatusInput">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Set / Reset Login Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 small text-muted">Agency: <strong id="rpAgencyLabel" class="text-dark"></strong></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Login Email</label>
                    <input type="email" name="email" id="rpAgencyEmail" class="form-control" required>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">New Password *</label>
                    <input type="password" name="new_password" class="form-control" minlength="6" required placeholder="Min 6 characters">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Update Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetAgencyPwd(id, name, email, status) {
    document.getElementById('rpAgencyLabel').textContent = name;
    document.getElementById('rpAgencyNameInput').value = name;
    document.getElementById('rpAgencyStatusInput').value = status;
    document.getElementById('rpAgencyEmail').value = email;
    document.getElementById('resetAgencyPwdForm').action = "{{ url('/admin/host-agency/agencies') }}/" + id;
    new bootstrap.Modal(document.getElementById('resetAgencyPwdModal')).show();
}
</script>
@endsection
