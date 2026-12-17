@extends('layouts.admin')

@section('title', 'Host Management')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.host-agency.dashboard') }}" class="text-muted text-decoration-none" style="font-size: 13px;">Host &amp; Agency</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold" style="font-size: 13px;">Dual Host Management</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-microphone-lines text-primary"></i>
                <span>Host Management (Agency &amp; Independent)</span>
            </h1>
            <p class="page-subtitle">Manage Agency Hosts and Independent (Direct) Hosts separately. Independent Hosts earn directly with 0% Agency Commission.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-success rounded-3" data-bs-toggle="modal" data-bs-target="#addHostModal" onclick="presetHostType('independent')">
                <i class="fa-solid fa-user-plus"></i> + Add Independent Host
            </button>
            <button type="button" class="btn-ch-primary" data-bs-toggle="modal" data-bs-target="#addHostModal" onclick="presetHostType('agency')">
                <i class="fa-solid fa-plus-circle"></i> + Add Agency Host
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Dual Host Category Tabs -->
    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item">
            <a class="nav-link rounded-3 {{ $type === 'all' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.hosts', ['type' => 'all']) }}">
                All Hosts <span class="badge bg-dark-subtle text-dark ms-1">{{ $counts['all'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-3 {{ $type === 'agency' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.hosts', ['type' => 'agency']) }}">
                <i class="fa-solid fa-building me-1"></i> Agency Hosts <span class="badge bg-primary-subtle text-primary ms-1">{{ $counts['agency'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-3 {{ $type === 'independent' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('admin.host-agency.hosts', ['type' => 'independent']) }}">
                <i class="fa-solid fa-user-shield me-1"></i> Independent Hosts (Direct) <span class="badge bg-success-subtle text-success ms-1">{{ $counts['independent'] }}</span>
            </a>
        </li>
    </ul>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.host-agency.hosts') }}" class="row g-2 align-items-center">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search host code, name, email, account ID..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="agency_id" class="form-select">
                        <option value="">All Agencies</option>
                        @foreach($agencies as $ag)
                            <option value="{{ $ag->id }}" {{ request('agency_id') == $ag->id ? 'selected' : '' }}>{{ $ag->name }} ({{ $ag->agency_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 rounded-3"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('admin.host-agency.hosts', ['type' => $type]) }}" class="btn btn-light border rounded-3">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Hosts Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Host</th>
                        <th>Host Type</th>
                        <th>Agency</th>
                        <th>Commission</th>
                        <th>Live Hours</th>
                        <th>Gift Coins</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hosts as $host)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $host->user?->avatar_url }}" class="rounded-circle" width="38" height="38" alt="">
                                    <div>
                                        <div class="fw-bold">{{ $host->user?->display_name ?? $host->user?->name }}</div>
                                        <small class="text-muted">{{ $host->host_code }} · UID: {{ $host->user?->account_id ?? $host->user_id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($host->host_type === 'agency')
                                    <span class="badge bg-primary-subtle text-primary px-2 py-1">Agency Host</span>
                                @else
                                    <span class="badge bg-success-subtle text-success px-2 py-1">Independent (Direct)</span>
                                @endif
                            </td>
                            <td>
                                @if($host->agency)
                                    <div class="fw-semibold">{{ $host->agency->name }}</div>
                                    <small class="text-muted">{{ $host->agency->agency_code }}</small>
                                @else
                                    <span class="text-muted">Direct Platform (No Agency)</span>
                                @endif
                            </td>
                            <td>
                                @if($host->custom_host_percentage !== null)
                                    <span class="badge bg-warning-subtle text-warning">Custom: {{ $host->custom_host_percentage }}%</span>
                                @elseif($host->commissionConfig)
                                    <small>{{ $host->commissionConfig->name }}</small>
                                @else
                                    <small class="text-muted">{{ $host->host_type === 'independent' ? 'Global Independent' : 'Global Agency' }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $host->total_live_hours }} hrs</div>
                                <small class="text-muted">Target: {{ $host->monthly_target_hours }}h/mo</small>
                            </td>
                            <td class="fw-bold">{{ number_format($host->total_received_gifts_coins) }}</td>
                            <td>
                                <span class="badge {{ $host->status === 'active' ? 'bg-success' : ($host->status === 'suspended' ? 'bg-danger' : 'bg-warning') }}">
                                    {{ ucfirst($host->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.host-agency.hosts.toggle-status', $host->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $host->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }} rounded-3">
                                        {{ $host->status === 'active' ? 'Suspend' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">No hosts found for this category.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent border-top">{{ $hosts->links() }}</div>
    </div>
</div>

<!-- Add Host Modal (Dual Host Selection) -->
<div class="modal fade" id="addHostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.host-agency.hosts.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-primary me-2"></i>Register New Host (Dual Host)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Select Existing Chinchins User *</label>
                        <select name="user_id" class="form-select" required>
                            <option value="">-- Choose User --</option>
                            @foreach($eligibleUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->display_name ?? $u->name }} (ID: {{ $u->account_id ?? $u->id }} · {{ $u->email ?? $u->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Host Type *</label>
                        <select name="host_type" id="modalHostType" class="form-select" required onchange="toggleAgencyField()">
                            <option value="independent">Independent Host (Direct Admin · 0% Agency Commission)</option>
                            <option value="agency">Agency Host (Assigned to an Agency)</option>
                        </select>
                    </div>
                    <div class="col-md-6" id="modalAgencyWrap">
                        <label class="form-label fw-semibold">Assigned Agency <span id="agencyRequiredStar" class="text-danger">*</span></label>
                        <select name="agency_id" id="modalAgencyId" class="form-select">
                            <option value="">-- Select Agency --</option>
                            @foreach($agencies as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->name }} ({{ $ag->agency_code }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted" id="agencyHint">Disabled for Independent Hosts (agency_id stays NULL).</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Commission Configuration</label>
                        <select name="commission_config_id" class="form-select">
                            <option value="">Use Default Global Rule</option>
                            @foreach($commissionConfigs as $cfg)
                                <option value="{{ $cfg->id }}">{{ $cfg->name }} (H:{{ $cfg->host_percentage }}% / A:{{ $cfg->agency_percentage }}% / P:{{ $cfg->platform_percentage }}%)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Custom Host % (Optional)</label>
                        <input type="number" step="0.01" min="0" max="100" name="custom_host_percentage" class="form-control" placeholder="e.g. 70">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Daily Min Live Hours</label>
                        <input type="number" step="0.5" min="0" max="24" name="daily_min_hours" class="form-control" value="2">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Monthly Target Hours</label>
                        <input type="number" step="1" min="0" max="744" name="monthly_target_hours" class="form-control" value="60">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-ch-primary">Create &amp; Activate Host</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAgencyField() {
    const type = document.getElementById('modalHostType').value;
    const agencySelect = document.getElementById('modalAgencyId');
    const star = document.getElementById('agencyRequiredStar');
    if (type === 'independent') {
        agencySelect.value = '';
        agencySelect.disabled = true;
        agencySelect.required = false;
        star.style.display = 'none';
    } else {
        agencySelect.disabled = false;
        agencySelect.required = true;
        star.style.display = 'inline';
    }
}
function presetHostType(type) {
    document.getElementById('modalHostType').value = type;
    toggleAgencyField();
}
document.addEventListener('DOMContentLoaded', toggleAgencyField);
</script>
@endsection
