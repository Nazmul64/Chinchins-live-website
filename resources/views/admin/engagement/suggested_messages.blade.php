@extends('layouts.admin')

@section('title', 'Suggested Messages')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Suggested Messages</h1>
            <p class="text-muted small mb-0">Manage pre-defined quick message suggestions shown in live chat and video calls.</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddMsgModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Suggestion
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL SUGGESTED MESSAGES</div>
                <div class="fw-bolder fs-2">{{ $totalMessages }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE SUGGESTED MESSAGES</div>
                <div class="fw-bolder fs-2 text-success">{{ $activeMessages }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">INACTIVE SUGGESTED MESSAGES</div>
                <div class="fw-bolder fs-2 text-secondary">{{ $inactiveMessages }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Suggested Messages</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $messages->total() }}</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th>Message Text</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($messages as $m)
                            @php $mEdit = ['id' => $m->id, 'message_text' => $m->message_text]; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $m->message_text }}</td>
                                <td>
                                    <form action="{{ route('admin.suggested-messages.toggle', $m->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $m->is_active ? 'bg-danger' : 'bg-secondary' }}">
                                                {{ $m->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-1" onclick='openEditMsgModal(@json($mEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.suggested-messages.destroy', $m->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this message?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted">No suggested messages yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $messages->links() }}</div>
        </div>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="msgModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="msgForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="msgMethod" value="POST">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="msgModalTitle">Add Suggested Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold">Suggested Message Text *</label>
                    <input type="text" name="message_text" id="msgTextInput" class="form-control" placeholder="e.g. Hello, how are you today?" required>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Message</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let msgModal = null;
function openAddMsgModal() {
    const f = document.getElementById('msgForm');
    f.action = "{{ route('admin.suggested-messages.store') }}";
    document.getElementById('msgMethod').value = 'POST';
    document.getElementById('msgModalTitle').textContent = 'Add Suggested Message';
    f.reset();
    msgModal = msgModal || new bootstrap.Modal(document.getElementById('msgModal'));
    msgModal.show();
}
function openEditMsgModal(m) {
    const f = document.getElementById('msgForm');
    f.action = "{{ url('admin/suggested-messages') }}/" + m.id;
    document.getElementById('msgMethod').value = 'PUT';
    document.getElementById('msgModalTitle').textContent = 'Edit Suggested Message';
    document.getElementById('msgTextInput').value = m.message_text;
    msgModal = msgModal || new bootstrap.Modal(document.getElementById('msgModal'));
    msgModal.show();
}
</script>
@endpush
