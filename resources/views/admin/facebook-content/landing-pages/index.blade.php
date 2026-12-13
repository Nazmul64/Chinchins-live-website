@extends('layouts.admin')

@section('title', 'Facebook Ads Landing Pages')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none small">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-semibold small">Facebook Content</span>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold small">Landing Pages</span>
            </div>
            <h1 class="page-title">
                <i class="fa-brands fa-facebook text-primary"></i>
                <span>Facebook Ads Landing Pages</span>
            </h1>
            <p class="page-subtitle">Create, customize, and launch dynamic high-converting landing pages with Meta Pixel & UTM tracking.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.facebook-content.pixels.index') }}" class="btn btn-outline-primary rounded-3 px-3 py-2 fw-semibold">
                <i class="fa-solid fa-bullseye me-1"></i> Pixel Settings
            </a>
            <a href="{{ route('admin.facebook-content.analytics.index') }}" class="btn btn-outline-success rounded-3 px-3 py-2 fw-semibold">
                <i class="fa-solid fa-chart-line me-1"></i> Analytics
            </a>
            <a href="{{ route('admin.facebook-content.landing-pages.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Create Landing Page
            </a>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(59,130,246,0.12);color:#3b82f6;font-size:19px;">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Pages</div>
                    <div class="fw-bold fs-5">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(16,185,129,0.12);color:#10b981;font-size:19px;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <div class="text-muted small">Active Pages</div>
                    <div class="fw-bold fs-5 text-success">{{ $stats['active'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(100,116,139,0.12);color:#64748b;font-size:19px;">
                    <i class="fa-solid fa-pause-circle"></i>
                </div>
                <div>
                    <div class="text-muted small">Inactive Pages</div>
                    <div class="fw-bold fs-5">{{ $stats['inactive'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(24,119,242,0.12);color:#1877f2;font-size:19px;">
                    <i class="fa-solid fa-code"></i>
                </div>
                <div>
                    <div class="text-muted small">Active Meta Pixels</div>
                    <div class="fw-bold fs-5">{{ $stats['pixels'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <form method="GET" action="{{ route('admin.facebook-content.landing-pages.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by page title, slug, or heading...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>
            <div class="col-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4 rounded-3">Filter</button>
                <a href="{{ route('admin.facebook-content.landing-pages.index') }}" class="btn btn-light px-3 rounded-3">Reset</a>
            </div>
        </form>
    </div>

    <!-- Landing Pages Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Landing Page</th>
                        <th>Live URL & UTM Builder</th>
                        <th>Attached Pixels</th>
                        <th class="text-center">Visitors</th>
                        <th class="text-center">Download Clicks</th>
                        <th class="text-center">CTR</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($landingPages as $page)
                    @php
                        $clicks = (int) ($clickCounts[$page->id] ?? 0);
                        $uniqueVisitors = (int) ($page->unique_visits_count ?? 0);
                        $ctr = $uniqueVisitors > 0 ? round(($clicks / $uniqueVisitors) * 100, 2) : 0;
                        $utmUrl = $page->public_url . '?utm_source=facebook&utm_medium=paid&utm_campaign=' . $page->slug;
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                @if($page->logo)
                                    <img src="{{ asset($page->logo) }}" alt="{{ $page->app_name }}" class="rounded-3 border" style="width:44px;height:44px;object-fit:cover;">
                                @else
                                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold" style="width:44px;height:44px;background:linear-gradient(135deg,#ec4899,#8b5cf6);">
                                        {{ strtoupper(substr($page->app_name, 0, 2)) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $page->title }}</div>
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit($page->heading, 48) }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="{{ $page->status === 'active' ? $page->public_url : $page->public_url . '?preview=1' }}" target="_blank" class="text-decoration-none fw-semibold small">
                                        /{{ $page->slug }} <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:10px;"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-light py-0 px-2 copy-url-btn" data-url="{{ $page->public_url }}" title="Copy Direct URL">
                                        <i class="fa-regular fa-copy" style="font-size:11px;"></i>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-link btn-sm p-0 text-start text-muted text-decoration-none copy-url-btn" data-url="{{ $utmUrl }}" style="font-size:11px;">
                                    <i class="fa-solid fa-link me-1 text-primary"></i> Copy Facebook Ads UTM Link
                                </button>
                            </div>
                        </td>
                        <td>
                            @forelse($page->pixels as $px)
                                <span class="badge {{ $px->isOperational() ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary' }} rounded-pill me-1 mb-1">
                                    {{ $px->pixel_name }} ({{ $px->pixel_id }})
                                </span>
                            @empty
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">No Pixel Attached</span>
                            @endforelse
                        </td>
                        <td class="text-center">
                            <div class="fw-bold">{{ number_format($page->visits_count) }}</div>
                            <div class="text-muted" style="font-size:11px;">{{ number_format($uniqueVisitors) }} unique</div>
                        </td>
                        <td class="text-center">
                            <span class="fw-bold text-primary">{{ number_format($clicks) }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-info-subtle text-info rounded-pill px-2 py-1">{{ $ctr }}%</span>
                        </td>
                        <td>
                            <form action="{{ route('admin.facebook-content.landing-pages.toggle-status', $page->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $page->status === 'active' ? 'btn-success' : 'btn-secondary' }}" title="Click to toggle status">
                                    {{ ucfirst($page->status) }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ $page->status === 'active' ? $page->public_url : $page->public_url . '?preview=1' }}" target="_blank" class="btn btn-outline-info" title="Preview Live Page">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="{{ route('admin.facebook-content.landing-pages.edit', $page->id) }}" class="btn btn-outline-primary" title="Edit Design & Content">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <form action="{{ route('admin.facebook-content.landing-pages.duplicate', $page->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary" title="Clone Page">
                                        <i class="fa-regular fa-clone"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.facebook-content.landing-pages.destroy', $page->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete landing page \'{{ addslashes($page->title) }}\'?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted mb-2"><i class="fa-brands fa-facebook fs-1 text-primary opacity-50"></i></div>
                            <h6 class="fw-bold">No Landing Pages Yet</h6>
                            <p class="text-muted small mb-3">Create your first Chinchins Live Facebook Ads landing page to start tracking visitors & conversions.</p>
                            <a href="{{ route('admin.facebook-content.landing-pages.create') }}" class="btn btn-primary rounded-pill px-4">
                                <i class="fa-solid fa-plus me-1"></i> Create First Landing Page
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($landingPages->hasPages())
            <div class="p-3 border-top">
                {{ $landingPages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.copy-url-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const url = btn.dataset.url;
        navigator.clipboard?.writeText(url).then(() => {
            if (window.showToast) window.showToast('Copied: ' + url, 'success', 'Link Copied');
        });
    });
});
</script>
@endpush
