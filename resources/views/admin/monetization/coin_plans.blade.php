@extends('layouts.admin')

@section('title', 'Coin Plans')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Coin Plan</h1>
            <p class="text-muted small mb-0">Manage in-app coin purchase plans &amp; Google Play / App Store SKUs shown to users</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openCreatePlanModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Coin Plan
        </button>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL COINS SOLD</div>
                <div class="fw-bolder fs-3">{{ number_format($totalCoinsSold) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">COINS SOLD TODAY</div>
                <div class="fw-bolder fs-3 text-warning">{{ number_format($coinsSoldToday) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL EARNED</div>
                <div class="fw-bolder fs-3 text-success">${{ number_format($totalEarned, 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfeff, #ffffff);">
                <div class="text-muted small fw-semibold">EARNED TODAY</div>
                <div class="fw-bolder fs-3 text-info">${{ number_format($earnedToday, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-end mb-3">
                <form action="{{ route('admin.coin-plans.index') }}" method="GET" class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search Coin Plan Name..." value="{{ $search }}">
                </form>
            </div>

            <div class="row g-3">
                @forelse($plans as $plan)
                    @php
                        $isFeat = (bool) ($plan->is_featured || $plan->is_popular);
                        $pEdit = [
                            'id' => $plan->id,
                            'name' => $plan->title,
                            'coins' => $plan->coins,
                            'price' => (float) $plan->price,
                            'store_product_key' => $plan->store_product_key ?? '',
                            'is_featured' => $isFeat,
                        ];
                    @endphp
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <div class="card rounded-4 h-100 text-center p-3 position-relative {{ $isFeat ? 'border-danger border-2' : 'border' }}">
                            <form action="{{ route('admin.coin-plans.featured', $plan->id) }}" method="POST" class="position-absolute top-0 end-0 m-2">
                                @csrf
                                <button type="submit" class="btn btn-link p-0 border-0" title="Toggle Featured">
                                    <i class="fa-{{ $isFeat ? 'solid' : 'regular' }} fa-star text-warning fs-5"></i>
                                </button>
                            </form>

                            <div class="my-3">
                                <i class="fa-solid fa-coins text-warning" style="font-size: 46px;"></i>
                            </div>
                            <h6 class="fw-bold mb-1">{{ $plan->title ?: 'Coin Pack' }}</h6>
                            <div class="text-muted small mb-1"><i class="fa-solid fa-coins text-warning me-1"></i>{{ number_format($plan->coins) }} coins</div>
                            <div class="fw-bolder fs-4 text-danger mb-2">${{ number_format($plan->price, 2) }}</div>
                            @if(!empty($plan->store_product_key))
                                <div class="badge bg-light text-muted border mb-2 text-truncate">{{ $plan->store_product_key }}</div>
                            @endif

                            <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                                <form action="{{ route('admin.coin-plans.toggle', $plan->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                        <span class="badge rounded-pill {{ $plan->is_active ? 'bg-danger' : 'bg-secondary' }}">{{ $plan->is_active ? 'Active' : 'Off' }}</span>
                                    </button>
                                </form>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditPlanModal(@json($pEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.coin-plans.destroy', $plan->id) }}" method="POST" onsubmit="return confirm('Delete coin plan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">No coin plans created yet.</div>
                @endforelse
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $plans->links() }}</div>
        </div>
    </div>
</div>

<!-- Create / Edit Coin Plan Modal -->
<div class="modal fade" id="coinPlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="coinPlanForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="cpMethod" value="POST">
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="cpModalTitle">Create Coin Plan</h5>
                        <small class="text-muted">Configure store coin packages, pricing, and in-app purchase SKU.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Plan Name *</label>
                        <input type="text" name="name" id="cpNameInput" class="form-control" placeholder="e.g. Starter Pack, Vault of Gold" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Coins Received *</label>
                            <input type="number" name="coins" id="cpCoinsInput" class="form-control" placeholder="1000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Price / Amount *</label>
                            <input type="number" step="0.01" name="price" id="cpPriceInput" class="form-control" placeholder="9.99" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Store Product Key (Google Play / App Store SKU)</label>
                        <input type="text" name="store_product_key" id="cpSkuInput" class="form-control" placeholder="e.g. com.chinchins.coins_1000">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="cpFeatInput" value="1">
                        <label class="form-check-label small fw-semibold" for="cpFeatInput">Featured / Popular Package</label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let cpModal = null;
function openCreatePlanModal() {
    const f = document.getElementById('coinPlanForm');
    f.action = "{{ route('admin.coin-plans.store') }}";
    document.getElementById('cpMethod').value = 'POST';
    document.getElementById('cpModalTitle').textContent = 'Create Coin Plan';
    f.reset();
    cpModal = cpModal || new bootstrap.Modal(document.getElementById('coinPlanModal'));
    cpModal.show();
}
function openEditPlanModal(p) {
    const f = document.getElementById('coinPlanForm');
    f.action = "{{ url('admin/coin-plans') }}/" + p.id;
    document.getElementById('cpMethod').value = 'PUT';
    document.getElementById('cpModalTitle').textContent = 'Edit Coin Plan';
    document.getElementById('cpNameInput').value = p.name || '';
    document.getElementById('cpCoinsInput').value = p.coins || 0;
    document.getElementById('cpPriceInput').value = p.price || 0;
    document.getElementById('cpSkuInput').value = p.store_product_key || '';
    document.getElementById('cpFeatInput').checked = !!p.is_featured;
    cpModal = cpModal || new bootstrap.Modal(document.getElementById('coinPlanModal'));
    cpModal.show();
}
</script>
@endpush
