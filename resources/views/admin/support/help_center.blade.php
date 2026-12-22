@extends('layouts.admin')

@section('title', 'Help Center')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Help</h1>
        <p class="text-muted small mb-0">Review customer support requests, resolve user queries and track support tickets</p>
    </div>

    <!-- Pending / Solved Tabs -->
    <div class="d-flex gap-2 mb-4">
        <a href="{{ route('admin.help-center.index', ['status' => 'pending', 'search' => $search]) }}"
           class="btn btn-sm rounded-3 px-4 py-2 fw-semibold {{ $status === 'pending' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $status === 'pending' ? 'background:#ec4899;' : '' }}">
            <i class="fa-regular fa-clock me-1"></i> Pending ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.help-center.index', ['status' => 'solved', 'search' => $search]) }}"
           class="btn btn-sm rounded-3 px-4 py-2 fw-semibold {{ $status === 'solved' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $status === 'solved' ? 'background:#16a34a;' : '' }}">
            <i class="fa-regular fa-circle-check me-1"></i> Solved ({{ $solvedCount }})
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.help-center.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by Title, Description, Contact..." value="{{ $search }}" style="width: 260px;">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Contact</th>
                            <th>Attachments</th>
                            <th>Submitted At</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tickets as $t)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $t->user?->avatar_url }}" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $t->user?->display_name ?? 'User #' . $t->user_id }}</div>
                                            <small class="text-muted">ID: USR{{ $t->user?->account_id ?? $t->user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold" style="max-width: 180px;">{{ Str::limit($t->title, 35) }}</td>
                                <td style="max-width: 240px;">
                                    <div class="text-muted">{{ Str::limit($t->description, 50) }}</div>
                                    <button type="button" class="btn btn-link p-0 text-danger text-decoration-none small fw-semibold"
                                        onclick="openDescPopup(@json($t->title), @json($t->description))">
                                        View more
                                    </button>
                                </td>
                                <td class="text-muted">{{ $t->contact ?: ($t->user?->email ?? '—') }}</td>
                                <td>
                                    @if($t->full_attachment_url)
                                        <a href="{{ $t->full_attachment_url }}" target="_blank">
                                            <img src="{{ $t->full_attachment_url }}" alt="" style="width: 44px; height: 44px; border-radius: 8px; object-fit: cover;">
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted text-nowrap">{{ $t->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($t->status === 'pending')
                                        <form action="{{ route('admin.help-center.solve', $t->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-3" title="Mark as Solved"><i class="fa-regular fa-circle-check"></i></button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.help-center.destroy', $t->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete ticket?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">No {{ $status }} help tickets found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $tickets->links() }}</div>
        </div>
    </div>
</div>

<!-- Description Popup Modal (exact match to View more popup) -->
<div class="modal fade" id="descModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold" id="descModalTitle">Description</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="descModalBody" class="p-3 rounded-3 bg-light text-dark" style="white-space: pre-wrap;"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-danger rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openDescPopup(title, body) {
    document.getElementById('descModalTitle').textContent = title || 'Description';
    document.getElementById('descModalBody').textContent = body || '';
    new bootstrap.Modal(document.getElementById('descModal')).show();
}
</script>
@endpush
