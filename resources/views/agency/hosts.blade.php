@extends('layouts.agency')
@section('title', 'Host List')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Host Management</h4>
        <p class="text-muted small mb-0">Monitor all hosts under {{ $agency->name }} with live Online, Busy &amp; Live status.</p>
    </div>
    <a href="{{ route('agency.host-requests') }}" class="btn btn-outline-primary rounded-pill px-4">
        <i class="fa-solid fa-user-plus me-1"></i> Host Requests
    </a>
</div>

<!-- 8 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Total Hosts</div><div class="fs-4 fw-bold">{{ $counts['total'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Active Hosts</div><div class="fs-4 fw-bold text-success">{{ $counts['active'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Inactive / Blocked</div><div class="fs-4 fw-bold text-danger">{{ $counts['inactive'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Online Now</div><div class="fs-4 fw-bold text-primary">{{ $counts['online'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Real Hosts</div><div class="fs-4 fw-bold text-info">{{ $counts['real'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Fake Hosts</div><div class="fs-4 fw-bold text-secondary">{{ $counts['fake'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Male Hosts</div><div class="fs-4 fw-bold" style="color:#2563eb;">{{ $counts['male'] }}</div></div></div>
    <div class="col-lg-3 col-6"><div class="ag-card p-3"><div class="text-muted small">Female Hosts</div><div class="fs-4 fw-bold" style="color:#ec4899;">{{ $counts['female'] }}</div></div></div>
</div>

<!-- Filters & Table -->
<div class="ag-card p-4">
    <form method="GET" class="row g-2 align-items-center mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search host name, email, or account ID...">
        </div>
        <div class="col-md-3">
            <select name="country" class="form-select form-select-sm rounded-pill">
                <option value="all">All Countries</option>
                @foreach($countries as $c)
                    <option value="{{ $c }}" {{ $country === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm rounded-pill">
                <option value="all">All Status</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended / Blocked</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-sm btn-primary w-100 rounded-pill" style="background:#7c3aed;border:none;">Filter</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Host</th>
                    <th>Gender</th>
                    <th>Country</th>
                    <th>ID Proof</th>
                    <th>Coins</th>
                    <th>Online</th>
                    <th>Busy</th>
                    <th>Live</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hosts as $h)
                @php
                    $u = $h->user;
                    $isLiveNow = $u && isset($liveHostIds[$u->id]);
                    $isOnlineNow = (bool) ($u?->is_online);
                    $isBusyNow = (bool) ($u?->is_busy ?? false);
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $u?->avatar_url ?? 'https://ui-avatars.com/api/?name=Host' }}" class="rounded-circle object-fit-cover" style="width:40px;height:40px;">
                            <div>
                                <a href="{{ route('agency.hosts.profile', $h->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $u?->display_name ?? 'Unknown' }}</a>
                                <div class="text-muted small">ID: {{ $u?->account_id ?? $h->user_id }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="small">{{ ucfirst($u?->gender ?? 'N/A') }}</td>
                    <td class="small">{{ $u?->country ?? 'Global' }}</td>
                    <td class="small">{{ $u?->kycVerification?->document_type ?? 'Not Uploaded' }}</td>
                    <td class="fw-bold text-warning">{{ number_format((int) ($u?->received_coins ?? 0)) }}</td>
                    <td>
                        <span class="badge rounded-pill {{ $isOnlineNow ? 'bg-success-subtle text-success' : 'bg-light text-muted' }}">
                            {{ $isOnlineNow ? 'Yes' : 'No' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill {{ $isBusyNow ? 'bg-warning-subtle text-warning' : 'bg-light text-muted' }}">
                            {{ $isBusyNow ? 'Yes' : 'No' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill {{ $isLiveNow ? 'bg-danger text-white' : 'bg-light text-muted' }}">
                            {{ $isLiveNow ? 'LIVE' : 'No' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill {{ $h->status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                            {{ ucfirst($h->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light border rounded-pill px-3 dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                <li><a class="dropdown-item" href="{{ route('agency.hosts.profile', $h->id) }}"><i class="fa-regular fa-id-card me-2 text-primary"></i>View Profile</a></li>
                                <li>
                                    <button type="button" class="dropdown-item" onclick="openNotifyModal({{ $h->id }}, '{{ addslashes($u?->display_name ?? 'Host') }}')">
                                        <i class="fa-regular fa-bell me-2 text-info"></i>Send Notification
                                    </button>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('agency.hosts.toggle-block', $h->id) }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item {{ $h->status === 'active' ? 'text-danger' : 'text-success' }}">
                                            <i class="fa-solid {{ $h->status === 'active' ? 'fa-ban' : 'fa-unlock' }} me-2"></i>
                                            {{ $h->status === 'active' ? 'Block Host' : 'Unblock Host' }}
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-5 text-muted">No hosts assigned to your agency yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $hosts->links() }}</div>
</div>

<!-- Send Notification Modal -->
<div class="modal fade" id="notifyHostModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="notifyHostForm" method="POST" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Send Notification to <span id="notifyHostName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Title</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Go Live Reminder">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Message</label>
                    <textarea name="message" class="form-control" rows="3" required placeholder="Write notification message..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Send</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openNotifyModal(hostId, hostName) {
    document.getElementById('notifyHostName').textContent = hostName;
    document.getElementById('notifyHostForm').action = "{{ url('/agency/hosts') }}/" + hostId + "/notify";
    new bootstrap.Modal(document.getElementById('notifyHostModal')).show();
}
</script>
@endpush
