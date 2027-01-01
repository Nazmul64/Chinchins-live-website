@extends('layouts.admin')

@section('title', 'Countries Management (Live AJAX)')

@section('content')
<div class="container-fluid py-3">
    <div id="countryAjaxToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px;"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">🌍 Worldwide Countries Control (Real-Time AJAX)</h4>
            <div class="text-muted small">Only countries switched <strong>ON</strong> here will appear in Flutter <strong>Registration</strong> and <strong>Home Country Filter</strong> — synced instantly via AJAX without reload.</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold" onclick="bulkToggleCountries(true)">
                ✅ Enable All
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold" onclick="bulkToggleCountries(false)">
                ⛔ Disable All (Keep BD)
            </button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">TOTAL COUNTRIES</div>
                <div class="fs-3 fw-bold text-primary" id="cntTotal">{{ $totalCount }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">ACTIVE IN APP (ON)</div>
                <div class="fs-3 fw-bold text-success" id="cntActive">{{ $activeCount }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">HIDDEN FROM APP (OFF)</div>
                <div class="fs-3 fw-bold text-secondary" id="cntInactive">{{ $inactiveCount }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-sm btn-primary active" onclick="setStatusFilter('all', this)">All</button>
                <button type="button" class="btn btn-sm btn-outline-success" onclick="setStatusFilter('active', this)">Active Only</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setStatusFilter('inactive', this)">Inactive Only</button>
            </div>
            <input type="text" id="countrySearchInput" class="form-control form-control-sm rounded-pill px-3" style="max-width:300px;" placeholder="🔍 Search country name, code, dial code..." oninput="filterCountryRows()">
        </div>

        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>Country</th>
                        <th>ISO Code</th>
                        <th>Dial Code</th>
                        <th>Status</th>
                        <th class="text-end" style="width:160px;">Show in App (AJAX)</th>
                    </tr>
                </thead>
                <tbody id="countriesTableBody">
                    @foreach($countries as $idx => $c)
                        <tr class="country-row"
                            data-search="{{ strtolower($c->name . ' ' . $c->code . ' ' . $c->iso3 . ' ' . $c->dial_code) }}"
                            data-active="{{ $c->is_active ? '1' : '0' }}">
                            <td class="text-muted small">{{ $idx + 1 }}</td>
                            <td class="fw-semibold">
                                <span class="me-2" style="font-size:20px;">{{ $c->flag }}</span>
                                {{ $c->name }}
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $c->code }}</span></td>
                            <td class="text-muted small">{{ $c->dial_code }}</td>
                            <td>
                                <span id="badge-country-{{ $c->id }}" class="badge rounded-pill {{ $c->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $c->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="form-check form-switch d-inline-block mb-0">
                                    <input class="form-check-input js-country-switch"
                                           type="checkbox"
                                           style="width:44px;height:22px;cursor:pointer;"
                                           data-id="{{ $c->id }}"
                                           {{ $c->is_active ? 'checked' : '' }}
                                           onchange="toggleCountry({{ $c->id }}, this)">
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentStatusFilter = 'all';

function showCountryToast(msg, ok = true) {
    const t = document.getElementById('countryAjaxToast');
    t.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger') + ' rounded-3 shadow-sm position-fixed';
    t.textContent = msg;
    t.classList.remove('d-none');
    setTimeout(() => t.classList.add('d-none'), 3000);
}

function setStatusFilter(mode, btn) {
    currentStatusFilter = mode;
    btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterCountryRows();
}

function filterCountryRows() {
    const q = (document.getElementById('countrySearchInput').value || '').trim().toLowerCase();
    document.querySelectorAll('.country-row').forEach(row => {
        const matchText = !q || row.dataset.search.includes(q);
        const isAct = row.dataset.active === '1';
        const matchStatus = currentStatusFilter === 'all'
            || (currentStatusFilter === 'active' && isAct)
            || (currentStatusFilter === 'inactive' && !isAct);
        row.style.display = (matchText && matchStatus) ? '' : 'none';
    });
}

async function toggleCountry(id, el) {
    const desired = el.checked ? 1 : 0;
    try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        fd.append('is_active', desired);
        const res = await fetch(`/admin/countries/${id}/toggle`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Toggle failed');

        const badge = document.getElementById('badge-country-' + id);
        if (badge) {
            badge.className = 'badge rounded-pill ' + (data.is_active ? 'bg-success' : 'bg-secondary');
            badge.textContent = data.is_active ? 'Active' : 'Hidden';
        }
        const row = el.closest('tr');
        if (row) row.dataset.active = data.is_active ? '1' : '0';

        document.getElementById('cntActive').textContent = data.active_count;
        document.getElementById('cntInactive').textContent = data.inactive_count;
        showCountryToast('⚡ ' + data.message);
    } catch (err) {
        el.checked = !el.checked;
        showCountryToast(err.message || 'Error updating country', false);
    }
}

async function bulkToggleCountries(enable) {
    if (!confirm(enable ? 'Enable ALL countries in the app?' : 'Hide all other countries (keep Bangladesh active)?')) return;
    try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        fd.append('enable', enable ? 1 : 0);
        const res = await fetch('{{ route("admin.countries.bulk-toggle") }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Bulk update failed');
        showCountryToast('⚡ ' + data.message);
        setTimeout(() => window.location.reload(), 500);
    } catch (err) {
        showCountryToast(err.message || 'Error', false);
    }
}
</script>
@endpush
