@extends('layouts.admin')

@section('title', 'All Buttons — Custom App Icons (Live AJAX)')

@section('content')
<div class="container-fluid py-3">
    <div id="allBtnToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px;"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-0">🎛️ All Buttons — Custom App Icons (Real-Time AJAX)</h4>
            <div class="text-muted small">Upload custom PNG/WebP/SVG/GIF icons one by one for Bottom Navigation Bar &amp; 1-to-1 Video Call / Live Stream buttons. Updates live in Flutter without reload — Reset anytime to restore defaults.</div>
        </div>
        <button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-semibold" onclick="resetAllButtons()">
            ♻️ Reset All Buttons to Default
        </button>
    </div>

    @php
        $groups = collect($defs)->groupBy('group', true);
    @endphp

    @foreach($groups as $groupName => $items)
        <div class="mb-4">
            <h5 class="fw-bold mb-3 text-dark">{{ $groupName }}</h5>
            <div class="row g-3">
                @foreach($items as $key => $meta)
                    @php $url = $icons[$key] ?? null; @endphp
                    <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="fw-bold text-dark small">{{ $meta['label'] }}</div>
                                    <code style="font-size: 10.5px;">{{ $key }}</code>
                                </div>
                                <span id="btn-badge-{{ $key }}" class="badge rounded-pill {{ $url ? 'bg-success' : 'bg-secondary' }}" style="font-size: 10px;">
                                    {{ $url ? 'Custom' : 'Default' }}
                                </span>
                            </div>

                            <div class="rounded-3 d-flex align-items-center justify-content-center mb-3" style="height: 88px; background: #161224; border: 1px dashed rgba(255,255,255,0.18);">
                                <img id="btn-preview-{{ $key }}" src="{{ $url ?? '' }}" class="{{ $url ? '' : 'd-none' }}" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                                <span id="btn-default-{{ $key }}" class="{{ $url ? 'd-none' : '' }}" style="font-size: 30px;">{{ $meta['default_icon'] }}</span>
                            </div>

                            <div class="d-flex gap-2 mt-auto">
                                <input type="file" id="btn-file-{{ $key }}" class="d-none" accept="image/*,.svg" onchange="uploadButtonIcon('{{ $key }}', this)">
                                <button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill fw-semibold" onclick="document.getElementById('btn-file-{{ $key }}').click()">
                                    📤 Upload
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold" onclick="resetSingleButton('{{ $key }}')">
                                    ♻️ Reset
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
function showBtnToast(msg, ok = true) {
    const t = document.getElementById('allBtnToast');
    t.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger') + ' rounded-3 shadow-sm position-fixed';
    t.textContent = msg;
    t.classList.remove('d-none');
    setTimeout(() => t.classList.add('d-none'), 3500);
}

async function uploadButtonIcon(key, inputEl) {
    if (!inputEl.files || !inputEl.files[0]) return;
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('button_key', key);
    fd.append('image', inputEl.files[0]);

    try {
        const res = await fetch('{{ route("admin.all-buttons.upload") }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Upload failed');

        const img = document.getElementById('btn-preview-' + key);
        const def = document.getElementById('btn-default-' + key);
        const badge = document.getElementById('btn-badge-' + key);
        if (img && data.image_url) {
            img.src = data.image_url + '?_t=' + Date.now();
            img.classList.remove('d-none');
        }
        if (def) def.classList.add('d-none');
        if (badge) {
            badge.className = 'badge rounded-pill bg-success';
            badge.textContent = 'Custom';
        }
        inputEl.value = '';
        showBtnToast('⚡ ' + data.message);
    } catch (err) {
        showBtnToast(err.message || 'Upload error', false);
    }
}

async function resetSingleButton(key) {
    try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        const res = await fetch(`/admin/all-buttons/${key}/reset`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Reset failed');

        const img = document.getElementById('btn-preview-' + key);
        const def = document.getElementById('btn-default-' + key);
        const badge = document.getElementById('btn-badge-' + key);
        if (img) { img.src = ''; img.classList.add('d-none'); }
        if (def) def.classList.remove('d-none');
        if (badge) {
            badge.className = 'badge rounded-pill bg-secondary';
            badge.textContent = 'Default';
        }
        showBtnToast('♻️ ' + data.message);
    } catch (err) {
        showBtnToast(err.message || 'Reset error', false);
    }
}

async function resetAllButtons() {
    if (!confirm('Reset ALL custom button icons back to default?')) return;
    try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        const res = await fetch('{{ route("admin.all-buttons.reset-all") }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Reset failed');
        showBtnToast(data.message);
        setTimeout(() => window.location.reload(), 500);
    } catch (err) {
        showBtnToast(err.message || 'Reset error', false);
    }
}
</script>
@endpush
