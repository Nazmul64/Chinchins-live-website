@extends('layouts.admin')

@section('title', 'Currency Management')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Currency</h1>
            <p class="text-muted small mb-0">Manage currencies, symbols, and set active/default currencies for App Registration &amp; Wallet.</p>
        </div>
        <button type="button" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;" data-bs-toggle="modal" data-bs-target="#addCurrencyModal">
            <i class="fa-solid fa-plus me-1"></i> New Currency
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Top 3 Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#f5f3ff;color:#7c3aed;">
                        <i class="fa-solid fa-dollar-sign fs-5"></i>
                    </span>
                    <div>
                        <div class="fs-3 fw-bold">{{ $totalCount }}</div>
                        <div class="text-muted small">Total Currency</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#fffbeb;color:#f59e0b;">
                        <i class="fa-regular fa-star fs-5"></i>
                    </span>
                    <div>
                        <div class="fs-3 fw-bold">{{ $defaultCurrency ? $defaultCurrency->code : 'N/A' }}</div>
                        <div class="text-muted small">Default: {{ $defaultCurrency?->symbol ?? '৳' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#ecfdf5;color:#10b981;">
                        <i class="fa-solid fa-globe fs-5"></i>
                    </span>
                    <div>
                        <div class="fs-3 fw-bold">{{ $activeOthers }}</div>
                        <div class="text-muted small">Other Active Currencies</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Currencies Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form method="GET" class="d-flex justify-content-end mb-3 gap-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3" style="max-width:260px;" placeholder="Search currency name or code...">
                <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Search</button>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th>NO</th>
                            <th>NAME</th>
                            <th>SYMBOL</th>
                            <th>CODE</th>
                            <th>COUNTRY</th>
                            <th>DATE &amp; TIME</th>
                            <th>ACTIVE IN APP</th>
                            <th>DEFAULT</th>
                            <th class="text-end">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($currencies as $idx => $cur)
                        @php
                            $curData = [
                                'id' => $cur->id,
                                'name' => $cur->name,
                                'symbol' => $cur->symbol,
                                'code' => $cur->code,
                                'country_code' => $cur->country_code,
                                'exchange_rate' => (float) $cur->exchange_rate,
                                'sort_order' => (int) $cur->sort_order,
                            ];
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $cur->sort_order ?: ($idx + 1) }}</td>
                            <td class="fw-bold">{{ $cur->name }}</td>
                            <td>
                                <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;background:#f5f3ff;color:#7c3aed;">
                                    {{ $cur->symbol }}
                                </span>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $cur->code }}</span></td>
                            <td class="small">{{ $cur->country_code ?: '—' }}</td>
                            <td class="small text-muted">
                                <div>{{ $cur->created_at?->format('d M Y') }}</div>
                                <div>{{ $cur->created_at?->format('h:i A') }}</div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.currencies.toggle-active', $cur->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $cur->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                        {{ $cur->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.currencies.set-default', $cur->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $cur->is_default ? 'text-white' : 'btn-light border text-muted' }}" style="{{ $cur->is_default ? 'background:#7c3aed;' : '' }}">
                                        {{ $cur->is_default ? 'Default' : 'Set Default' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-currency='@json($curData)' onclick="openEditCurrency(this)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                @if(!$cur->is_default)
                                    <form method="POST" action="{{ route('admin.currencies.destroy', $cur->id) }}" class="d-inline" onsubmit="return confirm('Delete this currency?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center py-5 text-muted">No currencies added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Currency Modal -->
<div class="modal fade" id="addCurrencyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.currencies.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Add New Currency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Currency Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. US Dollar">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Symbol *</label>
                        <input type="text" name="symbol" class="form-control" required placeholder="e.g. $, ৳, ₹">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Code *</label>
                        <input type="text" name="code" class="form-control" required placeholder="USD">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Country Code</label>
                        <input type="text" name="country_code" class="form-control" placeholder="US, BD, IN">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Serial No</label>
                        <input type="number" name="sort_order" class="form-control" value="1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Exchange Rate (vs Base)</label>
                        <input type="number" step="0.0001" name="exchange_rate" class="form-control" value="1.0000">
                    </div>
                    <div class="col-md-6 d-flex align-items-end gap-3 pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addCurActive" checked>
                            <label class="form-check-label small" for="addCurActive">Active in App</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addCurDefault">
                            <label class="form-check-label small" for="addCurDefault">Default</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Save Currency</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Currency Modal -->
<div class="modal fade" id="editCurrencyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editCurrencyForm" method="POST" class="modal-content rounded-4 border-0">
            @csrf @method('PUT')
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Edit Currency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Currency Name *</label>
                        <input type="text" name="name" id="ecName" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Symbol *</label>
                        <input type="text" name="symbol" id="ecSymbol" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Code *</label>
                        <input type="text" name="code" id="ecCode" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Country Code</label>
                        <input type="text" name="country_code" id="ecCountry" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Serial No</label>
                        <input type="number" name="sort_order" id="ecSort" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Exchange Rate</label>
                        <input type="number" step="0.0001" name="exchange_rate" id="ecRate" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">Update Currency</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCurrency(btn) {
    const d = JSON.parse(btn.getAttribute('data-currency'));
    document.getElementById('ecName').value = d.name || '';
    document.getElementById('ecSymbol').value = d.symbol || '';
    document.getElementById('ecCode').value = d.code || '';
    document.getElementById('ecCountry').value = d.country_code || '';
    document.getElementById('ecSort').value = d.sort_order || 0;
    document.getElementById('ecRate').value = d.exchange_rate || 1;
    document.getElementById('editCurrencyForm').action = "{{ url('/admin/currencies') }}/" + d.id;
    new bootstrap.Modal(document.getElementById('editCurrencyModal')).show();
}
</script>
@endsection
