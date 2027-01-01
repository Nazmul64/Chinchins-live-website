@extends('layouts.admin')

@section('title', 'Relationship Goals')

@section('content')
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark">Relationship Goals</h5>
            <button type="button" class="btn rounded-pill px-4 fw-semibold text-white" style="background: linear-gradient(90deg, #ff3b1f, #ff5722);" data-bs-toggle="modal" data-bs-target="#addGoalModal">
                Add Relationship Goal
            </button>
        </div>

        <div class="card-body px-4 py-3">
            <form method="GET" action="{{ route('admin.relationship-goals.index') }}" class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Show</span>
                    <select name="per_page" class="form-select form-select-sm rounded-pill px-3" style="width: auto;" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}" {{ $perPage == $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                    <span class="text-muted small">entries</span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label class="text-muted small mb-0">Search:</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search goals..." style="min-width: 210px;">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 py-3 fw-semibold text-dark">Info</th>
                            <th class="text-end pe-3 py-3 fw-semibold text-dark" style="width: 190px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($goals as $goal)
                            <tr>
                                <td class="ps-3 py-3">
                                    <div class="fw-semibold text-dark mb-1" style="font-size: 15px;">
                                        <span class="me-1">{{ $goal->icon }}</span>{{ $goal->title }}
                                        <span class="badge bg-warning text-dark ms-2">💎 {{ number_format((int) ($goal->coin_cost ?? 5000)) }} Coins</span>
                                        @if(!empty($goal->gift_name))
                                            <span class="badge bg-info bg-opacity-10 text-primary ms-1">🎁 {{ $goal->gift_name }}</span>
                                        @endif
                                        @if(!$goal->is_active)
                                            <span class="badge bg-secondary ms-2">Hidden</span>
                                        @endif
                                    </div>
                                    <div class="text-muted small">{{ $goal->description }}</div>
                                </td>
                                <td class="text-end pe-3 py-3">
                                    <div class="d-inline-flex gap-2">
                                        <button type="button"
                                            class="btn btn-sm rounded-pill px-3 fw-semibold text-white"
                                            style="background-color: #4cc964;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editGoalModal{{ $goal->id }}">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.relationship-goals.destroy', $goal->id) }}" onsubmit="return confirm('Delete this relationship goal?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm rounded-pill px-3 fw-semibold text-white" style="background-color: #ff4d4f;">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editGoalModal{{ $goal->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form method="POST" action="{{ route('admin.relationship-goals.update', $goal->id) }}" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow js-ajax-goal-form">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-bottom">
                                            <h6 class="modal-title fw-bold">Edit Relationship Goal</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Emoji / Icon</label>
                                                <input type="text" name="icon" value="{{ $goal->icon }}" class="form-control" maxlength="32" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Title</label>
                                                <input type="text" name="title" value="{{ $goal->title }}" class="form-control" maxlength="120" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Description</label>
                                                <textarea name="description" class="form-control" rows="3" maxlength="500">{{ $goal->description }}</textarea>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold small">Invite Coin Cost (💎)</label>
                                                    <input type="number" name="coin_cost" value="{{ (int) ($goal->coin_cost ?? 5000) }}" class="form-control" min="0" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold small">Gift Name (Optional)</label>
                                                    <input type="text" name="gift_name" value="{{ $goal->gift_name }}" class="form-control" placeholder="e.g. Flower Girl" maxlength="120">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Center Animation Video / Image (Between Avatars)</label>
                                                <input type="file" name="center_media" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                                                @if($goal->center_media_url)
                                                    <div class="small text-success mt-1">✓ Current Center {{ strtoupper($goal->center_media_type ?? 'image') }} uploaded</div>
                                                @endif
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Gift Card Box Video / Image (Bottom-Left Gift Box)</label>
                                                <input type="file" name="gift_media" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                                                @if($goal->gift_media_url)
                                                    <div class="small text-success mt-1">✓ Current Gift {{ strtoupper($goal->gift_media_type ?? 'image') }} uploaded</div>
                                                @endif
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold small">Sort Order</label>
                                                    <input type="number" name="sort_order" value="{{ $goal->sort_order }}" class="form-control" min="0">
                                                </div>
                                                <div class="col-6 d-flex align-items-end">
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $goal->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold">Active</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success rounded-pill px-4 fw-semibold">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center py-5 text-muted">No relationship goals found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2">
                <div class="text-muted small">
                    Showing {{ $goals->firstItem() ?? 0 }} to {{ $goals->lastItem() ?? 0 }} of {{ $goals->total() }} entries
                </div>
                <div>
                    {{ $goals->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addGoalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.relationship-goals.store') }}" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow js-ajax-goal-form">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">Add Relationship Goal</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Emoji / Icon</label>
                    <input type="text" name="icon" value="❤️" class="form-control" maxlength="32" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Serious Relationship" maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Short description..." maxlength="500"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Invite Coin Cost (💎)</label>
                        <input type="number" name="coin_cost" value="5000" class="form-control" min="0" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Gift Name (Optional)</label>
                        <input type="text" name="gift_name" class="form-control" placeholder="e.g. Flower Girl" maxlength="120">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Center Animation Video / Image (Between Avatars)</label>
                    <input type="file" name="center_media" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Gift Card Box Video / Image (Bottom-Left Gift Box)</label>
                    <input type="file" name="gift_media" class="form-control" accept="image/*,video/mp4,video/webm,.svga,.json">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                    <label class="form-check-label small fw-semibold">Active</label>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn rounded-pill px-4 fw-semibold text-white" style="background: linear-gradient(90deg, #ff3b1f, #ff5722);">Create Goal</button>
            </div>
        </form>
    </div>
</div>
<div id="relGoalAjaxToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:280px;"></div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toast = document.getElementById('relGoalAjaxToast');
    function showToast(msg, ok = true) {
        if (!toast) return;
        toast.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger') + ' rounded-3 shadow-sm position-fixed';
        toast.textContent = msg;
        toast.classList.remove('d-none');
        setTimeout(() => toast.classList.add('d-none'), 3500);
    }

    document.querySelectorAll('.js-ajax-goal-form').forEach(function (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const origText = btn ? btn.textContent : '';
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok || !data.status) {
                    throw new Error(data.message || 'Save failed');
                }
                showToast('⚡ ' + (data.message || 'Saved & synced live to app!'));
                const modalEl = form.closest('.modal');
                if (modalEl && window.bootstrap) {
                    const inst = bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                }
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                showToast(err.message || 'Error saving goal', false);
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = origText; }
            }
        });
    });
});
</script>
@endpush
