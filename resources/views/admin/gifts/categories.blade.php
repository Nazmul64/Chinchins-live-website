@extends('layouts.admin')

@section('title', 'Gift Categories')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gift Category</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.gifts.index') }}">Gifts</a></li>
                    <li class="breadcrumb-item active">Gift Category</li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" onclick="openAddCategoryModal()">
            <i class="fa-solid fa-plus me-1"></i> Add Category
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Categories List</h6>
                <form action="{{ route('admin.gifts.categories') }}" method="GET" class="input-group input-group-sm" style="max-width: 260px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name or ID..." value="{{ request('search') }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Category</th>
                            <th>Gifts</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $cat)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if($cat->icon_url)
                                            <img src="{{ $cat->icon_url }}" alt="{{ $cat->name }}" style="width: 38px; height: 38px; border-radius: 10px; object-fit: cover;">
                                        @else
                                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(244,63,94,0.12); color: #f43f5e;">
                                                <i class="fa-solid fa-gift"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold">{{ $cat->name }}</div>
                                            <small class="text-muted">ID: #{{ $cat->id }} &middot; {{ $cat->slug }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $categoryGiftCounts[$cat->slug] ?? 0 }} gifts</span></td>
                                <td class="fw-semibold">{{ $cat->sort_order }}</td>
                                <td>
                                    <form action="{{ route('admin.gifts.categories.toggle', $cat->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $cat->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $cat->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-muted small">{{ $cat->created_at?->format('M j, Y') }}</td>
                                <td class="text-end">
                                    @php
                                        $catEditData = [
                                            'id' => $cat->id,
                                            'name' => $cat->name,
                                            'sort_order' => $cat->sort_order,
                                            'is_active' => (bool) $cat->is_active,
                                        ];
                                    @endphp
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 me-1"
                                        onclick='openEditCategoryModal(@json($catEditData))'>
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('admin.gifts.categories.destroy', $cat->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete category {{ addslashes($cat->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No gift categories found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <small class="text-muted">Showing {{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }} of {{ $categories->total() }} categories</small>
                {{ $categories->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="categoryForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="catFormMethod" value="POST">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="catModalTitle">Add Gift Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name</label>
                        <input type="text" name="name" id="catNameInput" class="form-control" placeholder="e.g. Premium Gift, Animated, Love" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" id="catOrderInput" class="form-control" value="0" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Icon (Optional)</label>
                        <input type="file" name="icon_file" class="form-control" accept="image/*">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="catActiveInput" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="catActiveInput">Active</label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let catModal = null;
function openAddCategoryModal() {
    const f = document.getElementById('categoryForm');
    f.action = "{{ route('admin.gifts.categories.store') }}";
    document.getElementById('catFormMethod').value = 'POST';
    document.getElementById('catModalTitle').textContent = 'Add Gift Category';
    f.reset();
    document.getElementById('catActiveInput').checked = true;
    catModal = catModal || new bootstrap.Modal(document.getElementById('categoryModal'));
    catModal.show();
}
function openEditCategoryModal(cat) {
    const f = document.getElementById('categoryForm');
    f.action = "{{ url('admin/gifts/categories') }}/" + cat.id;
    document.getElementById('catFormMethod').value = 'PUT';
    document.getElementById('catModalTitle').textContent = 'Edit Gift Category';
    document.getElementById('catNameInput').value = cat.name;
    document.getElementById('catOrderInput').value = cat.sort_order;
    document.getElementById('catActiveInput').checked = !!cat.is_active;
    catModal = catModal || new bootstrap.Modal(document.getElementById('categoryModal'));
    catModal.show();
}
</script>
@endpush
