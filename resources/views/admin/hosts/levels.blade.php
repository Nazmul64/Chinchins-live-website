@extends('layouts.admin')

@section('title', 'Host Level')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Host Level</h1>
            <p class="text-muted small mb-0">Manage host achievement levels, coin requirements, and live duration targets</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddHostLevelModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Host Level
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL HOST LEVELS</div>
                <div class="fw-bolder fs-2">{{ $totalLevels }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE HOST LEVELS</div>
                <div class="fw-bolder fs-2 text-success">{{ $activeLevels }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #f8fafc, #ffffff);">
                <div class="text-muted small fw-semibold">INACTIVE HOST LEVELS</div>
                <div class="fw-bolder fs-2 text-secondary">{{ $inactiveLevels }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Host Level Library</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $levels->total() }} levels</span>
                </div>
                <form action="{{ route('admin.host-levels.index') }}" method="GET" class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search host levels..." value="{{ $search }}">
                </form>
            </div>

            <div class="row g-3">
                @forelse($levels as $lvl)
                    @php
                        $lEdit = [
                            'id' => $lvl->id,
                            'title' => $lvl->title,
                            'description' => $lvl->description,
                            'required_coins' => $lvl->required_coins,
                            'required_stream_minutes' => $lvl->required_stream_minutes,
                        ];
                    @endphp
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card border rounded-4 h-100 overflow-hidden shadow-sm">
                            <div class="position-relative d-flex align-items-center justify-content-center p-4" style="height: 130px; background: linear-gradient(135deg, {{ $lvl->badge_color }}22, #ffffff);">
                                <form action="{{ route('admin.host-levels.toggle', $lvl->id) }}" method="POST" class="position-absolute top-0 end-0 m-2">
                                    @csrf
                                    <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                        <span class="badge rounded-pill {{ $lvl->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $lvl->is_active ? 'Active' : 'Off' }}</span>
                                    </button>
                                </form>
                                @if($lvl->badge_icon_url)
                                    <img src="{{ $lvl->badge_icon_url }}" alt="" style="width: 72px; height: 72px; object-fit: contain;">
                                @else
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bolder fs-2 shadow" style="width: 72px; height: 72px; background: {{ $lvl->badge_color ?: '#10b981' }};">
                                        {{ $lvl->level_number }}
                                    </div>
                                @endif
                            </div>
                            <div class="card-body text-center p-3 d-flex flex-column">
                                <h6 class="fw-bold mb-1">{{ $lvl->title }}</h6>
                                <p class="text-muted small mb-3" style="font-size: 12px;">{{ Str::limit($lvl->description, 95) }}</p>

                                <div class="row g-2 mb-3 mt-auto">
                                    <div class="col-6">
                                        <div class="p-2 border rounded-3 bg-light">
                                            <div class="fw-bold text-danger small">{{ number_format($lvl->required_coins) }}</div>
                                            <div class="text-muted" style="font-size: 10px;">Required coins</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 border rounded-3 bg-light">
                                            <div class="fw-bold text-primary small">{{ $lvl->formatted_duration }}</div>
                                            <div class="text-muted" style="font-size: 10px;">Live duration</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <small class="text-muted" style="font-size: 11px;">Created {{ $lvl->created_at?->format('d/m/Y') }}</small>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditHostLevelModal(@json($lEdit))'><i class="fa-solid fa-pen"></i></button>
                                        <form action="{{ route('admin.host-levels.destroy', $lvl->id) }}" method="POST" onsubmit="return confirm('Delete host level?');">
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
                    <div class="col-12 text-center py-5 text-muted">No host levels configured yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Create / Edit Host Level Modal -->
<div class="modal fade" id="hostLevelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="hostLevelForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="hlMethod" value="POST">
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="hlTitle">Create Host Level</h5>
                        <small class="text-muted">Configure required milestone criteria and tier badge for hosts.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Level Title *</label>
                        <input type="text" name="title" id="hlTitleInput" class="form-control" placeholder="e.g. Diamond Host, LEVEL 6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Level Description &amp; Perks</label>
                        <textarea name="description" id="hlDescInput" class="form-control" rows="2" placeholder="Describe host benefits and milestones..."></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Required Coins Milestone *</label>
                            <input type="number" name="required_coins" id="hlCoinsInput" class="form-control" placeholder="50000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Required Stream Time (Minutes) *</label>
                            <input type="number" name="required_stream_minutes" id="hlMinsInput" class="form-control" placeholder="300" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Level Badge Icon (PNG/SVG)</label>
                        <input type="file" name="badge_file" class="form-control form-control-sm" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Level</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let hlModal = null;
function openAddHostLevelModal() {
    const f = document.getElementById('hostLevelForm');
    f.action = "{{ route('admin.host-levels.store') }}";
    document.getElementById('hlMethod').value = 'POST';
    document.getElementById('hlTitle').textContent = 'Create Host Level';
    f.reset();
    hlModal = hlModal || new bootstrap.Modal(document.getElementById('hostLevelModal'));
    hlModal.show();
}
function openEditHostLevelModal(l) {
    const f = document.getElementById('hostLevelForm');
    f.action = "{{ url('admin/host-levels') }}/" + l.id;
    document.getElementById('hlMethod').value = 'PUT';
    document.getElementById('hlTitle').textContent = 'Edit Host Level';
    document.getElementById('hlTitleInput').value = l.title;
    document.getElementById('hlDescInput').value = l.description || '';
    document.getElementById('hlCoinsInput').value = l.required_coins;
    document.getElementById('hlMinsInput').value = l.required_stream_minutes;
    hlModal = hlModal || new bootstrap.Modal(document.getElementById('hostLevelModal'));
    hlModal.show();
}
</script>
@endpush
