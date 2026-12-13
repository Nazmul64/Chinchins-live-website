@extends('layouts.admin')

@section('title', 'Facebook Pixel Tracking Events')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none small">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-semibold small">Facebook Content</span>
                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 10px;"></i>
                <span class="text-primary fw-bold small">Tracking Events</span>
            </div>
            <h1 class="page-title">
                <i class="fa-solid fa-bolt text-warning"></i>
                <span>Meta Pixel & CAPI Tracking Events</span>
            </h1>
            <p class="page-subtitle">Control Standard and Custom Meta Events per Landing Page with Browser & Server-Side Deduplication.</p>
        </div>
    </div>

    @if($landingPages->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <h5 class="fw-bold">No Landing Pages Created Yet</h5>
            <p class="text-muted small">Create a landing page first to configure page-specific tracking events.</p>
            <div>
                <a href="{{ route('admin.facebook-content.landing-pages.create') }}" class="btn btn-primary rounded-pill px-4">Create Landing Page</a>
            </div>
        </div>
    @else
        <!-- Landing Page Selector -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
            <form method="GET" action="{{ route('admin.facebook-content.events.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">Select Landing Page</label>
                    <select name="landing_page_id" class="form-select" onchange="this.form.submit()">
                        @foreach($landingPages as $lp)
                            <option value="{{ $lp->id }}" {{ $selectedPage && $selectedPage->id === $lp->id ? 'selected' : '' }}>
                                {{ $lp->title }} (/{{ $lp->slug }}) — {{ ucfirst($lp->status) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if($selectedPage)
                <div class="col-md-7 text-md-end pt-md-3">
                    <a href="{{ $selectedPage->public_url }}" target="_blank" class="btn btn-outline-info btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-eye me-1"></i> Open /{{ $selectedPage->slug }}
                    </a>
                </div>
                @endif
            </form>
        </div>

        @if($selectedPage)
        <form action="{{ route('admin.facebook-content.events.update', $selectedPage->id) }}" method="POST">
            @csrf
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4">Event Name</th>
                                <th>Type</th>
                                <th>Trigger Action</th>
                                <th>Description</th>
                                <th class="text-center">Enable Event</th>
                                <th class="text-center">Browser (`fbq`)</th>
                                <th class="text-center">Server (`CAPI`)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($eventsConfig as $evtName => $evt)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $evtName }}</div>
                                    <code class="small text-muted">
                                        {{ ($evt['event_type'] ?? 'standard') === 'custom' ? "fbq('trackCustom', '{$evtName}')" : "fbq('track', '{$evtName}')" }}
                                    </code>
                                </td>
                                <td>
                                    <span class="badge {{ ($evt['event_type'] ?? 'standard') === 'custom' ? 'bg-warning-subtle text-warning' : 'bg-primary-subtle text-primary' }} rounded-pill">
                                        {{ ucfirst($evt['event_type'] ?? 'standard') }}
                                    </span>
                                </td>
                                <td><code class="small">{{ $evt['trigger_action'] ?? '-' }}</code></td>
                                <td class="small text-muted" style="max-width: 320px;">{{ $evt['description'] ?? '' }}</td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-block">
                                        <input type="checkbox" class="form-check-input" name="events[{{ $evtName }}][is_enabled]" value="1" {{ ($evt['is_enabled'] ?? true) ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" name="events[{{ $evtName }}][send_browser]" value="1" {{ ($evt['send_browser'] ?? true) ? 'checked' : '' }}>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" name="events[{{ $evtName }}][send_capi]" value="1" {{ ($evt['send_capi'] ?? true) ? 'checked' : '' }}>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted">
                        <i class="fa-solid fa-shield-halved text-success me-1"></i>
                        <strong>Deduplication Note:</strong> Both Browser and Server CAPI share the exact same <code>event_id</code>. <code>DownloadClick</code> tracks Play Store CTA clicks separately from actual App Installs.
                    </div>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Event Configuration
                    </button>
                </div>
            </div>
        </form>
        @endif
    @endif
</div>
@endsection
