@extends('layouts.admin')

@section('title', 'Reactions')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Reactions</h1>
            <p class="text-muted small mb-0">Manage live stream & chat reaction stickers shown to users across the app.</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddReactionModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Reaction
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL REACTIONS</div>
                <div class="fw-bolder fs-2">{{ $totalReactions }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE REACTIONS</div>
                <div class="fw-bolder fs-2 text-success">{{ $activeReactions }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #f8fafc, #ffffff);">
                <div class="text-muted small fw-semibold">INACTIVE REACTIONS</div>
                <div class="fw-bolder fs-2 text-secondary">{{ $inactiveReactions }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <h6 class="fw-bold mb-0">Reaction Library</h6>
                <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $reactions->total() }} reactions</span>
            </div>

            <div class="row g-3">
                @forelse($reactions as $r)
                    @php
                        $rEdit = ['id' => $r->id, 'name' => $r->name];
                    @endphp
                    <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                        <div class="card border rounded-4 overflow-hidden h-100">
                            <div class="position-relative d-flex align-items-center justify-content-center p-4" style="height: 140px; background: linear-gradient(135deg, #e0f2fe, #fce7f3);">
                                <span class="badge rounded-pill position-absolute top-0 end-0 m-2 {{ $r->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $r->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($r->full_image_url)
                                    @if(($r->format ?? '') === 'video' || preg_match('/\.(mp4|webm|mov)$/i', $r->full_image_url))
                                        <video src="{{ $r->full_image_url }}" autoplay loop muted playsinline style="max-width: 96px; max-height: 96px; object-fit: contain; border-radius: 10px;"></video>
                                    @else
                                        <img src="{{ $r->full_image_url }}" alt="{{ $r->name }}" style="max-width: 84px; max-height: 84px; object-fit: contain;">
                                    @endif
                                @endif
                            </div>
                            <div class="card-body text-center p-3">
                                <div class="fw-bold mb-1">{{ $r->name }}</div>
                                <small class="text-muted d-block mb-3">Created {{ $r->created_at?->format('d/m/Y, h:i A') }}</small>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <form action="{{ route('admin.reactions.toggle', $r->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill {{ $r->is_active ? 'bg-danger' : 'bg-secondary' }}">{{ $r->is_active ? 'Active' : 'Off' }}</span>
                                        </button>
                                    </form>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditReactionModal(@json($rEdit))'><i class="fa-solid fa-pen"></i></button>
                                        <form action="{{ route('admin.reactions.destroy', $r->id) }}" method="POST" onsubmit="return confirm('Delete reaction?');">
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
                    <div class="col-12 text-center py-5 text-muted">No reactions added yet. Click "Add Reaction" to upload stickers/GIFs.</div>
                @endforelse
            </div>

            <div class="d-flex justify-content-end mt-3">{{ $reactions->links() }}</div>
        </div>
    </div>
</div>

<!-- Add/Edit Reaction Modal -->
<div class="modal fade" id="reactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="reactionForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="reactionMethod" value="POST">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="reactionModalTitle">Add Reaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reaction Name</label>
                        <input type="text" name="name" id="reactionNameInput" class="form-control" placeholder="e.g. Like, Love, Haha, Angry" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Reaction Video / Image / SVG / GIF / SVGA</label>
                        <input type="file" name="image_file" id="reactionFileInput" class="form-control" accept="image/*,video/mp4,video/webm,.svg,.svga" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Reaction</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let reactModal = null;
function openAddReactionModal() {
    const f = document.getElementById('reactionForm');
    f.action = "{{ route('admin.reactions.store') }}";
    document.getElementById('reactionMethod').value = 'POST';
    document.getElementById('reactionModalTitle').textContent = 'Add Reaction';
    document.getElementById('reactionFileInput').required = true;
    f.reset();
    reactModal = reactModal || new bootstrap.Modal(document.getElementById('reactionModal'));
    reactModal.show();
}
function openEditReactionModal(r) {
    const f = document.getElementById('reactionForm');
    f.action = "{{ url('admin/reactions') }}/" + r.id;
    document.getElementById('reactionMethod').value = 'PUT';
    document.getElementById('reactionModalTitle').textContent = 'Edit Reaction';
    document.getElementById('reactionFileInput').required = false;
    document.getElementById('reactionNameInput').value = r.name;
    reactModal = reactModal || new bootstrap.Modal(document.getElementById('reactionModal'));
    reactModal.show();
}
</script>
@endpush
