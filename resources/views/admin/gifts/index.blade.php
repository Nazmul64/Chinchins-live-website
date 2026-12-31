@extends('layouts.admin')

@section('title', 'Gifts & In-App Rewards Management')

@push('styles')
<style>
    .gift-format-card {
        border: 2px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
        background: #fff;
    }
    .gift-format-card:hover { border-color: #f43f5e; transform: translateY(-1px); }
    .gift-format-card.active-image { border-color: #06b6d4; background: rgba(6, 182, 212, 0.06); }
    .gift-format-card.active-gif { border-color: #64748b; background: rgba(100, 116, 139, 0.08); }
    .gift-format-card.active-video { border-color: #8b5cf6; background: rgba(139, 92, 246, 0.08); }
    .gift-format-card.active-svga { border-color: #f43f5e; background: rgba(244, 63, 94, 0.06); }
    .gift-format-check {
        position: absolute; top: 8px; right: 8px; width: 20px; height: 20px;
        border-radius: 50%; display: none; align-items: center; justify-content: center;
        color: #fff; font-size: 11px;
    }
    .gift-format-card.active-image .gift-format-check { display: flex; background: #06b6d4; }
    .gift-format-card.active-gif .gift-format-check { display: flex; background: #64748b; }
    .gift-format-card.active-video .gift-format-check { display: flex; background: #8b5cf6; }
    .gift-format-card.active-svga .gift-format-check { display: flex; background: #f43f5e; }
    .gift-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        padding: 24px 16px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        background: #f8fafc;
    }
    .gift-dropzone:hover { border-color: #f43f5e; background: #fff1f2; }
    .gift-item-card {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #fff;
        transition: all 0.2s ease;
    }
    .gift-item-card:hover { box-shadow: 0 10px 25px rgba(15, 23, 42, 0.07); transform: translateY(-2px); }
    .gift-play-overlay {
        position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
        background: rgba(15, 23, 42, 0.22); border-radius: 12px; cursor: pointer; transition: background 0.2s;
    }
    .gift-play-overlay:hover { background: rgba(15, 23, 42, 0.42); }
    .gift-play-btn {
        width: 42px; height: 42px; border-radius: 50%; background: rgba(244, 63, 94, 0.92);
        color: #fff; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 14px rgba(244, 63, 94, 0.45);
    }
    .gift-kpi-soft {
        border-radius: 16px; padding: 18px 20px; border: 1px solid rgba(15, 23, 42, 0.06);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gifts</h1>
            <p class="text-muted mb-0" style="font-size: 13px;">Manage your gift categories, Static Image / Animated GIF / SVGA Vector items, and live revenue analytics.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('admin.gifts.categories') }}" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold" style="font-size: 13px;">
                <i class="fa-solid fa-folder-tree me-1"></i> Categories
            </a>
            <a href="{{ route('admin.gifts.transactions') }}" class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold" style="font-size: 13px;">
                <i class="fa-solid fa-receipt me-1"></i> Gift Transactions
            </a>
            <a href="{{ route('admin.gifts.broadcast') }}" class="btn btn-outline-warning rounded-pill px-3 py-2 fw-semibold" style="font-size: 13px;">
                <i class="fa-solid fa-bullhorn me-1"></i> Broadcast Gifts
            </a>
            <button type="button" class="btn btn-outline-purple rounded-pill px-3 py-2 fw-semibold" style="font-size: 13px; border-color: #8b5cf6; color: #8b5cf6;" onclick="openLevelsModal()">
                <i class="fa-solid fa-layer-group me-1"></i> Charm Levels
            </button>
            <button type="button" class="btn btn-outline-dark rounded-pill px-3 py-2 fw-semibold" style="font-size: 13px;" onclick="openGiveGiftModal()">
                <i class="fa-solid fa-paper-plane me-1"></i> Direct Give
            </button>
            <button type="button" class="btn text-white rounded-pill px-4 py-2 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899); font-size: 13px;" onclick="openCreateGiftModal()">
                <i class="fa-solid fa-plus me-1"></i> Add New Gift
            </button>
        </div>
    </div>

    <!-- Top Analytics Row: Most Popular Gifts Chart + Revenue by Gift -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(244,63,94,0.12); color: #f43f5e;">
                            <i class="fa-solid fa-arrow-trend-up"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Most Popular Gifts</h6>
                            <small class="text-muted">Gifts sent, all time</small>
                        </div>
                    </div>

                    <div style="height: 190px; position: relative;">
                        <canvas id="popularGiftsChart"></canvas>
                    </div>

                    <!-- 3 Sub-Stat Cards -->
                    <div class="row g-2 mt-3">
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 border bg-light h-100 d-flex align-items-center gap-3">
                                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(244,63,94,0.12); color: #f43f5e;">
                                    <i class="fa-solid fa-gift"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 11px;">Total Active Gifts</div>
                                    <div class="fw-bolder fs-5 lh-sm">{{ $activeGiftsCount }}</div>
                                    <small class="text-muted" style="font-size: 11px;">In catalog</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 border h-100 d-flex align-items-center gap-3" style="background: #fff7ed; border-color: #fed7aa !important;">
                                @if($mostSentGift)
                                    <img src="{{ $mostSentGift['gift']->image_url }}" alt="" style="width: 38px; height: 38px; border-radius: 10px; object-fit: cover;">
                                    <div class="overflow-hidden">
                                        <div class="text-muted" style="font-size: 11px;">Most Sent Gift</div>
                                        <div class="fw-bold text-truncate">{{ $mostSentGift['gift']->name }}</div>
                                        <small class="text-warning fw-semibold" style="font-size: 11px;">{{ number_format($mostSentGift['sent']) }} sent &middot; {{ number_format($mostSentGift['gift']->coins) }} coins</small>
                                    </div>
                                @else
                                    <div>
                                        <div class="text-muted" style="font-size: 11px;">Most Sent Gift</div>
                                        <div class="fw-bold">—</div>
                                        <small class="text-muted" style="font-size: 11px;">No sends yet</small>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 border h-100 d-flex align-items-center gap-3" style="background: #ecfeff; border-color: #a5f3fc !important;">
                                @if($topRevenueGift)
                                    <img src="{{ $topRevenueGift['gift']->image_url }}" alt="" style="width: 38px; height: 38px; border-radius: 10px; object-fit: cover;">
                                    <div class="overflow-hidden">
                                        <div class="text-muted" style="font-size: 11px;">Top Revenue Gift</div>
                                        <div class="fw-bold text-truncate">{{ $topRevenueGift['gift']->name }}</div>
                                        <small class="text-info fw-semibold" style="font-size: 11px;">{{ number_format($topRevenueGift['revenue']) }} rev &middot; {{ number_format($topRevenueGift['admin_rev']) }} admin</small>
                                    </div>
                                @else
                                    <div>
                                        <div class="text-muted" style="font-size: 11px;">Top Revenue Gift</div>
                                        <div class="fw-bold">—</div>
                                        <small class="text-muted" style="font-size: 11px;">No revenue yet</small>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(16,185,129,0.12); color: #10b981;">
                            <i class="fa-solid fa-dollar-sign"></i>
                        </div>
                        <h6 class="fw-bold mb-0">Revenue by Gift</h6>
                    </div>

                    @if($revenueByGift->isNotEmpty())
                        <div class="d-flex flex-column gap-3">
                            @foreach($revenueByGift as $idx => $item)
                                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $item['gift']->image_url }}" alt="{{ $item['gift']->name }}" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold" style="font-size: 14px;">{{ $item['gift']->name }}</div>
                                            <small class="text-muted">{{ number_format($item['gift']->coins) }} coins</small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-success" style="font-size: 14px;">{{ number_format($item['admin_rev']) }} coins</div>
                                        <small class="text-muted">#{{ $idx + 1 }} Rank</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-chart-simple fs-2 mb-2 opacity-50"></i>
                            <p class="mb-0 small">No gift revenue recorded yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Gradient KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="gift-kpi-soft shadow-sm d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(244,63,94,0.14); color: #f43f5e;">
                    <i class="fa-solid fa-gift fs-5"></i>
                </div>
                <div>
                    <div class="text-muted fw-semibold" style="font-size: 11px; letter-spacing: 0.4px;">TOTAL GIFT SENT</div>
                    <div class="fw-bolder fs-4">{{ number_format($totalSentCount) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="gift-kpi-soft shadow-sm d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(16,185,129,0.14); color: #10b981;">
                    <i class="fa-solid fa-clock-rotate-left fs-5"></i>
                </div>
                <div>
                    <div class="text-muted fw-semibold" style="font-size: 11px; letter-spacing: 0.4px;">GIFT SENT TODAY</div>
                    <div class="fw-bolder fs-4">{{ number_format($giftsSentToday) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="gift-kpi-soft shadow-sm d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(245,158,11,0.14); color: #f59e0b;">
                    <i class="fa-solid fa-coins fs-5"></i>
                </div>
                <div>
                    <div class="text-muted fw-semibold" style="font-size: 11px; letter-spacing: 0.4px;">TOTAL COIN USED</div>
                    <div class="fw-bolder fs-4">{{ number_format($totalSentCoins) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="gift-kpi-soft shadow-sm d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #fdf2f8, #ffffff);">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(236,72,153,0.14); color: #ec4899;">
                    <i class="fa-solid fa-percent fs-5"></i>
                </div>
                <div>
                    <div class="text-muted fw-semibold" style="font-size: 11px; letter-spacing: 0.4px;">ADMIN COMMISSION ({{ $adminSharePercent }}%)</div>
                    <div class="fw-bolder fs-4">{{ number_format($adminCommission) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gift Catalog Filter & Category Tabs -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: rgba(244,63,94,0.12); color: #f43f5e;">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0">Gift Catalog</h6>
                        <small class="text-muted">Browse gifts by category or format</small>
                    </div>
                </div>

                <form action="{{ route('admin.gifts.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <select name="format" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all">All Formats</option>
                        <option value="svga" {{ request('format') === 'svga' ? 'selected' : '' }}>SVGA Vector</option>
                        <option value="gif" {{ request('format') === 'gif' ? 'selected' : '' }}>Animated GIF</option>
                        <option value="image" {{ request('format') === 'image' ? 'selected' : '' }}>Static Image</option>
                    </select>
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <input type="text" name="search" class="form-control" placeholder="Search gift..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </form>
            </div>

            <!-- Category Tabs -->
            <div class="d-flex gap-2 flex-wrap border-bottom pb-2">
                <a href="{{ route('admin.gifts.index') }}"
                   class="btn btn-sm rounded-pill px-3 {{ !request('category') || request('category') === 'all' ? 'text-white fw-bold' : 'btn-light text-dark' }}"
                   style="{{ !request('category') || request('category') === 'all' ? 'background:#ec4899;' : '' }}">
                    All Categories ({{ $totalGiftsCount }})
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('admin.gifts.index', array_merge(request()->except('page'), ['category' => $cat])) }}"
                       class="btn btn-sm rounded-pill px-3 {{ request('category') === $cat ? 'text-white fw-bold' : 'btn-light text-dark' }}"
                       style="{{ request('category') === $cat ? 'background:#ec4899;' : '' }}">
                        {{ ucfirst($cat) }} ({{ $categoryCounts[$cat] ?? 0 }})
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Categorized Gift Grid -->
    @php
        $groupedGifts = $gifts->getCollection()->groupBy(fn($g) => $g->category ?: 'uncategorized');
    @endphp

    @forelse($groupedGifts as $catSlug => $catGifts)
        @php
            $catModel = $giftCategories->firstWhere('slug', $catSlug);
        @endphp
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">{{ $catModel ? $catModel->name : ucfirst($catSlug) }}</h5>
                        <small class="text-muted">{{ $catGifts->count() }} gifts</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($catModel)
                            <a href="{{ route('admin.gifts.categories') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                <i class="fa-solid fa-pen me-1"></i> Edit Category
                            </a>
                        @endif
                        <button type="button" class="btn btn-sm text-white rounded-pill px-3 fw-semibold" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openCreateGiftModal('{{ $catSlug }}')">
                            <i class="fa-solid fa-plus me-1"></i> Add Gift
                        </button>
                    </div>
                </div>

                <div class="row g-3">
                    @foreach($catGifts as $gift)
                        @php
                            $fmt = strtolower($gift->format ?: ($gift->animation_type ?: 'image'));
                            $animLower = strtolower((string) $gift->animation_url);
                            $isVideo = $fmt === 'video' || str_ends_with($animLower, '.mp4') || str_ends_with($animLower, '.webm') || str_ends_with($animLower, '.mov');
                            $isSvga = !$isVideo && ($fmt === 'svga' || $fmt === 'pag' || str_ends_with($animLower, '.svga') || str_ends_with($animLower, '.pag'));
                            $isGif = !$isVideo && !$isSvga && ($fmt === 'gif' || str_ends_with(strtolower((string) $gift->image_url), '.gif'));
                            $fmtLabel = $isVideo ? 'VIDEO' : ($isSvga ? strtoupper($fmt === 'pag' ? 'PAG' : 'SVGA') : ($isGif ? 'GIF' : 'IMAGE'));
                            $fmtClass = $isVideo
                                ? 'background:rgba(139,92,246,0.14);color:#7c3aed;'
                                : ($isSvga ? 'background:rgba(244,63,94,0.12);color:#e11d48;' : ($isGif ? 'background:rgba(99,102,241,0.12);color:#4f46e5;' : 'background:rgba(6,182,212,0.12);color:#0891b2;'));
                            $st = $giftStats[$gift->id] ?? ['sent' => 0, 'revenue' => 0];
                            $adminRev = (int) round($st['revenue'] * ($adminSharePercent / 100));
                        @endphp
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                            <div class="gift-item-card p-3 h-100 d-flex flex-column">
                                <!-- Card Header -->
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-1 overflow-hidden">
                                        <form action="{{ route('admin.gifts.toggle-top', $gift->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 border-0" title="Toggle Top Gift">
                                                <i class="fa-{{ $gift->is_top_gift ? 'solid' : 'regular' }} fa-star text-warning"></i>
                                            </button>
                                        </form>
                                        <span class="fw-bold text-truncate" style="font-size: 14px;" title="{{ $gift->name }}">{{ $gift->name }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <span class="badge rounded-pill fw-bold" style="font-size: 10px; {{ $fmtClass }}">{{ $fmtLabel }}</span>
                                        <span class="badge rounded-pill fw-bold" style="font-size: 10px; background: #fef3c7; color: #b45309;">
                                            <i class="fa-solid fa-coins me-1"></i>{{ number_format($gift->coins) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Preview Thumbnail + Play Button for Video/SVGA/GIF -->
                                @php
                                    $giftOrigin = request()->getSchemeAndHttpHost();
                                    $rawAnim = (string) ($gift->animation_url ?? '');
                                    $localAnimUrl = $rawAnim !== ''
                                        ? (str_starts_with($rawAnim, 'http') ? $rawAnim : $giftOrigin . '/' . ltrim($rawAnim, '/'))
                                        : $gift->animation_full_url;
                                    $rawImg = (string) ($gift->image ?? '');
                                    $localImgUrl = ($rawImg !== '' && !str_starts_with($rawImg, 'http'))
                                        ? $giftOrigin . '/' . ltrim($rawImg, '/')
                                        : $gift->image_url;
                                @endphp
                                <div class="position-relative mx-auto mb-3 d-flex align-items-center justify-content-center rounded-3 bg-dark" style="width: 120px; height: 120px; overflow: hidden;">
                                    @if($isVideo && $localAnimUrl)
                                        <video src="{{ $localAnimUrl }}" autoplay loop muted playsinline style="width: 100%; height: 100%; object-fit: contain;"></video>
                                    @else
                                        <img src="{{ $localImgUrl }}" alt="{{ $gift->name }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                    @endif
                                    @if($gift->badge)
                                        <span class="badge bg-danger position-absolute top-0 end-0 m-1" style="font-size: 9px;">{{ $gift->badge }}</span>
                                    @endif
                                    @if($isVideo || $isSvga || $isGif)
                                        <div class="gift-play-overlay" onclick="openAnimationPreview(@json($gift->name), @json($fmtLabel), @json(($isVideo || $isSvga) ? $localAnimUrl : $localImgUrl))">
                                            <div class="gift-play-btn" title="Play {{ $fmtLabel }} Animation">
                                                <i class="fa-solid fa-play ms-1"></i>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Per-Gift Stats Box -->
                                <div class="row g-1 text-center border rounded-3 py-2 px-1 mb-2 bg-light-subtle" style="font-size: 11px;">
                                    <div class="col-4 border-end">
                                        <div class="text-muted">Total Sent</div>
                                        <div class="fw-bold text-dark">{{ number_format($st['sent']) }}</div>
                                    </div>
                                    <div class="col-4 border-end">
                                        <div class="text-muted">Revenue</div>
                                        <div class="fw-bold text-success">{{ number_format($st['revenue']) }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted">Admin Rev</div>
                                        <div class="fw-bold text-primary">{{ number_format($adminRev) }}</div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 11px;">
                                    <span class="text-muted">Created: {{ $gift->created_at?->format('d/m/Y') }}</span>
                                    @if($gift->is_top_gift)
                                        <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309;"><i class="fa-solid fa-star me-1"></i>Top Gift</span>
                                    @endif
                                </div>

                                <!-- Card Footer -->
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                                    <form action="{{ route('admin.gifts.toggle-status', $gift->id) }}" method="POST" class="d-flex align-items-center gap-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent d-flex align-items-center gap-1">
                                            <span class="badge rounded-pill {{ $gift->is_active ? 'bg-danger' : 'bg-secondary' }}" style="font-size: 10px;">
                                                {{ $gift->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </button>
                                    </form>
                                    <div class="d-flex gap-1">
                                        @php
                                            $giftEditData = [
                                                'id' => $gift->id,
                                                'name' => $gift->name,
                                                'coins' => $gift->coins,
                                                'category' => $gift->category,
                                                'format' => $fmt,
                                                'badge' => $gift->badge,
                                                'is_active' => (bool) $gift->is_active,
                                                'is_broadcast' => (bool) $gift->is_broadcast,
                                                'image_url' => $gift->image_url,
                                                'animation_url' => $gift->animation_full_url,
                                            ];
                                        @endphp
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" title="Edit Gift"
                                            onclick='openEditGiftModal(@json($giftEditData))'>
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('admin.gifts.destroy', $gift->id) }}" method="POST" onsubmit="return confirm('Delete gift {{ addslashes($gift->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Delete Gift">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <i class="fa-solid fa-gift fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold">No Gifts Found</h5>
            <p class="text-muted">Click "Add New Gift" to upload Static Image, Animated GIF, or SVGA Vector gifts.</p>
        </div>
    @endforelse

    <div class="d-flex justify-content-center mt-3">
        {{ $gifts->links() }}
    </div>
</div>

<!-- Add / Edit Gift Modal (Static Image / Animated GIF / SVGA Vector + Live Preview) -->
<div class="modal fade" id="giftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <form id="giftForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="giftFormMethod" value="POST">
                <input type="hidden" name="format" id="giftFormatInput" value="image">

                <div class="modal-header border-0 pb-2 px-4 pt-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: rgba(244,63,94,0.12); color: #f43f5e;">
                            <i class="fa-solid fa-gift fs-5"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="modal-title fw-bold mb-0" id="giftModalTitle">Add New Gift</h5>
                                <span class="badge rounded-pill" id="giftModalModeBadge" style="background: rgba(244,63,94,0.12); color: #e11d48; font-size: 11px;">New Gift</span>
                            </div>
                            <small class="text-muted" id="giftModalSubtitle">Configure gift parameters and upload animations or artwork.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body px-4 py-3">
                    <!-- Category -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Category</label>
                        <select name="category" id="giftCategoryInput" class="form-select rounded-3">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Gift Name & Coins Price -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label fw-semibold small">Gift Name</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-gift text-muted"></i></span>
                                <input type="text" name="name" id="giftNameInput" class="form-control" placeholder="e.g. Diamond Heart" required>
                            </div>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label fw-semibold small">Coins Price</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-coins text-warning"></i></span>
                                <input type="text" name="coins" id="giftCoinsInput" class="form-control" placeholder="e.g. 500" required>
                                <span class="input-group-text bg-white fw-bold text-muted" style="font-size: 11px;">COINS</span>
                            </div>
                        </div>
                    </div>

                    <!-- Gift Format Type (4 Cards) -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold small mb-0">Gift Format Type</label>
                            <small class="text-muted">Choose static, GIF, Video (MP4/WebM), or SVGA/PAG</small>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <div class="gift-format-card active-image" id="fmtCard-image" onclick="selectGiftFormat('image')">
                                    <span class="gift-format-check"><i class="fa-solid fa-check"></i></span>
                                    <div class="mx-auto mb-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #06b6d4; color: #fff;">
                                        <i class="fa-regular fa-image"></i>
                                    </div>
                                    <div class="fw-bold small">Static Image</div>
                                    <div class="text-muted" style="font-size: 11px;">JPG, PNG, WEBP</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="gift-format-card" id="fmtCard-gif" onclick="selectGiftFormat('gif')">
                                    <span class="gift-format-check"><i class="fa-solid fa-check"></i></span>
                                    <div class="mx-auto mb-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #64748b; color: #fff;">
                                        <i class="fa-solid fa-film"></i>
                                    </div>
                                    <div class="fw-bold small">Animated GIF</div>
                                    <div class="text-muted" style="font-size: 11px;">Animated GIF</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="gift-format-card" id="fmtCard-video" onclick="selectGiftFormat('video')">
                                    <span class="gift-format-check"><i class="fa-solid fa-check"></i></span>
                                    <div class="mx-auto mb-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #8b5cf6; color: #fff;">
                                        <i class="fa-solid fa-clapperboard"></i>
                                    </div>
                                    <div class="fw-bold small">Animated Video</div>
                                    <div class="text-muted" style="font-size: 11px;">MP4, WEBM (Full)</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="gift-format-card" id="fmtCard-svga" onclick="selectGiftFormat('svga')">
                                    <span class="gift-format-check"><i class="fa-solid fa-check"></i></span>
                                    <div class="mx-auto mb-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #f43f5e; color: #fff;">
                                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    </div>
                                    <div class="fw-bold small">SVGA / PAG</div>
                                    <div class="text-muted" style="font-size: 11px;">Vector animation</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upload Asset File -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold small mb-0">Upload Asset File</label>
                            <span class="badge rounded-pill border" id="assetExtBadge" style="background: #ecfeff; color: #0891b2; border-color: #67e8f9 !important;">.JPG,.JPEG,.PNG,.WEBP</span>
                        </div>
                        <div class="gift-dropzone" onclick="document.getElementById('giftAssetFileInput').click()">
                            <input type="file" name="asset_file" id="giftAssetFileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp" onchange="handleAssetFileSelect(this)">
                            <div class="mb-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: rgba(244,63,94,0.1); color: #f43f5e;">
                                    <i class="fa-solid fa-cloud-arrow-up fs-5"></i>
                                </span>
                            </div>
                            <div class="fw-semibold small" id="assetDropText">Click to browse or drag and drop your Static Image file</div>
                            <small class="text-muted" id="assetAcceptedHint">Accepted formats: JPG, JPEG, PNG, WEBP</small>
                            <div id="selectedAssetName" class="mt-2 text-primary fw-bold small d-none"></div>
                        </div>
                    </div>

                    <!-- Catalog Thumbnail (shown for SVGA Vector) -->
                    <div class="mb-3 p-3 rounded-3 border bg-light d-none" id="svgaThumbnailSection">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold small"><i class="fa-regular fa-image me-1 text-danger"></i> Catalog Thumbnail</span>
                            <span class="badge bg-secondary-subtle text-secondary">Store Preview</span>
                        </div>
                        <p class="text-muted small mb-2">Upload a PNG/JPG/WEBP thumbnail for the gift store grid (optional for SVGA animations).</p>
                        <input type="file" name="thumbnail_file" id="giftThumbInput" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" onchange="previewThumbImage(this)">
                    </div>

                    <!-- Live Preview Box -->
                    <div class="mb-3 p-3 rounded-3 border bg-white d-none" id="livePreviewSection">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small"><i class="fa-regular fa-eye me-1 text-danger"></i> Live Preview</span>
                            <span class="badge bg-danger rounded-pill" id="previewFormatTag">SVGA Vector</span>
                        </div>
                        <div class="row g-2 align-items-center">
                            <div class="col-6 text-center">
                                <div class="text-muted small mb-1">Animation / Asset</div>
                                <div id="modalSvgaCanvas" class="mx-auto border rounded-3 bg-light d-flex align-items-center justify-content-center" style="width: 150px; height: 150px; overflow: hidden;">
                                    <img id="modalAssetPreviewImg" src="" alt="" style="max-width: 100%; max-height: 100%; display: none;">
                                </div>
                            </div>
                            <div class="col-6 text-center">
                                <div class="text-muted small mb-1">Store Thumbnail</div>
                                <div class="mx-auto border rounded-3 bg-light d-flex align-items-center justify-content-center" style="width: 150px; height: 150px; overflow: hidden;">
                                    <img id="modalThumbPreviewImg" src="" alt="" style="max-width: 100%; max-height: 100%; display: none;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Options Row -->
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Badge (Optional)</label>
                            <input type="text" name="badge" id="giftBadgeInput" class="form-control form-control-sm" placeholder="e.g. HOT, VIP, NEW">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_broadcast" id="giftBroadcastInput" value="1">
                                <label class="form-check-label small fw-semibold" for="giftBroadcastInput">Broadcast Gift (Fullscreen)</label>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="giftActiveInput" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="giftActiveInput">Active in Store</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="giftSubmitBtn" class="btn text-white rounded-pill px-4 fw-bold" style="background: linear-gradient(135deg, #f43f5e, #ec4899);">
                        <i class="fa-solid fa-plus me-1"></i> Create Gift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Live SVGA / GIF Animation Preview Modal (when clicking Play on any gift card) -->
<div class="modal fade" id="animationPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 bg-dark text-white">
                <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-wand-magic-sparkles text-danger me-2"></i><span id="animPreviewTitle">Gift Preview</span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-dark text-center p-4">
                <div id="svgaPlayerContainer" class="mx-auto" style="width: 320px; height: 320px; display: none;"></div>
                <img id="gifPlayerContainer" src="" alt="" style="max-width: 320px; max-height: 320px; display: none;" class="mx-auto rounded-3">
                <div id="animPreviewError" class="text-warning small mt-2 d-none"></div>
            </div>
        </div>
    </div>
</div>

<!-- Direct Give Gift Modal -->
<div class="modal fade" id="giveGiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <form action="{{ route('admin.gifts.give') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Direct Give / Reward Gift</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select User</label>
                        <select name="user_id" class="form-select" required>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->display_name }} (ID: {{ $u->account_id ?? $u->id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Gift</label>
                        <select name="gift_id" class="form-select" required>
                            @foreach($gifts as $g)
                                <option value="{{ $g->id }}">{{ $g->name }} ({{ number_format($g->coins) }} coins)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Quantity</label>
                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="1000" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Gift</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Charm Levels Modal -->
<div class="modal fade" id="levelsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4">
            <form action="{{ route('admin.gifts.levels.update') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Charm Level Coin Thresholds</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                    <div class="row g-2">
                        @foreach($levelSettings as $lvl)
                            <div class="col-md-6">
                                <div class="p-2 border rounded-3 d-flex align-items-center gap-2">
                                    <span class="badge bg-primary">Lv.{{ $lvl->level }}</span>
                                    <input type="text" name="levels[{{ $lvl->level }}][title]" value="{{ $lvl->title }}" class="form-control form-control-sm">
                                    <input type="text" name="levels[{{ $lvl->level }}][required_coins]" value="{{ $lvl->required_coins }}" class="form-control form-control-sm" style="width: 110px;">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Levels</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- SVGA Web Player CDN for real-time .svga animation preview -->
<script src="https://cdn.jsdelivr.net/npm/svgaplayerweb@2.3.1/build/svga.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('popularGiftsChart');
    if (ctx && typeof Chart !== 'undefined') {
        const labels = @json($mostPopularGifts->map(fn($x) => $x['gift']->name)->values());
        const data = @json($mostPopularGifts->map(fn($x) => $x['sent'])->values());
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels.length ? labels : ['No data'],
                datasets: [{
                    label: 'Sent',
                    data: data.length ? data : [0],
                    backgroundColor: '#fb5a7b',
                    borderRadius: 6,
                    barThickness: 18,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});

let giftModalInstance = null;
let animModalInstance = null;
let activeSvgaPlayer = null;

function selectGiftFormat(fmt) {
    document.getElementById('giftFormatInput').value = fmt;
    ['image', 'gif', 'video', 'svga'].forEach(f => {
        const el = document.getElementById('fmtCard-' + f);
        if (!el) return;
        el.classList.remove('active-image', 'active-gif', 'active-video', 'active-svga');
        if (f === fmt) el.classList.add('active-' + f);
    });

    const fileInput = document.getElementById('giftAssetFileInput');
    const extBadge = document.getElementById('assetExtBadge');
    const dropText = document.getElementById('assetDropText');
    const hint = document.getElementById('assetAcceptedHint');
    const svgaThumb = document.getElementById('svgaThumbnailSection');
    const previewTag = document.getElementById('previewFormatTag');

    if (fmt === 'video') {
        fileInput.accept = '.mp4,.webm,.mov,.m4v,video/mp4,video/webm';
        extBadge.textContent = '.MP4,.WEBM,.MOV';
        extBadge.style.background = '#f5f3ff'; extBadge.style.color = '#7c3aed';
        dropText.textContent = 'Click to browse or drag and drop your Fullscreen Video Gift (MP4 / WebM)';
        hint.textContent = 'Accepted formats: MP4, WEBM (transparent alpha supported), MOV — Max 50MB';
        svgaThumb.classList.remove('d-none');
        previewTag.textContent = 'Animated Video';
    } else if (fmt === 'svga') {
        fileInput.accept = '.svga,.pag,.json,.lottie';
        extBadge.textContent = '.SVGA,.PAG';
        extBadge.style.background = '#fff1f2'; extBadge.style.color = '#e11d48';
        dropText.textContent = 'Click to browse or drag and drop your SVGA / PAG Vector file';
        hint.textContent = 'Accepted formats: SVGA, PAG, Lottie JSON';
        svgaThumb.classList.remove('d-none');
        previewTag.textContent = 'SVGA / PAG Vector';
    } else if (fmt === 'gif') {
        fileInput.accept = '.gif';
        extBadge.textContent = '.GIF';
        extBadge.style.background = '#f1f5f9'; extBadge.style.color = '#334155';
        dropText.textContent = 'Click to browse or drag and drop your Animated GIF file';
        hint.textContent = 'Accepted formats: GIF';
        svgaThumb.classList.add('d-none');
        previewTag.textContent = 'Animated GIF';
    } else {
        fileInput.accept = '.jpg,.jpeg,.png,.webp';
        extBadge.textContent = '.JPG,.JPEG,.PNG,.WEBP';
        extBadge.style.background = '#ecfeff'; extBadge.style.color = '#0891b2';
        dropText.textContent = 'Click to browse or drag and drop your Static Image file';
        hint.textContent = 'Accepted formats: JPG, JPEG, PNG, WEBP';
        svgaThumb.classList.add('d-none');
        previewTag.textContent = 'Static Image';
    }
}

function handleAssetFileSelect(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const nameEl = document.getElementById('selectedAssetName');
    nameEl.textContent = 'Selected: ' + file.name;
    nameEl.classList.remove('d-none');

    const previewSection = document.getElementById('livePreviewSection');
    const canvasBox = document.getElementById('modalSvgaCanvas');
    const imgEl = document.getElementById('modalAssetPreviewImg');
    const thumbEl = document.getElementById('modalThumbPreviewImg');
    previewSection.classList.remove('d-none');

    const lowerName = file.name.toLowerCase();
    // Remove any previously injected preview video
    const oldVid = canvasBox.querySelector('video');
    if (oldVid) oldVid.remove();

    if (lowerName.endsWith('.mp4') || lowerName.endsWith('.webm') || lowerName.endsWith('.mov') || lowerName.endsWith('.m4v')) {
        imgEl.style.display = 'none';
        const v = document.createElement('video');
        v.src = URL.createObjectURL(file);
        v.autoplay = true; v.loop = true; v.muted = true; v.playsInline = true;
        v.style.maxWidth = '100%'; v.style.maxHeight = '100%'; v.style.objectFit = 'contain';
        canvasBox.appendChild(v);
    } else if (lowerName.endsWith('.svga')) {
        imgEl.style.display = 'none';
        const reader = new FileReader();
        reader.onload = function() {
            playSvgaUrl(canvasBox, URL.createObjectURL(file));
        };
        reader.readAsArrayBuffer(file);
    } else if (lowerName.endsWith('.pag')) {
        imgEl.style.display = 'none';
    } else {
        const url = URL.createObjectURL(file);
        imgEl.src = url;
        imgEl.style.display = 'block';
        thumbEl.src = url;
        thumbEl.style.display = 'block';
    }
}

function previewThumbImage(input) {
    if (!input.files || !input.files[0]) return;
    const url = URL.createObjectURL(input.files[0]);
    const thumbEl = document.getElementById('modalThumbPreviewImg');
    thumbEl.src = url;
    thumbEl.style.display = 'block';
    document.getElementById('livePreviewSection').classList.remove('d-none');
}

function openCreateGiftModal(defaultCategory = null) {
    const form = document.getElementById('giftForm');
    form.action = "{{ route('admin.gifts.store') }}";
    document.getElementById('giftFormMethod').value = 'POST';
    document.getElementById('giftModalTitle').textContent = 'Add New Gift';
    document.getElementById('giftModalModeBadge').textContent = 'New Gift';
    document.getElementById('giftModalSubtitle').textContent = 'Configure gift parameters and upload animations or artwork.';
    document.getElementById('giftSubmitBtn').innerHTML = '<i class="fa-solid fa-plus me-1"></i> Create Gift';
    form.reset();
    if (defaultCategory) {
        document.getElementById('giftCategoryInput').value = defaultCategory;
    }
    document.getElementById('selectedAssetName').classList.add('d-none');
    document.getElementById('livePreviewSection').classList.add('d-none');
    selectGiftFormat('image');

    giftModalInstance = giftModalInstance || new bootstrap.Modal(document.getElementById('giftModal'));
    giftModalInstance.show();
}

function openEditGiftModal(gift) {
    const form = document.getElementById('giftForm');
    form.action = "{{ url('admin/gifts') }}/" + gift.id;
    document.getElementById('giftFormMethod').value = 'PUT';
    document.getElementById('giftModalTitle').textContent = 'Edit Gift';
    document.getElementById('giftModalModeBadge').textContent = 'Edit Mode';
    document.getElementById('giftModalSubtitle').textContent = 'Update gift information, pricing, and visual assets.';
    document.getElementById('giftSubmitBtn').innerHTML = '<i class="fa-solid fa-check me-1"></i> Update Gift';

    document.getElementById('giftNameInput').value = gift.name || '';
    document.getElementById('giftCoinsInput').value = gift.coins || 100;
    document.getElementById('giftCategoryInput').value = gift.category || 'popular';
    document.getElementById('giftBadgeInput').value = gift.badge || '';
    document.getElementById('giftActiveInput').checked = !!gift.is_active;
    document.getElementById('giftBroadcastInput').checked = !!gift.is_broadcast;

    const fmt = ['video', 'svga', 'gif', 'image'].includes(gift.format)
        ? gift.format
        : (gift.format === 'pag' ? 'svga' : 'image');
    selectGiftFormat(fmt);

    const previewSection = document.getElementById('livePreviewSection');
    const canvasBox = document.getElementById('modalSvgaCanvas');
    const thumbEl = document.getElementById('modalThumbPreviewImg');
    const imgEl = document.getElementById('modalAssetPreviewImg');
    const oldVid = canvasBox.querySelector('video');
    if (oldVid) oldVid.remove();
    previewSection.classList.remove('d-none');
    if (gift.image_url) {
        thumbEl.src = gift.image_url;
        thumbEl.style.display = 'block';
    }
    if (fmt === 'video' && gift.animation_url) {
        imgEl.style.display = 'none';
        const v = document.createElement('video');
        v.src = gift.animation_url;
        v.autoplay = true; v.loop = true; v.muted = true; v.playsInline = true;
        v.style.maxWidth = '100%'; v.style.maxHeight = '100%'; v.style.objectFit = 'contain';
        canvasBox.appendChild(v);
    } else if (fmt === 'svga' && gift.animation_url) {
        imgEl.style.display = 'none';
        playSvgaUrl(canvasBox, gift.animation_url);
    } else if (gift.image_url) {
        imgEl.src = gift.image_url;
        imgEl.style.display = 'block';
    }

    giftModalInstance = giftModalInstance || new bootstrap.Modal(document.getElementById('giftModal'));
    giftModalInstance.show();
}

function playSvgaUrl(container, url) {
    if (typeof SVGA === 'undefined') return;
    try {
        const player = new SVGA.Player(container);
        const parser = new SVGA.Parser(container);
        parser.load(url, function(videoItem) {
            player.setVideoItem(videoItem);
            player.startAnimation();
        });
        return player;
    } catch (e) {
        console.warn('SVGA preview error:', e);
    }
}

function openAnimationPreview(name, formatLabel, url) {
    document.getElementById('animPreviewTitle').textContent = name + ' (' + formatLabel + ')';
    const svgaBox = document.getElementById('svgaPlayerContainer');
    const gifImg = document.getElementById('gifPlayerContainer');
    const errEl = document.getElementById('animPreviewError');
    errEl.classList.add('d-none');
    svgaBox.innerHTML = '';

    animModalInstance = animModalInstance || new bootstrap.Modal(document.getElementById('animationPreviewModal'));
    animModalInstance.show();

    if (formatLabel === 'VIDEO') {
        gifImg.style.display = 'none';
        svgaBox.style.display = 'flex';
        svgaBox.style.alignItems = 'center';
        svgaBox.style.justifyContent = 'center';
        if (url) {
            const v = document.createElement('video');
            v.src = url;
            v.autoplay = true; v.loop = true; v.controls = true; v.playsInline = true;
            v.style.maxWidth = '100%'; v.style.maxHeight = '100%'; v.style.borderRadius = '12px';
            svgaBox.appendChild(v);
        } else {
            errEl.textContent = 'No Video asset URL attached to this gift yet.';
            errEl.classList.remove('d-none');
        }
    } else if (formatLabel === 'SVGA') {
        gifImg.style.display = 'none';
        svgaBox.style.display = 'block';
        if (typeof SVGA !== 'undefined' && url) {
            try {
                activeSvgaPlayer = new SVGA.Player('#svgaPlayerContainer');
                const parser = new SVGA.Parser('#svgaPlayerContainer');
                parser.load(url, function(videoItem) {
                    activeSvgaPlayer.setVideoItem(videoItem);
                    activeSvgaPlayer.startAnimation();
                }, function() {
                    errEl.textContent = 'Could not load SVGA file from: ' + url;
                    errEl.classList.remove('d-none');
                });
            } catch (e) {
                errEl.textContent = 'SVGA player error: ' + e.message;
                errEl.classList.remove('d-none');
            }
        } else {
            errEl.textContent = 'No SVGA asset URL attached to this gift yet.';
            errEl.classList.remove('d-none');
        }
    } else {
        svgaBox.style.display = 'none';
        gifImg.src = url;
        gifImg.style.display = 'block';
    }
}

function openGiveGiftModal() {
    new bootstrap.Modal(document.getElementById('giveGiftModal')).show();
}
function openLevelsModal() {
    new bootstrap.Modal(document.getElementById('levelsModal')).show();
}
</script>
@endpush
