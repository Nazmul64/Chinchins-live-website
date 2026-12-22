@extends('layouts.admin')

@section('title', 'Report Reasons')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Report reasons</h1>
            <p class="text-muted small mb-0">Manage predefined options shown to users when reporting accounts, posts, shorts, or comments</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddReasonModal()">
            <i class="fa-solid fa-plus me-1"></i> Add reason
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4"><div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);"><div class="text-muted small fw-semibold">TOTAL REPORT REASONS</div><div class="fw-bolder fs-2">{{ $totalReasons }}</div></div></div>
        <div class="col-12 col-md-4"><div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);"><div class="text-muted small fw-semibold">ACTIVE REPORT REASONS</div><div class="fw-bolder fs-2 text-success">{{ $activeReasons }}</div></div></div>
        <div class="col-12 col-md-4"><div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);"><div class="text-muted small fw-semibold">INACTIVE REPORT REASONS</div><div class="fw-bolder fs-2 text-secondary">{{ $inactiveReasons }}</div></div></div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h6 class="fw-bold mb-3">Report reasons <span class="badge bg-danger-subtle text-danger">{{ $reasons->total() }}</span></h6>
            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse($reasons as $r)
                            @php $rEdit = ['id' => $r->id, 'title' => $r->title]; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $r->title }}</td>
                                <td>
                                    <form action="{{ route('admin.report-reasons.toggle', $r->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $r->is_active ? 'bg-danger' : 'bg-secondary' }}">{{ $r->is_active ? 'Active' : 'Off' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-1" onclick='openEditReasonModal(@json($rEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.report-reasons.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete reason?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted">No report reasons added.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $reasons->links() }}
        </div>
    </div>
</div>

<!-- Add / Edit Reason Modal -->
<div class="modal fade" id="reasonModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="reasonForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="reasonMethod" value="POST">
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="reasonModalTitle">Add Report Reason</h5>
                        <small class="text-muted">Define a report reason for user, post, short, and comment reports.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold">Reason Title *</label>
                    <input type="text" name="title" id="reasonTitleInput" class="form-control" placeholder="e.g. Inappropriate Content, Spam, Harassment" required>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Reason</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let rsModal = null;
function openAddReasonModal() {
    const f = document.getElementById('reasonForm');
    f.action = "{{ route('admin.report-reasons.store') }}";
    document.getElementById('reasonMethod').value = 'POST';
    document.getElementById('reasonModalTitle').textContent = 'Add Report Reason';
    f.reset();
    rsModal = rsModal || new bootstrap.Modal(document.getElementById('reasonModal'));
    rsModal.show();
}
function openEditReasonModal(r) {
    const f = document.getElementById('reasonForm');
    f.action = "{{ url('admin/report-reasons') }}/" + r.id;
    document.getElementById('reasonMethod').value = 'PUT';
    document.getElementById('reasonModalTitle').textContent = 'Edit Report Reason';
    document.getElementById('reasonTitleInput').value = r.title;
    rsModal = rsModal || new bootstrap.Modal(document.getElementById('reasonModal'));
    rsModal.show();
}
</script>
@endpush
