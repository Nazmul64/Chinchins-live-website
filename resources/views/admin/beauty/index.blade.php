@extends('layouts.admin')

@section('title', 'Beauty Camera & AR Effects')

@section('content')
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Total Effects</div>
                <div class="fs-3 fw-bold">{{ $stats['total_effects'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Active Effects</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['active_effects'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Premium / VIP</div>
                <div class="fs-3 fw-bold text-warning">{{ $stats['premium_effects'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Presets</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['total_presets'] }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="mb-0 fw-bold">Global Beauty & RTC Settings (Banuba SDK Ready)</h6>
        </div>
        <form method="POST" action="{{ route('admin.beauty.settings') }}" class="card-body px-4">
            @csrf
            <div class="row g-3">
                @foreach([
                    'beauty_camera_enabled' => 'Beauty Camera',
                    'beauty_effects_enabled' => 'Beauty Effects',
                    'beauty_makeup_enabled' => 'Makeup',
                    'beauty_face_reshape_enabled' => 'Face Reshape',
                    'beauty_ar_enabled' => 'AR Masks',
                    'beauty_background_enabled' => 'Backgrounds',
                    'beauty_agora_enabled' => 'Agora Adapter',
                    'beauty_livekit_enabled' => 'LiveKit Adapter',
                ] as $key => $label)
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" {{ ($global[$key] ?? '1') === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small">{{ $label }}</label>
                        </div>
                    </div>
                @endforeach
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Default Smooth (0-100)</label>
                    <input type="number" name="beauty_default_smooth" class="form-control form-control-sm" min="0" max="100" value="{{ $global['beauty_default_smooth'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Default Whitening (0-100)</label>
                    <input type="number" name="beauty_default_whitening" class="form-control form-control-sm" min="0" max="100" value="{{ $global['beauty_default_whitening'] }}">
                </div>
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-4 mt-3 fw-semibold">Save Settings</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">Beauty Effects Catalog</h6>
            <button class="btn btn-sm rounded-pill px-3 text-white fw-semibold" style="background: linear-gradient(90deg, #ec4899, #8b5cf6);" data-bs-toggle="modal" data-bs-target="#addEffectModal">
                + Add Effect
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Name</th>
                        <th>Category</th>
                        <th>Banuba ID</th>
                        <th>Default</th>
                        <th>Access</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($effects as $effect)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $effect->name }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $effect->category?->name }}</span></td>
                            <td><code>{{ $effect->banuba_effect_id }}</code></td>
                            <td>{{ (int) $effect->default_value }}%</td>
                            <td>
                                @if($effect->is_premium)
                                    <span class="badge bg-warning text-dark">VIP/SVIP</span>
                                @else
                                    <span class="badge bg-success-subtle text-success">FREE</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.beauty.effects.toggle', $effect->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-xs rounded-pill px-3 {{ $effect->status ? 'btn-success' : 'btn-secondary' }}">
                                        {{ $effect->status ? 'Active' : 'Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-end pe-4">
                                <form method="POST" action="{{ route('admin.beauty.effects.delete', $effect->id) }}" onsubmit="return confirm('Delete this effect?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addEffectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.beauty.effects.store') }}" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Beauty Effect</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category_id" class="form-select" required>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Effect Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Banuba Effect ID</label>
                    <input type="text" name="banuba_effect_id" class="form-control" placeholder="e.g. beauty.skin_smooth">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Type</label>
                        <input type="text" name="effect_type" class="form-control" value="beauty" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Default (0-100)</label>
                        <input type="number" name="default_value" class="form-control" value="0" min="0" max="100">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_premium" value="1">
                    <label class="form-check-label small fw-semibold">Premium (VIP / SVIP)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Create</button>
            </div>
        </form>
    </div>
</div>
@endsection
