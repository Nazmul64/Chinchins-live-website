@extends('layouts.admin')

@section('title', $title)

@push('styles')
<style>
    .store-format-card {
        border: 2px solid #e2e8f0; border-radius: 14px; padding: 12px 8px;
        text-align: center; cursor: pointer; transition: all 0.2s; position: relative;
    }
    .store-format-card.active { border-color: #ec4899; background: rgba(236, 72, 153, 0.06); }
    .store-dropzone {
        border: 2px dashed #cbd5e1; border-radius: 14px; padding: 22px 14px;
        text-align: center; cursor: pointer; background: #f8fafc;
    }
    .store-dropzone:hover { border-color: #ec4899; background: #fdf2f8; }
</style>
@endpush

@section('content')
@php
    $singular = ucfirst($type);
    $plural = ucfirst($type) . 's';
    $isTheme = $type === 'theme';
    $isRide = $type === 'ride';
    $isFrame = $type === 'frame';
@endphp
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $title }}</h1>
            <p class="text-muted small mb-0">{{ $subtitle }}</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openCreateStoreModal()">
            <i class="fa-solid fa-plus me-1"></i> Create {{ $singular }}
        </button>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold text-uppercase">Total {{ $plural }}</div>
                <div class="fw-bolder fs-3">{{ $totalCount }}</div>
                <small class="text-muted">Image: {{ $imageCount }} | GIF: {{ $gifCount }} | SVGA: {{ $svgaCount }}</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold text-uppercase">Active {{ $plural }}</div>
                <div class="fw-bolder fs-3 text-success">{{ $activeCount }}</div>
                <small class="text-muted">Visible in App Store</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold text-uppercase">Inactive {{ $plural }}</div>
                <div class="fw-bolder fs-3 text-secondary">{{ $inactiveCount }}</div>
                <small class="text-muted">Hidden from store</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold text-uppercase">Recommended {{ $plural }}</div>
                <div class="fw-bolder fs-3 text-warning">{{ $recommendedCount }}</div>
                <small class="text-muted">Featured items</small>
            </div>
        </div>
    </div>

    <!-- Store Items Grid -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <h6 class="fw-bold mb-0">{{ $plural }}</h6>
                <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $items->total() }} items</span>
            </div>

            <div class="row g-3">
                @forelse($items as $item)
                    @php
                        $isSvga = $item->format === 'svga' || str_ends_with(strtolower((string) $item->asset_url), '.svga');
                        $isGif = $item->format === 'gif';
                        $editPayload = [
                            'id' => $item->id,
                            'name' => $item->name,
                            'coin_price' => $item->coin_price,
                            'validity_days' => $item->validity_days,
                            'format' => $item->format,
                            'is_active' => (bool) $item->is_active,
                            'is_recommended' => (bool) $item->is_recommended,
                        ];
                    @endphp
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <div class="card border rounded-4 h-100 overflow-hidden shadow-sm">
                            <div class="position-relative d-flex align-items-center justify-content-center" style="height: 170px; background: {{ $isTheme ? '#f1f5f9' : '#0f172a' }};">
                                @if($item->full_thumbnail_url)
                                    <img src="{{ $item->full_thumbnail_url }}" alt="{{ $item->name }}" style="width: 100%; height: 100%; object-fit: {{ $isTheme ? 'cover' : 'contain' }};">
                                @else
                                    <i class="fa-solid fa-wand-magic-sparkles fs-1 text-white opacity-50"></i>
                                @endif

                                <!-- Active Badge Top Right -->
                                <form action="{{ route('admin.store.items.toggle', $item->id) }}" method="POST" class="position-absolute top-0 end-0 m-2">
                                    @csrf
                                    <button type="submit" class="btn btn-sm rounded-pill px-2 py-1 fw-bold {{ $item->is_active ? 'btn-success' : 'btn-secondary' }}" style="font-size: 10px;">
                                        {{ $item->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                    </button>
                                </form>

                                @if($isSvga || $isGif)
                                    <button type="button" class="btn btn-danger rounded-circle position-absolute d-flex align-items-center justify-content-center shadow"
                                        style="width: 42px; height: 42px;"
                                        onclick="previewStoreAnimation(@json($item->name), @json(strtoupper($item->format)), @json($item->full_asset_url))">
                                        <i class="fa-solid fa-play ms-1"></i>
                                    </button>
                                @endif
                            </div>

                            <div class="card-body p-3 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-truncate">{{ $item->name }}</span>
                                    <span class="badge rounded-pill" style="background: #fdf2f8; color: #db2777; font-size: 10px;">{{ strtoupper($item->format ?: $type) }}</span>
                                </div>

                                <div class="row g-2 bg-light rounded-3 p-2 mb-3 small">
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size: 11px;">Price</div>
                                        <div class="fw-bold text-warning"><i class="fa-solid fa-coins me-1"></i>{{ number_format($item->coin_price) }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size: 11px;">Validity</div>
                                        <div class="fw-bold"><i class="fa-regular fa-calendar me-1"></i>{{ $item->validity_days }} Days</div>
                                    </div>
                                </div>

                                @if($isTheme)
                                    <form action="{{ route('admin.store.items.toggle-global-theme', $item->id) }}" method="POST" class="mb-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm w-100 rounded-pill fw-bold {{ $item->is_global_app_theme ? 'btn-primary' : 'btn-outline-primary' }}" style="font-size: 11px;">
                                            <i class="fa-solid fa-globe me-1"></i>
                                            {{ $item->is_global_app_theme ? 'Global App Theme: ACTIVE' : 'Activate as Global App Theme' }}
                                        </button>
                                    </form>
                                @endif

                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                                    <small class="text-muted">{{ $item->created_at?->format('d/m/Y') }}</small>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditStoreModal(@json($editPayload))'>
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('admin.store.items.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Delete {{ addslashes($item->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="fa-solid fa-store fs-1 mb-2 opacity-50"></i>
                        <p class="mb-0">No {{ strtolower($plural) }} added yet. Click "Create {{ $singular }}" to add one.</p>
                    </div>
                @endforelse
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $items->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Create / Edit Store Item Modal -->
<div class="modal fade" id="storeItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <form id="storeItemForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="storeFormMethod" value="POST">
                <input type="hidden" name="format" id="storeFormatInput" value="{{ $isRide ? 'svga' : 'image' }}">

                <div class="modal-header border-0 px-4 pt-4">
                    <div>
                        <h5 class="modal-title fw-bold" id="storeModalTitle">Create New {{ $singular }}</h5>
                        <small class="text-muted">Configure {{ strtolower($singular) }} name, coin price, validity days, and visual asset.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body px-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ $singular }} Name</label>
                        <input type="text" name="name" id="storeNameInput" class="form-control" placeholder="{{ $isRide ? 'e.g. Cyberpunk Jet, Royal Dragon' : ($isFrame ? 'e.g. VIP Golden Crown' : 'e.g. Neon Cyber, Dark Galaxy') }}" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Coin Price</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-coins text-warning"></i></span>
                                <input type="number" name="coin_price" id="storePriceInput" class="form-control" value="500" min="0" required>
                                <span class="input-group-text bg-white small fw-bold">COINS</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Validity (Days)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-regular fa-calendar text-muted"></i></span>
                                <input type="number" name="validity_days" id="storeDaysInput" class="form-control" value="30" min="1" required>
                                <span class="input-group-text bg-white small fw-bold">DAYS</span>
                            </div>
                        </div>
                    </div>

                    @if($isFrame || $isRide)
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Format Type</label>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="store-format-card {{ !$isRide ? 'active' : '' }}" id="sFmt-image" onclick="setStoreFormat('image')">
                                        <i class="fa-regular fa-image fs-5 text-info mb-1"></i>
                                        <div class="fw-bold small">Static Image</div>
                                        <small class="text-muted" style="font-size: 10px;">JPG, PNG, WEBP</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="store-format-card" id="sFmt-gif" onclick="setStoreFormat('gif')">
                                        <i class="fa-solid fa-film fs-5 text-secondary mb-1"></i>
                                        <div class="fw-bold small">Animated GIF</div>
                                        <small class="text-muted" style="font-size: 10px;">.GIF Animation</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="store-format-card {{ $isRide ? 'active' : '' }}" id="sFmt-svga" onclick="setStoreFormat('svga')">
                                        <i class="fa-solid fa-wand-magic-sparkles fs-5 text-danger mb-1"></i>
                                        <div class="fw-bold small">SVGA Vector</div>
                                        <small class="text-muted" style="font-size: 10px;">.SVGA Animation</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Upload Asset File</label>
                        <div class="store-dropzone" onclick="document.getElementById('storeAssetInput').click()">
                            <input type="file" name="asset_file" id="storeAssetInput" class="d-none" accept="{{ $isRide ? '.svga,.gif,.png,.jpg,.webp' : '.jpg,.jpeg,.png,.gif,.webp,.svga' }}" onchange="document.getElementById('storeFileName').textContent = this.files[0]?.name || ''">
                            <i class="fa-solid fa-cloud-arrow-up fs-3 text-danger mb-2"></i>
                            <div class="small fw-semibold">Click to browse or drag and drop file</div>
                            <small class="text-muted">Supported: JPG, PNG, WEBP, GIF, SVGA</small>
                            <div id="storeFileName" class="text-primary fw-bold small mt-1"></div>
                        </div>
                    </div>

                    @if($isFrame || $isRide)
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Store Thumbnail Image (Optional for SVGA)</label>
                            <input type="file" name="thumbnail_file" class="form-control form-control-sm" accept="image/*">
                        </div>
                    @endif

                    <div class="d-flex gap-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="storeActiveInput" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="storeActiveInput">Active</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_recommended" id="storeRecInput" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="storeRecInput">Recommended</label>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="storeSubmitBtn" class="btn text-white rounded-pill px-4 fw-bold" style="background: linear-gradient(135deg, #f43f5e, #ec4899);">Create {{ $singular }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Animation Preview Modal -->
<div class="modal fade" id="storeAnimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 bg-dark text-white">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold" id="storeAnimTitle">Preview</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div id="storeSvgaBox" class="mx-auto" style="width: 300px; height: 300px; display: none;"></div>
                <img id="storeGifImg" src="" alt="" style="max-width: 300px; max-height: 300px; display: none;" class="mx-auto rounded-3">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/svgaplayerweb@2.3.1/build/svga.min.js"></script>
<script>
let storeModal = null;
function setStoreFormat(fmt) {
    document.getElementById('storeFormatInput').value = fmt;
    ['image', 'gif', 'svga'].forEach(f => {
        const el = document.getElementById('sFmt-' + f);
        if (el) el.classList.toggle('active', f === fmt);
    });
}
function openCreateStoreModal() {
    const f = document.getElementById('storeItemForm');
    f.action = "{{ route('admin.store.items.store', $type) }}";
    document.getElementById('storeFormMethod').value = 'POST';
    document.getElementById('storeModalTitle').textContent = 'Create New {{ $singular }}';
    document.getElementById('storeSubmitBtn').textContent = '+ Create {{ $singular }}';
    document.getElementById('storeAssetInput').required = true;
    f.reset();
    document.getElementById('storeFileName').textContent = '';
    setStoreFormat("{{ $isRide ? 'svga' : 'image' }}");
    storeModal = storeModal || new bootstrap.Modal(document.getElementById('storeItemModal'));
    storeModal.show();
}
function openEditStoreModal(item) {
    const f = document.getElementById('storeItemForm');
    f.action = "{{ url('admin/store/items') }}/" + item.id;
    document.getElementById('storeFormMethod').value = 'PUT';
    document.getElementById('storeModalTitle').textContent = 'Edit {{ $singular }}';
    document.getElementById('storeSubmitBtn').textContent = 'Update {{ $singular }}';
    document.getElementById('storeAssetInput').required = false;
    document.getElementById('storeNameInput').value = item.name;
    document.getElementById('storePriceInput').value = item.coin_price;
    document.getElementById('storeDaysInput').value = item.validity_days;
    document.getElementById('storeActiveInput').checked = !!item.is_active;
    document.getElementById('storeRecInput').checked = !!item.is_recommended;
    setStoreFormat(item.format || 'image');
    storeModal = storeModal || new bootstrap.Modal(document.getElementById('storeItemModal'));
    storeModal.show();
}
function previewStoreAnimation(name, fmt, url) {
    document.getElementById('storeAnimTitle').textContent = name + ' (' + fmt + ')';
    const svgaBox = document.getElementById('storeSvgaBox');
    const gifImg = document.getElementById('storeGifImg');
    svgaBox.innerHTML = '';
    new bootstrap.Modal(document.getElementById('storeAnimModal')).show();
    if (fmt === 'SVGA' && typeof SVGA !== 'undefined') {
        gifImg.style.display = 'none';
        svgaBox.style.display = 'block';
        const player = new SVGA.Player('#storeSvgaBox');
        const parser = new SVGA.Parser('#storeSvgaBox');
        parser.load(url, v => { player.setVideoItem(v); player.startAnimation(); });
    } else {
        svgaBox.style.display = 'none';
        gifImg.src = url;
        gifImg.style.display = 'block';
    }
}
</script>
@endpush
