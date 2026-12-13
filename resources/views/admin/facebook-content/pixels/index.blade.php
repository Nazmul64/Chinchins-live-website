@extends('layouts.admin')

@section('title', 'Facebook Pixel & CAPI Settings')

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
                <span class="text-primary fw-bold small">Pixel Settings</span>
            </div>
            <h1 class="page-title">
                <i class="fa-brands fa-meta text-primary"></i>
                <span>Meta Pixel & Conversions API (CAPI) Settings</span>
            </h1>
            <p class="page-subtitle">Configure multiple Meta Pixels, Advanced Matching, and Server-Side CAPI with automatic Browser Deduplication.</p>
        </div>
        <button type="button" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addPixelModal">
            <i class="fa-solid fa-plus me-1"></i> Add New Pixel
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(24,119,242,0.12);color:#1877f2;font-size:19px;">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Pixels</div>
                    <div class="fw-bold fs-5">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(16,185,129,0.12);color:#10b981;font-size:19px;">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div>
                    <div class="text-muted small">Active Pixels</div>
                    <div class="fw-bold fs-5 text-success">{{ $stats['active'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(139,92,246,0.12);color:#8b5cf6;font-size:19px;">
                    <i class="fa-solid fa-server"></i>
                </div>
                <div>
                    <div class="text-muted small">CAPI Enabled</div>
                    <div class="fw-bold fs-5">{{ $stats['capi_ready'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(245,158,11,0.12);color:#f59e0b;font-size:19px;">
                    <i class="fa-solid fa-fire"></i>
                </div>
                <div>
                    <div class="text-muted small">Tracked Events</div>
                    <div class="fw-bold fs-5">{{ number_format($stats['total_fires']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Setup Guide Alert -->
    <div class="alert alert-info border-0 rounded-4 shadow-sm d-flex align-items-start gap-3 mb-4">
        <i class="fa-solid fa-circle-info fs-4 mt-1 text-info"></i>
        <div class="small">
            <strong>How to connect your Meta Pixel:</strong> Open <strong>Meta Events Manager</strong> → <strong>Connect Data Sources</strong> → <strong>Web</strong> → Copy your numeric <strong>Pixel ID</strong> and paste it below.
            For server-side tracking (CAPI), generate a Conversions API Access Token in Events Manager Settings. Tokens are encrypted at rest and never exposed in frontend JS or logs.
        </div>
    </div>

    <!-- Pixels Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Pixel Name & ID</th>
                        <th>Browser Pixel</th>
                        <th>Advanced Matching</th>
                        <th>Conversions API (CAPI)</th>
                        <th>Test Code</th>
                        <th class="text-center">Pages</th>
                        <th class="text-center">Events</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pixels as $pixel)
                    @php $stat = $eventStats->get($pixel->id); @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold">{{ $pixel->pixel_name }}</div>
                            <code class="small text-primary">{{ $pixel->pixel_id }}</code>
                        </td>
                        <td>
                            <span class="badge {{ $pixel->enable_pixel ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill">
                                {{ $pixel->enable_pixel ? 'ON' : 'OFF' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $pixel->enable_advanced_matching ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }} rounded-pill">
                                {{ $pixel->enable_advanced_matching ? 'ON' : 'OFF' }}
                            </span>
                        </td>
                        <td>
                            @if($pixel->enable_capi)
                                <span class="badge {{ $pixel->hasAccessToken() ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning' }} rounded-pill">
                                    {{ $pixel->hasAccessToken() ? 'ON (Token Saved)' : 'ON (No Token)' }}
                                </span>
                                @if($pixel->hasAccessToken())
                                    <div class="text-muted" style="font-size:11px;">{{ $pixel->masked_token }}</div>
                                @endif
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill">OFF</span>
                            @endif
                        </td>
                        <td>
                            @if($pixel->test_event_code)
                                <code class="small">{{ $pixel->test_event_code }}</code>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border rounded-pill">{{ $pixel->landing_pages_count }}</span>
                        </td>
                        <td class="text-center">
                            <div class="fw-bold">{{ number_format($stat->total_events ?? 0) }}</div>
                            @if(($stat->capi_success_count ?? 0) > 0)
                                <div class="text-success" style="font-size:11px;">{{ $stat->capi_success_count }} CAPI ok</div>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.facebook-content.pixels.toggle-status', $pixel->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $pixel->status === 'active' ? 'btn-success' : 'btn-secondary' }}">
                                    {{ ucfirst($pixel->status) }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm">
                                @if($pixel->hasAccessToken())
                                <form action="{{ route('admin.facebook-content.pixels.test-capi', $pixel->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-info" title="Send CAPI Test Event">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </button>
                                </form>
                                @endif
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPixelModal{{ $pixel->id }}" title="Edit Pixel">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('admin.facebook-content.pixels.destroy', $pixel->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete Pixel {{ addslashes($pixel->pixel_name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- Edit Pixel Modal -->
                    <div class="modal fade" id="editPixelModal{{ $pixel->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <form action="{{ route('admin.facebook-content.pixels.update', $pixel->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Edit Pixel: {{ $pixel->pixel_name }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Pixel Name <span class="text-danger">*</span></label>
                                                <input type="text" name="pixel_name" class="form-control" value="{{ $pixel->pixel_name }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Pixel ID <span class="text-danger">*</span></label>
                                                <input type="text" name="pixel_id" class="form-control" value="{{ $pixel->pixel_id }}" pattern="[0-9]{8,25}" required>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label fw-semibold">Conversions API Access Token (Password / Masked)</label>
                                                <input type="password" name="access_token" class="form-control" autocomplete="new-password" placeholder="{{ $pixel->hasAccessToken() ? 'Saved: ' . $pixel->masked_token . ' (leave blank to keep)' : 'Paste Meta CAPI Access Token' }}">
                                                @if($pixel->hasAccessToken())
                                                    <div class="form-check mt-1">
                                                        <input type="checkbox" name="clear_access_token" value="1" class="form-check-input" id="clearToken{{ $pixel->id }}">
                                                        <label class="form-check-label small text-danger" for="clearToken{{ $pixel->id }}">Remove saved Access Token</label>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Test Event Code</label>
                                                <input type="text" name="test_event_code" class="form-control" value="{{ $pixel->test_event_code }}" placeholder="e.g. TEST12345">
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check form-switch mt-2">
                                                    <input type="checkbox" name="enable_pixel" value="1" class="form-check-input" id="ep{{ $pixel->id }}" {{ $pixel->enable_pixel ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-semibold" for="ep{{ $pixel->id }}">Enable Pixel</label>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check form-switch mt-2">
                                                    <input type="checkbox" name="enable_advanced_matching" value="1" class="form-check-input" id="eam{{ $pixel->id }}" {{ $pixel->enable_advanced_matching ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-semibold" for="eam{{ $pixel->id }}">Advanced Matching</label>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check form-switch mt-2">
                                                    <input type="checkbox" name="enable_capi" value="1" class="form-check-input" id="ecapi{{ $pixel->id }}" {{ $pixel->enable_capi ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-semibold" for="ecapi{{ $pixel->id }}">Enable Conversions API</label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="active" {{ $pixel->status === 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ $pixel->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Notes (optional)</label>
                                                <input type="text" name="notes" class="form-control" value="{{ $pixel->notes }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary rounded-3 px-4">Update Pixel</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            No Meta Pixels added yet. Click <strong>Add New Pixel</strong> to configure your first Meta Pixel ID.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Pixel Modal -->
<div class="modal fade" id="addPixelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('admin.facebook-content.pixels.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-brands fa-meta text-primary me-2"></i> Add Meta Pixel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pixel Name <span class="text-danger">*</span></label>
                            <input type="text" name="pixel_name" class="form-control" placeholder="e.g. Chinchins Main Pixel" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pixel ID <span class="text-danger">*</span></label>
                            <input type="text" name="pixel_id" class="form-control" placeholder="e.g. 123456789012345" pattern="[0-9]{8,25}" required>
                            <div class="form-text">Numeric Pixel ID from Meta Events Manager.</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Access Token (CAPI - Encrypted)</label>
                            <input type="password" name="access_token" class="form-control" autocomplete="new-password" placeholder="Optional — required only if Enable Conversions API is ON">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Test Event Code</label>
                            <input type="text" name="test_event_code" class="form-control" placeholder="TEST12345">
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="enable_pixel" value="1" class="form-check-input" id="addEp" checked>
                                <label class="form-check-label fw-semibold" for="addEp">Enable Pixel</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="enable_advanced_matching" value="1" class="form-check-input" id="addEam" checked>
                                <label class="form-check-label fw-semibold" for="addEam">Advanced Matching</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="enable_capi" value="1" class="form-check-input" id="addEcapi">
                                <label class="form-check-label fw-semibold" for="addEcapi">Enable Conversions API</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Notes (optional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="e.g. Bangladesh Video Ads Account">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Save & Activate Pixel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
