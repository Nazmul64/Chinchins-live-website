@extends('layouts.admin')

@section('title', 'Edit Relationship Goal — ' . $goal->title)

@section('content')
<div class="container-fluid py-3">
    <div id="editGoalToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px;"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">💖 Edit Relationship Goal: {{ $goal->icon }} {{ $goal->title }}</h4>
            <div class="text-muted small">Upload Center Animation Video/Image (between avatars) &amp; Gift Box Video/Image — updates live in Flutter via AJAX without reload.</div>
        </div>
        <a href="{{ route('admin.relationship-goals.index') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold">
            ← Back to Relationship Goals
        </a>
    </div>

    <form id="editRelationshipGoalForm" method="POST" action="{{ route('admin.relationship-goals.update', $goal->id) }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4 p-4">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Emoji / Icon</label>
                <input type="text" name="icon" value="{{ $goal->icon }}" class="form-control form-control-lg text-center" maxlength="32" required>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold small">Title</label>
                <input type="text" name="title" value="{{ $goal->title }}" class="form-control form-control-lg" maxlength="120" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Invite Coin Cost (💎)</label>
                <input type="number" name="coin_cost" value="{{ (int) ($goal->coin_cost ?? 5000) }}" class="form-control form-control-lg" min="0" required>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Sort Order</label>
                <input type="number" name="sort_order" value="{{ $goal->sort_order }}" class="form-control form-control-lg" min="0">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Gift Name (Optional)</label>
                <input type="text" name="gift_name" value="{{ $goal->gift_name }}" class="form-control" placeholder="e.g. Love Ring / Flower Girl" maxlength="120">
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="isActiveSwitch" name="is_active" value="1" {{ $goal->is_active ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="isActiveSwitch">Active (Visible in App Relationship Popup)</label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold small">Description</label>
                <textarea name="description" class="form-control" rows="2" maxlength="500">{{ $goal->description }}</textarea>
            </div>

            <!-- Media Slot 1: Center Between Two Avatars -->
            <div class="col-md-6">
                <div class="border rounded-4 p-3 h-100 bg-light">
                    <div class="fw-bold mb-1">1. Center Animation Video / Image (Between Two Profile Pictures)</div>
                    <div class="text-muted small mb-3">Sits flush between both avatars in the Relationship popup. Supports MP4, WebM, SVGA, GIF, PNG, WebP.</div>

                    <div id="centerPreviewBox" class="rounded-3 d-flex align-items-center justify-content-center mb-3 overflow-hidden" style="height:150px;background:#1a1426;">
                        @if($goal->center_media_url)
                            @if(($goal->center_media_type ?? 'image') === 'video')
                                <video src="{{ $goal->center_media_url }}" autoplay loop muted playsinline style="max-height:140px;max-width:100%;object-fit:contain;"></video>
                            @else
                                <img src="{{ $goal->center_media_url }}" style="max-height:140px;max-width:100%;object-fit:contain;">
                            @endif
                        @else
                            <span class="text-white-50 small">No center video/image uploaded yet (showing {{ $goal->icon }})</span>
                        @endif
                    </div>

                    <input type="file" name="center_media" id="centerMediaInput" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                </div>
            </div>

            <!-- Media Slot 2: Bottom-Left Gift Card Box -->
            <div class="col-md-6">
                <div class="border rounded-4 p-3 h-100 bg-light">
                    <div class="fw-bold mb-1">2. Gift Card Box Video / Image (Bottom-Left Gift Box)</div>
                    <div class="text-muted small mb-3">Shown inside the white Gift card box at the bottom of the Relationship popup. Supports MP4, WebM, SVGA, GIF, PNG, WebP.</div>

                    <div id="giftPreviewBox" class="rounded-3 d-flex align-items-center justify-content-center mb-3 overflow-hidden" style="height:150px;background:#1a1426;">
                        @if($goal->gift_media_url)
                            @if(($goal->gift_media_type ?? 'image') === 'video')
                                <video src="{{ $goal->gift_media_url }}" autoplay loop muted playsinline style="max-height:140px;max-width:100%;object-fit:contain;"></video>
                            @else
                                <img src="{{ $goal->gift_media_url }}" style="max-height:140px;max-width:100%;object-fit:contain;">
                            @endif
                        @else
                            <span class="text-white-50 small">No gift box video/image uploaded yet (showing {{ $goal->icon }})</span>
                        @endif
                    </div>

                    <input type="file" name="gift_media" id="giftMediaInput" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="{{ route('admin.relationship-goals.index') }}" class="btn btn-light rounded-pill px-4 fw-semibold">Cancel</a>
            <button type="submit" id="saveGoalBtn" class="btn btn-success rounded-pill px-5 fw-bold">
                ⚡ Save Changes (Live AJAX Sync)
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('editRelationshipGoalForm');
    const toast = document.getElementById('editGoalToast');
    const saveBtn = document.getElementById('saveGoalBtn');

    function showToast(msg, ok = true) {
        toast.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger') + ' rounded-3 shadow-sm position-fixed';
        toast.textContent = msg;
        toast.classList.remove('d-none');
        setTimeout(() => toast.classList.add('d-none'), 3500);
    }

    function renderMediaPreview(boxEl, url, type) {
        if (!url) return;
        const busted = url + (url.includes('?') ? '&' : '?') + '_t=' + Date.now();
        if (type === 'video' || /\.(mp4|webm|mov)$/i.test(url)) {
            boxEl.innerHTML = `<video src="${busted}" autoplay loop muted playsinline style="max-height:140px;max-width:100%;object-fit:contain;"></video>`;
        } else {
            boxEl.innerHTML = `<img src="${busted}" style="max-height:140px;max-width:100%;object-fit:contain;">`;
        }
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving & Syncing...';
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(form),
            });
            const data = await res.json();
            if (!res.ok || !data.status) {
                throw new Error(data.message || 'Update failed');
            }
            if (data.goal) {
                if (data.goal.center_media_url) {
                    renderMediaPreview(document.getElementById('centerPreviewBox'), data.goal.center_media_url, data.goal.center_media_type);
                }
                if (data.goal.gift_media_url) {
                    renderMediaPreview(document.getElementById('giftPreviewBox'), data.goal.gift_media_url, data.goal.gift_media_type);
                }
            }
            document.getElementById('centerMediaInput').value = '';
            document.getElementById('giftMediaInput').value = '';
            showToast('⚡ ' + (data.message || 'Updated & synced live to app!'));
        } catch (err) {
            showToast(err.message || 'Error updating goal', false);
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = '⚡ Save Changes (Live AJAX Sync)';
        }
    });
});
</script>
@endpush
