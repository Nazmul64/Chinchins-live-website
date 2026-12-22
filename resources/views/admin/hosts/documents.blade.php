@extends('layouts.admin')

@section('title', 'Host Documents')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Host Documents</h1>
            <p class="text-muted small mb-0">Manage documents required for verifying user host accounts</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddDocModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Host Document
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL HOST DOCUMENTS</div>
                <div class="fw-bolder fs-2">{{ $totalDocs }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE HOST DOCUMENTS</div>
                <div class="fw-bolder fs-2 text-success">{{ $activeDocs }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">INACTIVE HOST DOCUMENTS</div>
                <div class="fw-bolder fs-2 text-secondary">{{ $inactiveDocs }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Required Document Types</h6>
                <form action="{{ route('admin.host-documents.index') }}" method="GET" class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Name" value="{{ $search }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Name</th>
                            <th>Created At</th>
                            <th>Updated At</th>
                            <th>Active</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $doc)
                            @php $dEdit = ['id' => $doc->id, 'name' => $doc->name]; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $doc->name }}</td>
                                <td class="text-muted">{{ $doc->created_at?->format('d/m/Y, h:i:s A') }}</td>
                                <td class="text-muted">{{ $doc->updated_at?->format('d/m/Y, h:i:s A') }}</td>
                                <td>
                                    <form action="{{ route('admin.host-documents.toggle', $doc->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $doc->is_active ? 'bg-danger' : 'bg-secondary' }}">{{ $doc->is_active ? 'Active' : 'Inactive' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-1" onclick='openEditDocModal(@json($dEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.host-documents.destroy', $doc->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete document type?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No host documents defined yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $documents->links() }}
        </div>
    </div>
</div>

<!-- Add / Edit Host Document Modal -->
<div class="modal fade" id="docModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="docForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="docMethod" value="POST">
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="docModalTitle">Add Host Document</h5>
                        <small class="text-muted">Specify document requirements that hosts must upload for verification.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="text-muted small fw-semibold mb-2">SUGGESTED DOCUMENT TYPES</div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach(['Government Issued ID', 'Passport', 'Driving License', 'National Identity Card', 'Residence Permit', 'Agency Contract'] as $sugg)
                                <button type="button" class="btn btn-sm btn-light rounded-pill px-2 py-1 border" style="font-size: 11px;" onclick="document.getElementById('docNameInput').value='{{ $sugg }}'">{{ $sugg }}</button>
                            @endforeach
                        </div>
                    </div>
                    <label class="form-label small fw-semibold">Document Requirement Name *</label>
                    <input type="text" name="name" id="docNameInput" class="form-control" placeholder="e.g. Government Issued National ID" required>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">+ Add Document</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let docModal = null;
function openAddDocModal() {
    const f = document.getElementById('docForm');
    f.action = "{{ route('admin.host-documents.store') }}";
    document.getElementById('docMethod').value = 'POST';
    document.getElementById('docModalTitle').textContent = 'Add Host Document';
    f.reset();
    docModal = docModal || new bootstrap.Modal(document.getElementById('docModal'));
    docModal.show();
}
function openEditDocModal(d) {
    const f = document.getElementById('docForm');
    f.action = "{{ url('admin/host-documents') }}/" + d.id;
    document.getElementById('docMethod').value = 'PUT';
    document.getElementById('docModalTitle').textContent = 'Edit Host Document';
    document.getElementById('docNameInput').value = d.name;
    docModal = docModal || new bootstrap.Modal(document.getElementById('docModal'));
    docModal.show();
}
</script>
@endpush
