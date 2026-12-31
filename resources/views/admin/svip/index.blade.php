@extends('layouts.admin')

@section('title', 'SVIP Membership Management (SVIP0–SVIP8)')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">
                <i class="fa-solid fa-crown text-warning"></i>
                <span>SVIP Membership System (SVIP0 – SVIP8)</span>
            </h1>
            <p class="page-subtitle mb-0">
                Configure SVIP0–SVIP8 Levels, Category-wise Privileges Matrix, Diamond-to-Point Conversion, Active Members & History.
            </p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-warning text-dark px-3 py-2">{{ $levels->count() }} Levels</span>
            <span class="badge bg-primary px-3 py-2">{{ $members->where('current_status', 'active')->count() }} Active Members</span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <ul class="nav nav-pills mb-4 gap-2">
        <li class="nav-item"><a class="nav-link {{ $tab === 'levels' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'levels']) }}"><i class="fa-solid fa-layer-group me-1"></i> Levels ({{ $levels->count() }})</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'banners' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'banners']) }}"><i class="fa-solid fa-panorama me-1"></i> Slider Banners ({{ $banners->count() }})</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'shop' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'shop']) }}"><i class="fa-solid fa-store me-1"></i> Points Shop ({{ $shopItems->count() }})</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'privileges' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'privileges']) }}"><i class="fa-solid fa-key me-1"></i> Privileges Matrix</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'assets' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'assets']) }}"><i class="fa-solid fa-images me-1"></i> Badges, Frames & Effects ({{ $assets->count() }})</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'preview' ? 'active bg-warning text-dark fw-bold' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'preview']) }}"><i class="fa-solid fa-mobile-screen-button me-1"></i> Live Customer Preview</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'settings' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'settings']) }}"><i class="fa-solid fa-sliders me-1"></i> Points & Settings</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'members' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'members']) }}"><i class="fa-solid fa-users me-1"></i> Members & Grant</a></li>
        <li class="nav-item"><a class="nav-link {{ $tab === 'history' ? 'active' : '' }}" href="{{ route('admin.svip.index', ['tab' => 'history']) }}"><i class="fa-solid fa-clock-rotate-left me-1"></i> History</a></li>
    </ul>

    @if($tab === 'levels')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-plus-circle text-success me-1"></i> Create New SVIP Level (with Custom Badge Image)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.levels.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-1"><label class="form-label small">Lv #</label><input type="number" name="level_number" value="{{ ($levels->max('level_number') ?? 8) + 1 }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Name</label><input type="text" name="name" placeholder="SVIP9" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Tier Label</label><input type="text" name="tier_label" placeholder="Mythic Member" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Req Pts</label><input type="number" name="required_points" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Monthly</label><input type="number" name="monthly_target" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">💎 Price</label><input type="number" name="price_diamonds" value="150000" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Days</label><input type="number" name="duration_days" value="30" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Badge Image / Video</label><input type="file" name="badge_file" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov"></div>
                    <div class="col-md-1"><button class="btn btn-success btn-sm w-100 fw-bold">Add</button></div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Badge</th><th>Name & Tier</th><th>Color</th><th>Required Pts</th><th>Monthly Target</th><th>Price (💎)</th><th>Days</th><th>Upload Video/Img</th><th>Active</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach($levels as $lvl)
                            <tr>
                                <form id="updateLevelForm{{ $lvl->id }}" method="POST" action="{{ route('admin.svip.levels.update', $lvl->id) }}" enctype="multipart/form-data">@csrf</form>
                                <td>
                                    @if($lvl->badge_icon)
                                        @php $bUrl = request()->getSchemeAndHttpHost() . '/' . ltrim($lvl->badge_icon, '/'); @endphp
                                        @if(preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $bUrl))
                                            <video src="{{ $bUrl }}" autoplay loop muted playsinline style="width: 48px; height: 48px; object-fit: contain; background: #140836; border-radius: 10px; padding: 3px;"></video>
                                        @else
                                            <img src="{{ $bUrl }}" alt="{{ $lvl->name }}" style="width: 48px; height: 48px; object-fit: contain; background: #140836; border-radius: 10px; padding: 3px;">
                                        @endif
                                    @else
                                        <span class="badge" style="background: {{ $lvl->color_hex }};">Lv {{ $lvl->level_number }}</span>
                                    @endif
                                </td>
                                <td>
                                    <input form="updateLevelForm{{ $lvl->id }}" type="text" name="name" value="{{ $lvl->name }}" class="form-control form-control-sm mb-1" style="width:90px;">
                                    <input form="updateLevelForm{{ $lvl->id }}" type="text" name="tier_label" value="{{ $lvl->tier_label }}" class="form-control form-control-sm" style="width:125px;">
                                </td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="color" name="color_hex" value="{{ $lvl->color_hex }}" class="form-control form-control-color form-control-sm"></td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="number" name="required_points" value="{{ $lvl->required_points }}" class="form-control form-control-sm" style="width:88px;"></td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="number" name="monthly_target" value="{{ $lvl->monthly_target }}" class="form-control form-control-sm" style="width:88px;"></td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="number" name="price_diamonds" value="{{ $lvl->price_diamonds }}" class="form-control form-control-sm" style="width:92px;"></td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="number" name="duration_days" value="{{ $lvl->duration_days }}" class="form-control form-control-sm" style="width:65px;"></td>
                                <td><input form="updateLevelForm{{ $lvl->id }}" type="file" name="badge_file" class="form-control form-control-sm" style="width:140px;" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov"></td>
                                <td>
                                    <input form="updateLevelForm{{ $lvl->id }}" type="hidden" name="upgrade_enabled" value="{{ $lvl->level_number > 0 ? 1 : 0 }}">
                                    <input form="updateLevelForm{{ $lvl->id }}" class="form-check-input" type="checkbox" name="status" value="1" {{ $lvl->status ? 'checked' : '' }}>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button form="updateLevelForm{{ $lvl->id }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-pen-to-square"></i> Save</button>
                                        @if($lvl->level_number > 0)
                                            <form method="POST" action="{{ route('admin.svip.levels.destroy', $lvl->id) }}" onsubmit="return confirm('Delete {{ $lvl->name }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'banners')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-panorama text-warning me-1"></i> Upload SVIP Slider Banner (Pure Image / Video Only — Clicking opens Redeem Page)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.banners.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Banner Image or Video (PNG / JPG / WEBP / SVG / GIF / MP4 / WEBM)</label>
                        <input type="file" name="media_file" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov,.m4v" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Slide Order</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $banners->count() + 1 }}" min="0">
                    </div>
                    <div class="col-md-1">
                        <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="status" value="1" checked><label class="form-check-label small">Active</label></div>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark"><i class="fa-solid fa-upload me-1"></i> Upload Banner</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3">
            @forelse($banners as $b)
                @php $bUrl = $b->media_url ? request()->getSchemeAndHttpHost() . '/' . ltrim($b->media_url, '/') : null; @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-dark">Slide #{{ $b->sort_order }}</span>
                            <span class="badge {{ $b->status ? 'bg-success' : 'bg-secondary' }}">{{ $b->status ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <div class="rounded overflow-hidden mb-3 d-flex align-items-center justify-content-center" style="height: 140px; background: #140836;">
                            @if($bUrl && ($b->media_type === 'video' || preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $bUrl)))
                                <video src="{{ $bUrl }}" autoplay loop muted playsinline style="width: 100%; height: 100%; object-fit: cover;"></video>
                            @elseif($bUrl)
                                <img src="{{ $bUrl }}" alt="Banner" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span class="text-white-50 small"><i class="fa-solid fa-image me-1"></i> No image uploaded yet — click Edit to upload</span>
                            @endif
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-primary btn-sm flex-fill fw-bold" data-bs-toggle="modal" data-bs-target="#editBannerModal{{ $b->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('admin.svip.banners.destroy', $b->id) }}" class="flex-fill" onsubmit="return confirm('Delete this banner?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm w-100 fw-bold"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Edit Banner Modal --}}
                <div class="modal fade" id="editBannerModal{{ $b->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.svip.banners.update', $b->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Slider Banner #{{ $b->id }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-bold">Replace Banner Image / Video (PNG, JPG, WEBP, SVG, GIF, MP4, WEBM)</label>
                                        <input type="file" name="media_file" class="form-control" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov,.m4v">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold">Slide Order</label>
                                        <input type="number" name="sort_order" value="{{ $b->sort_order }}" class="form-control" min="0">
                                    </div>
                                    <div class="col-6 d-flex align-items-end">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="status" value="1" {{ $b->status ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold">Active in Slider</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn btn-primary btn-sm fw-bold">Update Banner</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">No slider banners added yet. Upload your first banner image or video above!</div>
            @endforelse
        </div>
    @elseif($tab === 'shop')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-store text-warning me-1"></i> Add SVIP Points Shop Redeemable Item (Image or Video)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.shop.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3"><label class="form-label small">Item Title</label><input type="text" name="title" class="form-control form-control-sm" placeholder="Custom Named Gift" required></div>
                    <div class="col-md-2"><label class="form-label small">Subtitle</label><input type="text" name="subtitle" class="form-control form-control-sm" value="Manual service"></div>
                    <div class="col-md-2">
                        <label class="form-label small">Category</label>
                        <select name="category" class="form-select form-select-sm" required>
                            <option value="props">Props</option>
                            <option value="gifts">Gifts</option>
                            <option value="privileges">Privileges</option>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label small">Points Cost</label><input type="number" name="points_cost" class="form-control form-control-sm" value="10000" min="1" required></div>
                    <div class="col-md-1"><label class="form-label small">Min SVIP</label><input type="number" name="min_svip_level" class="form-control form-control-sm" value="1" min="0" max="50"></div>
                    <div class="col-md-2">
                        <label class="form-label small">Delivery</label>
                        <select name="delivery_type" class="form-select form-select-sm" required>
                            <option value="manual_service">Manual service</option>
                            <option value="instant_unlock">Instant unlock</option>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label small">Stock (blank=∞)</label><input type="number" name="stock" class="form-control form-control-sm" min="0" placeholder="Unlimited"></div>
                    <div class="col-md-1"><label class="form-label small">Order</label><input type="number" name="sort_order" class="form-control form-control-sm" value="1" min="0"></div>
                    <div class="col-md-6"><label class="form-label small">Image or Video (PNG/WEBP/GIF/MP4/WEBM)</label><input type="file" name="media_file" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov"></div>
                    <div class="col-md-1"><div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="status" value="1" checked><label class="form-check-label small">On</label></div></div>
                    <div class="col-md-2"><button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Add Item</button></div>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-4">
            @forelse($shopItems as $item)
                @php $sUrl = $item->media_url ? request()->getSchemeAndHttpHost() . '/' . ltrim($item->media_url, '/') : null; @endphp
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 p-3 text-center">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-dark text-uppercase">{{ $item->category }}</span>
                            <span class="badge bg-warning text-dark fw-bold">{{ number_format($item->points_cost) }} Pts</span>
                        </div>
                        <div class="rounded mb-2 d-flex align-items-center justify-content-center" style="height: 115px; background: #140836;">
                            @if($sUrl && ($item->media_type === 'video' || preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $sUrl)))
                                <video src="{{ $sUrl }}" autoplay loop muted playsinline style="width: 100px; height: 100px; object-fit: contain;"></video>
                            @elseif($sUrl)
                                <img src="{{ $sUrl }}" alt="{{ $item->title }}" style="width: 100px; height: 100px; object-fit: contain;">
                            @else
                                <i class="fa-solid fa-gift fa-2x text-warning"></i>
                            @endif
                        </div>
                        <div class="fw-bold">{{ $item->title }}</div>
                        <div class="small text-muted mb-1">{{ $item->subtitle }} · Min SVIP{{ $item->min_svip_level }}</div>
                        <div class="mb-2">
                            <span class="badge {{ $item->status ? 'bg-success' : 'bg-secondary' }}">{{ $item->status ? 'Active' : 'Inactive' }}</span>
                            <span class="badge bg-info text-dark">{{ $item->stock === null ? '∞ Stock' : $item->stock . ' left' }}</span>
                        </div>
                        <div class="d-flex gap-2 mt-auto">
                            <button type="button" class="btn btn-primary btn-sm flex-fill fw-bold" data-bs-toggle="modal" data-bs-target="#editShopModal{{ $item->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('admin.svip.shop.destroy', $item->id) }}" class="flex-fill" onsubmit="return confirm('Delete {{ $item->title }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm w-100 fw-bold"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Edit Points Shop Item Modal --}}
                <div class="modal fade" id="editShopModal{{ $item->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.svip.shop.update', $item->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Shop Item: {{ $item->title }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-2">
                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-primary"><i class="fa-solid fa-film me-1"></i> Upload Video / SVG / Image (MP4, WEBM, SVG, PNG, GIF)</label>
                                        <input type="file" name="media_file" class="form-control form-control-sm" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.mp4,.webm,.mov,.m4v">
                                    </div>
                                    <div class="col-6"><label class="form-label small">Title</label><input type="text" name="title" value="{{ $item->title }}" class="form-control form-control-sm" required></div>
                                    <div class="col-6"><label class="form-label small">Subtitle</label><input type="text" name="subtitle" value="{{ $item->subtitle }}" class="form-control form-control-sm"></div>
                                    <div class="col-4">
                                        <label class="form-label small">Category</label>
                                        <select name="category" class="form-select form-select-sm">
                                            @foreach(['props' => 'Props', 'gifts' => 'Gifts', 'privileges' => 'Privileges'] as $ck => $cl)
                                                <option value="{{ $ck }}" {{ $item->category === $ck ? 'selected' : '' }}>{{ $cl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-4"><label class="form-label small">Points Cost</label><input type="number" name="points_cost" value="{{ $item->points_cost }}" class="form-control form-control-sm" min="1" required></div>
                                    <div class="col-4"><label class="form-label small">Min SVIP</label><input type="number" name="min_svip_level" value="{{ $item->min_svip_level }}" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-4">
                                        <label class="form-label small">Delivery</label>
                                        <select name="delivery_type" class="form-select form-select-sm">
                                            <option value="manual_service" {{ $item->delivery_type === 'manual_service' ? 'selected' : '' }}>Manual service</option>
                                            <option value="instant_unlock" {{ $item->delivery_type === 'instant_unlock' ? 'selected' : '' }}>Instant unlock</option>
                                        </select>
                                    </div>
                                    <div class="col-4"><label class="form-label small">Stock (blank=∞)</label><input type="number" name="stock" value="{{ $item->stock }}" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-4"><label class="form-label small">Order</label><input type="number" name="sort_order" value="{{ $item->sort_order }}" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="status" value="1" {{ $item->status ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-bold">Active in Points Shop</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn btn-primary btn-sm fw-bold">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">No Points Shop items yet.</div>
            @endforelse
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-receipt text-info me-1"></i> SVIP Points Shop Redemption Orders
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Time</th><th>User</th><th>Item</th><th>Points</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($redemptions as $r)
                            <tr>
                                <td class="small">{{ $r->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="fw-bold">{{ $r->user?->display_name ?? $r->user?->name ?? 'User #' . $r->user_id }}</td>
                                <td>{{ $r->item_title }} <span class="badge bg-secondary">{{ $r->category }}</span></td>
                                <td class="fw-bold text-warning">{{ number_format($r->points_spent) }} Pts</td>
                                <td>
                                    <span class="badge {{ $r->status === 'fulfilled' ? 'bg-success' : ($r->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if($r->status === 'pending')
                                        <div class="d-flex gap-1">
                                            <form method="POST" action="{{ route('admin.svip.redemptions.status', $r->id) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="fulfilled">
                                                <button class="btn btn-success btn-sm">Fulfill</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.svip.redemptions.status', $r->id) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="rejected">
                                                <button class="btn btn-outline-danger btn-sm">Reject & Refund</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="small text-muted">{{ $r->fulfilled_at?->format('Y-m-d H:i') ?? $r->admin_note ?? 'Done' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No redemption orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'assets')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-upload text-warning me-1"></i> Upload SVIP Frames, Profile Cards, Entry Effects & Banners (PNG / SVG / WEBP / GIF / SVGA / MP4)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.assets.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small">SVIP Level</label>
                        <select name="svip_level_id" class="form-select form-select-sm" required>
                            <option value="all">All SVIP Levels (1–8)</option>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Asset Type</label>
                        <select name="asset_type" class="form-select form-select-sm" required>
                            <option value="frame">Avatar Frame</option>
                            <option value="profile_card">Profile Card</option>
                            <option value="entry_effect">Entry Effect</option>
                            <option value="entry_banner">Entry Banner</option>
                            <option value="nameplate">VIP Nameplate</option>
                            <option value="chat_bubble">Chat Bubble</option>
                            <option value="badge">Badge</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Title</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Royal Crown Frame" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">File (PNG/SVG/GIF/SVGA/MP4)</label>
                        <input type="file" name="asset_file" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Upload Asset</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="row g-3">
            @php $levelMap = $levels->keyBy('id'); @endphp
            @forelse($assets as $a)
                @php $lvlObj = $levelMap->get($a->svip_level_id); @endphp
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 text-center p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-dark">{{ strtoupper($a->asset_type) }}</span>
                            <span class="badge" style="background: {{ $lvlObj?->color_hex ?? '#6366f1' }};">{{ $lvlObj?->name ?? 'Lv #' . $a->svip_level_id }}</span>
                        </div>
                        <div class="p-2 rounded mb-2" style="background: #140836;">
                            @php $aUrl = request()->getSchemeAndHttpHost() . '/' . ltrim($a->asset_url, '/'); @endphp
                            @if(preg_match('/\.webm(\?|$)/i', $aUrl))
                                <video src="{{ $aUrl }}" autoplay loop muted playsinline style="width: 76px; height: 76px; object-fit: contain;"></video>
                            @elseif(preg_match('/\.(mp4|mov|m4v)(\?|$)/i', $aUrl))
                                <video src="{{ $aUrl }}" autoplay loop muted playsinline style="width: 76px; height: 76px; object-fit: contain; mix-blend-mode: screen;"></video>
                            @else
                                <img src="{{ $aUrl }}" alt="{{ $a->title }}" style="width: 72px; height: 72px; object-fit: contain;">
                            @endif
                        </div>
                        <div class="fw-bold small mb-2">{{ $a->title }}</div>
                        <div class="d-flex gap-2 mt-auto">
                            <button type="button" class="btn btn-primary btn-sm flex-fill fw-bold" data-bs-toggle="modal" data-bs-target="#editAssetModal{{ $a->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('admin.svip.assets.destroy', $a->id) }}" class="flex-fill" onsubmit="return confirm('Delete {{ $a->title }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm w-100 fw-bold"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Edit SVIP Asset Modal --}}
                <div class="modal fade" id="editAssetModal{{ $a->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.svip.assets.update', $a->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit SVIP Asset: {{ $a->title }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-bold">SVIP Level</label>
                                        <select name="svip_level_id" class="form-select form-select-sm" required>
                                            @foreach($levels as $lvl)
                                                <option value="{{ $lvl->id }}" {{ $a->svip_level_id === $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold">Asset Type</label>
                                        <select name="asset_type" class="form-select form-select-sm" required>
                                            @foreach(['frame' => 'Avatar Frame', 'profile_card' => 'Profile Card', 'entry_effect' => 'Entry Effect', 'entry_banner' => 'Entry Banner', 'nameplate' => 'VIP Nameplate', 'chat_bubble' => 'Chat Bubble', 'badge' => 'Badge'] as $ak => $al)
                                                <option value="{{ $ak }}" {{ $a->asset_type === $ak ? 'selected' : '' }}>{{ $al }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold">Title</label>
                                        <input type="text" name="title" value="{{ $a->title }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-primary"><i class="fa-solid fa-film me-1"></i> Replace File (MP4 / WEBM / SVG / PNG / GIF / SVGA)</label>
                                        <input type="file" name="asset_file" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="status" value="1" {{ $a->status ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-bold">Active</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn btn-primary btn-sm fw-bold">Update Asset</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">No extra SVIP frames or effects uploaded yet. Use the form above to upload any PNG/SVG/GIF/SVGA pack!</div>
            @endforelse
        </div>
    @elseif($tab === 'privileges')
        <div class="row g-3">
            @foreach($levels->where('level_number', '>', 0) as $lvl)
                @php $map = $lvl->levelPrivileges->keyBy('privilege_id'); @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><span class="badge me-2" style="background: {{ $lvl->color_hex }};">{{ $lvl->name }}</span> {{ $lvl->tier_label }}</span>
                            <span class="small text-muted">{{ $lvl->levelPrivileges->where('is_enabled', true)->count() }} / {{ $privileges->count() }} enabled</span>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.svip.privileges.update') }}">
                                @csrf
                                <input type="hidden" name="svip_level_id" value="{{ $lvl->id }}">
                                <div class="row g-2">
                                    @foreach($privileges as $p)
                                        @php $lp = $map->get($p->id); @endphp
                                        <div class="col-6">
                                            <div class="p-2 border rounded d-flex flex-column gap-1">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="enabled_privileges[]" value="{{ $p->id }}" {{ ($lp && $lp->is_enabled) ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-bold">{{ $p->name }}</label>
                                                </div>
                                                <input type="text" name="privilege_values[{{ $p->id }}]" value="{{ $lp?->privilege_value }}" class="form-control form-control-sm" placeholder="Value (e.g. 60 min)">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button class="btn btn-sm btn-primary mt-3 w-100">Save {{ $lvl->name }} Privileges</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif($tab === 'preview')
        @php
            $host = request()->getSchemeAndHttpHost();
            $pAssets = $previewLevel ? $previewLevel->assets->where('status', true)->keyBy('asset_type') : collect();
            $pFrame = $pAssets->get('frame')?->asset_url ?: $assets->firstWhere('asset_type', 'frame')?->asset_url;
            $pNameplate = $pAssets->get('nameplate')?->asset_url;
            $pProfileCard = $pAssets->get('profile_card')?->asset_url;
            $pEntryBanner = $pAssets->get('entry_banner')?->asset_url;
            $pEntryEffect = $pAssets->get('entry_effect')?->asset_url;
            $pChatBubble = $pAssets->get('chat_bubble')?->asset_url;
            $pBadge = $previewLevel?->badge_icon;
            $activeBanners = $banners->where('status', true)->values();
            $activeShop = $shopItems->where('status', true)->values();
            $codeToAsset = [
                'avatar_frame' => $pFrame,
                'vip_nameplate' => $pNameplate,
                'profile_card' => $pProfileCard,
                'entry_banner' => $pEntryBanner,
                'entry_effect' => $pEntryEffect,
                'vip_chat_identity' => $pChatBubble,
            ];
            $isVid = fn($u) => $u && preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $u);
        @endphp

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="fw-bold mb-1"><i class="fa-solid fa-mobile-screen-button text-warning me-1"></i> Live Customer App, Profile & Points Shop Preview</h5>
                    <p class="small text-muted mb-0">Select any SVIP level below to preview exactly how customers see the Slider, Video Badges, Profile Frame, Live Room Entry & Points Shop.</p>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach($levels as $lvl)
                        <a href="{{ route('admin.svip.index', ['tab' => 'preview', 'preview_level' => $lvl->level_number]) }}"
                           class="btn btn-sm {{ ($previewLevel && $previewLevel->id === $lvl->id) ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">
                            {{ $lvl->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="row g-4">
            {{-- 1. Mobile SVIP Membership Screen Preview --}}
            <div class="col-lg-4">
                <div class="p-3 rounded-4 shadow-lg text-white h-100" style="background: radial-gradient(circle at top, #3b1578, #140836 55%, #070316); border: 2px solid rgba(255,202,40,0.45);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-warning text-dark fw-bold">1. App SVIP Screen</span>
                        <span class="fw-bold small text-warning">{{ $previewLevel?->name ?? 'SVIP' }}</span>
                    </div>

                    {{-- Pure Image/Video Top Slider --}}
                    @if($activeBanners->count() > 0)
                        <div id="svipPreviewSlider" class="carousel slide mb-3 rounded-3 overflow-hidden" data-bs-ride="carousel" style="height: 98px; border: 1px solid rgba(255,202,40,0.5);">
                            <div class="carousel-inner h-100">
                                @foreach($activeBanners as $bi => $ban)
                                    @php $banUrl = $ban->media_url ? $host . '/' . ltrim($ban->media_url, '/') : null; @endphp
                                    <div class="carousel-item h-100 {{ $bi === 0 ? 'active' : '' }}">
                                        @if($banUrl && $isVid($banUrl))
                                            <video src="{{ $banUrl }}" autoplay loop muted playsinline style="width:100%;height:100%;object-fit:cover;"></video>
                                        @elseif($banUrl)
                                            <img src="{{ $banUrl }}" alt="{{ $ban->title }}" style="width:100%;height:100%;object-fit:cover;">
                                        @else
                                            <div class="h-100 d-flex flex-column justify-content-center px-3" style="background: linear-gradient(135deg, #3e1c00, #28104b);">
                                                <div class="fw-bold text-warning small">{{ $ban->title }}</div>
                                                <div style="font-size: 11px; opacity: 0.8;">{{ $ban->subtitle }}</div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Hero Card with Video/Image Badge + Frame --}}
                    @php
                        $pHeroBg = !empty($settings['hero_card_bg']) ? $host . '/' . ltrim($settings['hero_card_bg'], '/') : null;
                        $pShopBg = !empty($settings['points_shop_card_bg']) ? $host . '/' . ltrim($settings['points_shop_card_bg'], '/') : null;
                    @endphp
                    <div class="p-3 rounded-4 mb-3 d-flex align-items-center gap-3" style="background: {{ $pHeroBg ? "linear-gradient(rgba(10,4,28,0.45), rgba(10,4,28,0.55)), url('{$pHeroBg}') center/cover no-repeat" : 'linear-gradient(135deg, #4c1d95, #1e0b4b, #451a03)' }}; border: 1px solid rgba(255,213,79,0.7);">
                        <div class="position-relative d-flex align-items-center justify-content-center flex-shrink-0" style="width: 74px; height: 74px;">
                            @if($pBadge)
                                @php $pbUrl = $host . '/' . ltrim($pBadge, '/'); @endphp
                                @if($isVid($pbUrl))
                                    <video src="{{ $pbUrl }}" autoplay loop muted playsinline style="width: 56px; height: 56px; object-fit: contain; border-radius: 50%;"></video>
                                @else
                                    <img src="{{ $pbUrl }}" style="width: 56px; height: 56px; object-fit: contain;">
                                @endif
                            @else
                                <span class="badge bg-warning text-dark">{{ $previewLevel?->name }}</span>
                            @endif
                            @if($pFrame)
                                @php $pfUrl = $host . '/' . ltrim($pFrame, '/'); @endphp
                                @if($isVid($pfUrl))
                                    <video src="{{ $pfUrl }}" autoplay loop muted playsinline class="position-absolute top-0 start-0" style="width: 74px; height: 74px; object-fit: contain; pointer-events: none; {{ str_ends_with(strtolower($pfUrl), '.webm') ? '' : 'mix-blend-mode: screen;' }}"></video>
                                @else
                                    <img src="{{ $pfUrl }}" class="position-absolute top-0 start-0" style="width: 74px; height: 74px; object-fit: contain; pointer-events: none;">
                                @endif
                            @endif
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-warning fs-5">{{ $previewLevel?->name }} 👑</div>
                            <div class="badge bg-primary mb-1" style="font-size: 10px;">{{ strtoupper($previewLevel?->tier_label ?? 'MEMBER') }}</div>
                            <div style="font-size: 11px; color: #ddd;">Price: 💎 {{ number_format($previewLevel?->price_diamonds ?? 0) }} · {{ $previewLevel?->duration_days ?? 30 }}d</div>
                        </div>
                    </div>

                    {{-- SVIP Points Shop Banner --}}
                    <div class="p-2 px-3 rounded-3 mb-3 d-flex align-items-center justify-content-between" style="background: {{ $pShopBg ? "linear-gradient(rgba(10,4,28,0.45), rgba(10,4,28,0.55)), url('{$pShopBg}') center/cover no-repeat" : 'rgba(255,255,255,0.06)' }}; border: 1px solid rgba(255,202,40,0.4);">
                        <div>
                            <div class="fw-bold small">SVIP Points Shop</div>
                            <div style="font-size: 10px; opacity: 0.7;">Redeem rare outfits & privileges</div>
                        </div>
                        <span class="badge rounded-pill bg-warning text-dark px-3 py-2 fw-bold">Redeem</span>
                    </div>

                    {{-- All Levels Strip --}}
                    <div class="d-flex gap-2 overflow-auto pb-2 mb-3">
                        @foreach($levels->where('level_number', '>', 0) as $lv)
                            @php $lvUrl = $lv->badge_icon ? $host . '/' . ltrim($lv->badge_icon, '/') : null; @endphp
                            <div class="text-center p-1 rounded-3 flex-shrink-0" style="width: 58px; background: {{ $previewLevel && $previewLevel->id === $lv->id ? '#311466' : '#170b38' }}; border: 1px solid {{ $previewLevel && $previewLevel->id === $lv->id ? '#ffd54f' : 'rgba(255,255,255,0.12)' }};">
                                @if($lvUrl && $isVid($lvUrl))
                                    <video src="{{ $lvUrl }}" autoplay loop muted playsinline style="width: 34px; height: 34px; object-fit: contain;"></video>
                                @elseif($lvUrl)
                                    <img src="{{ $lvUrl }}" style="width: 34px; height: 34px; object-fit: contain;">
                                @else
                                    <span class="small">👑</span>
                                @endif
                                <div style="font-size: 9px;" class="fw-bold text-warning mt-1">{{ $lv->name }}</div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Privileges Grid --}}
                    <div class="small fw-bold text-warning mb-2">👑 {{ $previewLevel?->name }} Privileges</div>
                    <div class="row g-2">
                        @foreach(($previewLevel?->levelPrivileges ?? collect())->take(8) as $lp)
                            @if($lp->privilege)
                                @php
                                    $pmRaw = $codeToAsset[$lp->privilege->code] ?? $lp->privilege->icon_url;
                                    $pmUrl = $pmRaw ? $host . '/' . ltrim($pmRaw, '/') : null;
                                @endphp
                                <div class="col-6">
                                    <div class="p-2 rounded-3 d-flex align-items-center gap-2" style="background: {{ $lp->is_enabled ? '#211048' : '#140a2c' }}; border: 1px solid {{ $lp->is_enabled ? 'rgba(124,58,237,0.6)' : 'rgba(255,255,255,0.08)' }};">
                                        @if($pmUrl && $isVid($pmUrl))
                                            <video src="{{ $pmUrl }}" autoplay loop muted playsinline style="width: 30px; height: 30px; object-fit: contain;"></video>
                                        @elseif($pmUrl)
                                            <img src="{{ $pmUrl }}" style="width: 30px; height: 30px; object-fit: contain;">
                                        @else
                                            <i class="fa-solid fa-crown text-warning"></i>
                                        @endif
                                        <div class="overflow-hidden">
                                            <div class="text-truncate fw-bold" style="font-size: 10.5px;">{{ $lp->privilege->name }}</div>
                                            <span class="badge {{ $lp->is_enabled ? 'bg-success' : 'bg-secondary' }}" style="font-size: 8px;">{{ $lp->is_enabled ? '✓ UNLOCKED' : '🔒 LOCKED' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 2. Customer Profile & Live Room Buyer Experience Preview --}}
            <div class="col-lg-4">
                <div class="p-3 rounded-4 shadow-lg text-white h-100" style="background: linear-gradient(180deg, #1b0d3a, #0c061d); border: 2px solid rgba(168,85,247,0.45);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-info text-dark fw-bold">2. Customer Profile & Live Room</span>
                        <span class="small text-white-50">After Buying {{ $previewLevel?->name }}</span>
                    </div>

                    {{-- Customer Profile Card Preview --}}
                    <div class="p-3 rounded-4 mb-3 position-relative overflow-hidden" style="background: linear-gradient(135deg, #2e1065, #1e1b4b); border: 1px solid rgba(255,202,40,0.5);">
                        @if($pProfileCard)
                            @php $pcUrl = $host . '/' . ltrim($pProfileCard, '/'); @endphp
                            @if($isVid($pcUrl))
                                <video src="{{ $pcUrl }}" autoplay loop muted playsinline class="position-absolute top-0 start-0 w-100 h-100" style="object-fit:cover; opacity:0.35;"></video>
                            @else
                                <img src="{{ $pcUrl }}" class="position-absolute top-0 start-0 w-100 h-100" style="object-fit:cover; opacity:0.35;">
                            @endif
                        @endif
                        <div class="position-relative d-flex align-items-center gap-3">
                            <div class="position-relative d-flex align-items-center justify-content-center" style="width: 78px; height: 78px;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 54px; height: 54px; background: #6d28d9; border: 2px solid #ffd54f;">U</div>
                                @if($pFrame)
                                    @php $pfUrl = $host . '/' . ltrim($pFrame, '/'); @endphp
                                    @if($isVid($pfUrl))
                                        <video src="{{ $pfUrl }}" autoplay loop muted playsinline class="position-absolute top-0 start-0" style="width: 78px; height: 78px; object-fit: contain; {{ str_ends_with(strtolower($pfUrl), '.webm') ? '' : 'mix-blend-mode: screen;' }}"></video>
                                    @else
                                        <img src="{{ $pfUrl }}" class="position-absolute top-0 start-0" style="width: 78px; height: 78px; object-fit: contain;">
                                    @endif
                                @endif
                            </div>
                            <div>
                                <div class="fw-bold fs-6">VIP Customer Name</div>
                                <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                    <span class="badge bg-warning text-dark fw-bold">👑 {{ $previewLevel?->name }}</span>
                                    @if($pNameplate)
                                        @php $npUrl = $host . '/' . ltrim($pNameplate, '/'); @endphp
                                        @if($isVid($npUrl))
                                            <video src="{{ $npUrl }}" autoplay loop muted playsinline style="height: 22px; object-fit: contain;"></video>
                                        @else
                                            <img src="{{ $npUrl }}" style="height: 22px; object-fit: contain;">
                                        @endif
                                    @endif
                                </div>
                                <div class="small text-white-50 mt-1">ID: 8801234 · Active {{ $previewLevel?->duration_days ?? 30 }} Days</div>
                            </div>
                        </div>
                    </div>

                    {{-- Live Room Entry Banner & Effect Preview --}}
                    <div class="p-3 rounded-4 mb-3" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);">
                        <div class="small fw-bold text-warning mb-2"><i class="fa-solid fa-sparkles me-1"></i> Live Room Entry Preview</div>
                        @if($pEntryBanner)
                            @php $ebUrl = $host . '/' . ltrim($pEntryBanner, '/'); @endphp
                            <div class="mb-2 rounded overflow-hidden" style="height: 44px; background: #140836;">
                                @if($isVid($ebUrl))
                                    <video src="{{ $ebUrl }}" autoplay loop muted playsinline style="width:100%;height:100%;object-fit:contain;"></video>
                                @else
                                    <img src="{{ $ebUrl }}" style="width:100%;height:100%;object-fit:contain;">
                                @endif
                            </div>
                        @else
                            <div class="p-2 rounded-pill mb-2 small fw-bold text-dark" style="background: linear-gradient(90deg, #ffe082, #f59e0b);">
                                👑 {{ $previewLevel?->name }} VIP Customer entered the room!
                            </div>
                        @endif

                        @if($pEntryEffect)
                            @php $eeUrl = $host . '/' . ltrim($pEntryEffect, '/'); @endphp
                            <div class="rounded-3 d-flex align-items-center justify-content-center p-2" style="height: 110px; background: #0e0624;">
                                @if($isVid($eeUrl))
                                    <video src="{{ $eeUrl }}" autoplay loop muted playsinline style="max-height: 98px; max-width: 100%; object-fit: contain;"></video>
                                @else
                                    <img src="{{ $eeUrl }}" style="max-height: 98px; max-width: 100%; object-fit: contain;">
                                @endif
                            </div>
                        @else
                            <div class="small text-white-50">Upload an <strong>Entry Effect</strong> in "Badges, Frames & Effects" tab to preview live room entrance animation here.</div>
                        @endif
                    </div>

                    {{-- Unlocked Functional Benefits Summary --}}
                    <div class="p-3 rounded-4" style="background: rgba(22,163,74,0.12); border: 1px solid rgba(22,163,74,0.4);">
                        <div class="small fw-bold text-success mb-2"><i class="fa-solid fa-check-circle me-1"></i> Active Benefits Included in {{ $previewLevel?->name }}</div>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse(($previewLevel?->levelPrivileges ?? collect())->where('is_enabled', true) as $lp)
                                @if($lp->privilege)
                                    <span class="badge bg-dark border border-success text-white" style="font-size: 10px;">✓ {{ $lp->privilege->name }}</span>
                                @endif
                            @empty
                                <span class="small text-white-50">No privileges enabled for this level yet.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. SVIP Points Shop (Redeem Page) Preview --}}
            <div class="col-lg-4">
                <div class="p-3 rounded-4 shadow-lg text-white h-100" style="background: radial-gradient(circle at top, #2f1754, #14092b 55%, #080412); border: 2px solid rgba(255,202,40,0.45);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-warning text-dark fw-bold">3. Points Shop (Redeem)</span>
                        <span class="small text-warning fw-bold">{{ $activeShop->count() }} Items</span>
                    </div>

                    <div class="p-3 rounded-4 mb-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #2d1b4e, #3a2008); border: 1px solid rgba(255,202,40,0.5);">
                        <div>
                            <div style="font-size: 11px; opacity: 0.7;">Available Points</div>
                            <div class="fw-bold fs-4">25,000</div>
                        </div>
                        <span class="badge bg-warning text-dark fw-bold">{{ $previewLevel?->name }}</span>
                    </div>

                    <div class="row g-2">
                        @foreach($activeShop as $sItem)
                            @php
                                $siUrl = $sItem->media_url ? $host . '/' . ltrim($sItem->media_url, '/') : null;
                                $isLocked = $sItem->min_svip_level > ($previewLevel?->level_number ?? 0);
                            @endphp
                            <div class="col-6">
                                <div class="p-2 rounded-4 text-center position-relative h-100" style="background: #190e33; border: 1px solid {{ $isLocked ? 'rgba(255,255,255,0.12)' : 'rgba(255,202,40,0.35)' }};">
                                    @if($isLocked)
                                        <span class="badge bg-dark position-absolute top-0 end-0 m-1" style="font-size: 8px;">🔒 SVIP{{ $sItem->min_svip_level }}</span>
                                    @endif
                                    <div class="d-flex align-items-center justify-content-center my-2" style="height: 76px;">
                                        @if($siUrl && ($sItem->media_type === 'video' || $isVid($siUrl)))
                                            <video src="{{ $siUrl }}" autoplay loop muted playsinline style="width: 72px; height: 72px; object-fit: contain; border-radius: 10px;"></video>
                                        @elseif($siUrl)
                                            <img src="{{ $siUrl }}" style="width: 72px; height: 72px; object-fit: contain;">
                                        @else
                                            <i class="fa-solid fa-gift fa-2x text-warning"></i>
                                        @endif
                                    </div>
                                    <div class="fw-bold text-truncate" style="font-size: 11.5px;">{{ $sItem->title }}</div>
                                    <div style="font-size: 10px; opacity: 0.65;">{{ $sItem->subtitle }}</div>
                                    <div class="fw-bold text-warning mt-1" style="font-size: 11.5px;">🪙 {{ number_format($sItem->points_cost) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @elseif($tab === 'settings')
        @php
            $host = request()->getSchemeAndHttpHost();
            $heroBgUrl = !empty($settings['hero_card_bg']) ? $host . '/' . ltrim($settings['hero_card_bg'], '/') : null;
            $shopBgUrl = !empty($settings['points_shop_card_bg']) ? $host . '/' . ltrim($settings['points_shop_card_bg'], '/') : null;
            $pageBgUrl = !empty($settings['page_bg']) ? $host . '/' . ltrim($settings['page_bg'], '/') : null;
        @endphp

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">
                <i class="fa-solid fa-image text-warning me-1"></i> SVIP Card & Page Background Images (PNG / JPG / WEBP / GIF)
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.settings.update') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">1. SVIP Hero Card Background</label>
                        <div class="rounded-3 mb-2 overflow-hidden d-flex align-items-center justify-content-center" style="height: 110px; background: linear-gradient(135deg, #4c1d95, #451a03); border: 1px solid rgba(255,202,40,0.5);">
                            @if($heroBgUrl)
                                <img src="{{ $heroBgUrl }}" alt="Hero Card BG" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span class="text-white-50 small">Default Gradient (No Image)</span>
                            @endif
                        </div>
                        <input type="file" name="hero_card_bg_file" class="form-control form-control-sm mb-1" accept=".png,.svg,.webp,.jpg,.jpeg,.gif">
                        @if($heroBgUrl)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_hero_card_bg" value="1" id="rmHeroBg"><label class="form-check-label small text-danger" for="rmHeroBg">Remove current background</label></div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">2. SVIP Points Shop Card Background</label>
                        <div class="rounded-3 mb-2 overflow-hidden d-flex align-items-center justify-content-center" style="height: 110px; background: linear-gradient(135deg, #261348, #331b06); border: 1px solid rgba(255,202,40,0.5);">
                            @if($shopBgUrl)
                                <img src="{{ $shopBgUrl }}" alt="Points Shop Card BG" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span class="text-white-50 small">Default Gradient (No Image)</span>
                            @endif
                        </div>
                        <input type="file" name="points_shop_card_bg_file" class="form-control form-control-sm mb-1" accept=".png,.svg,.webp,.jpg,.jpeg,.gif">
                        @if($shopBgUrl)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_points_shop_card_bg" value="1" id="rmShopBg"><label class="form-check-label small text-danger" for="rmShopBg">Remove current background</label></div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">3. SVIP Full Page Background (Optional)</label>
                        <div class="rounded-3 mb-2 overflow-hidden d-flex align-items-center justify-content-center" style="height: 110px; background: #070316; border: 1px solid rgba(255,255,255,0.2);">
                            @if($pageBgUrl)
                                <img src="{{ $pageBgUrl }}" alt="Page BG" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span class="text-white-50 small">Default Dark Theme</span>
                            @endif
                        </div>
                        <input type="file" name="page_bg_file" class="form-control form-control-sm mb-1" accept=".png,.svg,.webp,.jpg,.jpeg,.gif">
                        @if($pageBgUrl)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_page_bg" value="1" id="rmPageBg"><label class="form-check-label small text-danger" for="rmPageBg">Remove current background</label></div>
                        @endif
                    </div>

                    <div class="col-12">
                        <button class="btn btn-warning fw-bold text-dark"><i class="fa-solid fa-upload me-1"></i> Save Background Images</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">Global SVIP Points & Retention Rules</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.settings.update') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Diamonds per 1 SVIP Point</label>
                        <input type="number" name="diamonds_per_point" value="{{ $settings['diamonds_per_point'] ?? 1000 }}" class="form-control" min="1">
                        <div class="form-text">Default: 1,000 Diamonds = 1 SVIP Point</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Eligible Diamond Activity</label>
                        <select name="eligible_activity" class="form-select">
                            @foreach(['gift_spending' => 'Gift Spending', 'recharge' => 'Diamond Recharge', 'both' => 'Both Spending & Recharge'] as $k => $lbl)
                                <option value="{{ $k }}" {{ ($settings['eligible_activity'] ?? 'gift_spending') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Default Membership Duration (Days)</label>
                        <input type="number" name="default_duration_days" value="{{ $settings['default_duration_days'] ?? 30 }}" class="form-control" min="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Monthly Reset Day (Asia/Dhaka)</label>
                        <input type="number" name="monthly_reset_day" value="{{ $settings['monthly_reset_day'] ?? 1 }}" class="form-control" min="1" max="28">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Level Retention Mode</label>
                        <select name="retention_mode" class="form-select">
                            @foreach(['duration_based' => 'Duration-Based (30 Days)', 'monthly_points' => 'Monthly Points Target', 'lifetime' => 'Lifetime'] as $k => $lbl)
                                <option value="{{ $k }}" {{ ($settings['retention_mode'] ?? 'duration_based') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary fw-bold">Save Global SVIP Settings</button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($tab === 'members')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-bold">Grant SVIP Level / Bonus Points to User</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.svip.members.grant') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small">User</label>
                        <select name="user_id" class="form-select form-select-sm" required>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">#{{ $u->id }} · {{ $u->display_name ?? $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">SVIP Level</label>
                        <select name="svip_level_id" class="form-select form-select-sm">
                            @foreach($levels->where('level_number', '>', 0) as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->name }} ({{ $lvl->tier_label }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Duration (Days)</label>
                        <input type="number" name="duration_days" value="30" min="1" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Bonus Points</label>
                        <input type="number" name="bonus_points" value="0" min="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold text-dark">Grant SVIP</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>User</th><th>Level</th><th>Status</th><th>Activated</th><th>Expires</th></tr></thead>
                    <tbody>
                        @forelse($members as $m)
                            <tr>
                                <td class="fw-bold">{{ $m->user?->display_name ?? $m->user?->name }} (#{{ $m->user_id }})</td>
                                <td><span class="badge" style="background: {{ $m->level?->color_hex ?? '#f59e0b' }};">{{ $m->level?->name ?? 'SVIP' }}</span></td>
                                <td><span class="badge {{ $m->current_status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($m->current_status) }}</span></td>
                                <td class="small">{{ $m->activated_at?->format('Y-m-d') }}</td>
                                <td class="small">{{ $m->expires_at?->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No SVIP members yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-bold">SVIP Upgrade & Renewal History</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Time</th><th>User</th><th>From → To</th><th>Points Used</th><th>Diamonds</th><th>Type</th></tr></thead>
                    <tbody>
                        @forelse($upgradeHistory as $h)
                            <tr>
                                <td class="small">{{ $h->created_at }}</td>
                                <td>{{ $h->user?->name ?? 'User #' . $h->user_id }}</td>
                                <td>SVIP{{ $h->from_level }} → <strong>SVIP{{ $h->to_level }}</strong></td>
                                <td>{{ number_format($h->points_used) }}</td>
                                <td>{{ number_format($h->diamonds_spent) }} 💎</td>
                                <td><span class="badge bg-info">{{ $h->action_type }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No upgrade history yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
