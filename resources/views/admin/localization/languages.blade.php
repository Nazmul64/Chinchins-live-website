@extends('layouts.admin')

@section('title', 'App Language')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">App language</h1>
            <p class="text-muted small mb-0">Manage application languages shown during registration and in app settings</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddLangModal()">
            <i class="fa-solid fa-plus me-1"></i> Add language
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL LANGUAGES</div>
                <div class="fw-bolder fs-2">{{ $totalLanguages }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">ACTIVE LANGUAGES</div>
                <div class="fw-bolder fs-2 text-success">{{ $activeLanguages }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">INACTIVE LANGUAGES</div>
                <div class="fw-bolder fs-2 text-secondary">{{ $inactiveLanguages }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.app-languages.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Code, Title, Localized Title..." value="{{ $search }}">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Sr. No</th>
                            <th>Icon</th>
                            <th>Title</th>
                            <th>Code</th>
                            <th>Localized Title</th>
                            <th>Created At</th>
                            <th>Active</th>
                            <th>Default</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($languages as $idx => $lang)
                            @php
                                $lEdit = [
                                    'id' => $lang->id,
                                    'title' => $lang->title,
                                    'localized_title' => $lang->localized_title,
                                    'code' => $lang->code,
                                ];
                            @endphp
                            <tr>
                                <td>{{ $languages->firstItem() + $idx }}</td>
                                <td>
                                    @if($lang->flag_icon_url)
                                        <img src="{{ $lang->flag_icon_url }}" alt="" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;">
                                    @else
                                        <span class="badge rounded-circle bg-primary-subtle text-primary p-2">{{ $lang->code }}</span>
                                    @endif
                                </td>
                                <td class="fw-bold">{{ $lang->title }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $lang->code }}</span></td>
                                <td>{{ $lang->localized_title }}</td>
                                <td class="text-muted text-nowrap">{{ $lang->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td>
                                    <form action="{{ route('admin.app-languages.toggle', $lang->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $lang->is_active ? 'bg-danger' : 'bg-secondary' }}">{{ $lang->is_active ? 'Active' : 'Off' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form action="{{ route('admin.app-languages.default', $lang->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $lang->is_default ? 'bg-success' : 'bg-light text-muted border' }}">{{ $lang->is_default ? 'Default' : 'Set' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-1" onclick='openEditLangModal(@json($lEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.app-languages.destroy', $lang->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete language?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-4 text-muted">No languages configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $languages->links() }}</div>
        </div>
    </div>
</div>

<!-- Add / Edit Language Modal -->
<div class="modal fade" id="langModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="langForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="langMethod" value="POST">
                <div class="modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="langModalTitle">Add App Language</h5>
                        <small class="text-muted">Register international application languages and translation locales.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Language Title (English) *</label>
                        <input type="text" name="title" id="langTitleInput" class="form-control" placeholder="e.g. Spanish, Bengali, French" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Native / Localized Title *</label>
                            <input type="text" name="localized_title" id="langLocInput" class="form-control" placeholder="e.g. Español, বাংলা" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Locale Code *</label>
                            <input type="text" name="code" id="langCodeInput" class="form-control" placeholder="e.g. es, bn, fr" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Language Icon / Flag (PNG/WebP/SVG)</label>
                        <input type="file" name="flag_file" class="form-control form-control-sm" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Language</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let langModal = null;
function openAddLangModal() {
    const f = document.getElementById('langForm');
    f.action = "{{ route('admin.app-languages.store') }}";
    document.getElementById('langMethod').value = 'POST';
    document.getElementById('langModalTitle').textContent = 'Add App Language';
    f.reset();
    langModal = langModal || new bootstrap.Modal(document.getElementById('langModal'));
    langModal.show();
}
function openEditLangModal(l) {
    const f = document.getElementById('langForm');
    f.action = "{{ url('admin/app-languages') }}/" + l.id;
    document.getElementById('langMethod').value = 'PUT';
    document.getElementById('langModalTitle').textContent = 'Edit App Language';
    document.getElementById('langTitleInput').value = l.title;
    document.getElementById('langLocInput').value = l.localized_title;
    document.getElementById('langCodeInput').value = l.code;
    langModal = langModal || new bootstrap.Modal(document.getElementById('langModal'));
    langModal.show();
}
</script>
@endpush
