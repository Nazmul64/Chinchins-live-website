@extends('layouts.admin')

@section('title', 'Social Media - Posts')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Posts</h1>
        <p class="text-muted small mb-0">View, edit, moderate comments, and manage all user image posts.</p>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">POSTS</div>
                <div class="fw-bolder fs-3">{{ number_format($stats['total']) }} <small class="fs-6 text-muted">total</small></div>
                <small class="text-danger">+{{ $stats['today'] }} today</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fdf2f8, #ffffff);">
                <div class="text-muted small fw-semibold">LIKES</div>
                <div class="fw-bolder fs-3">{{ number_format($stats['likes']) }} <small class="fs-6 text-muted">total</small></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">COMMENTS</div>
                <div class="fw-bolder fs-3">{{ number_format($stats['comments']) }} <small class="fs-6 text-muted">total</small></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">REPORTS</div>
                <div class="fw-bolder fs-3">{{ number_format($stats['reports']) }} <small class="fs-6 text-muted">total</small></div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.social.posts') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by Name, ID, Caption..." value="{{ $search }}" style="width: 240px;">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Post ID</th>
                            <th>Image</th>
                            <th>Caption</th>
                            <th>Interactions</th>
                            <th>Privacy</th>
                            <th>Type</th>
                            <th>Created At</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $post)
                            @php
                                $pEdit = [
                                    'id' => $post->id,
                                    'caption' => $post->caption,
                                    'privacy' => $post->privacy,
                                    'is_active' => (bool) $post->is_active,
                                    'media_url' => $post->full_media_url,
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $post->user?->avatar_url }}" alt="" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $post->user?->display_name ?? 'User #' . $post->user_id }}</div>
                                            <small class="text-muted">USR{{ $post->user?->account_id ?? $post->user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">{{ $post->code }}</td>
                                <td>
                                    <a href="{{ $post->full_media_url }}" target="_blank">
                                        <img src="{{ $post->full_media_url }}" alt="" style="width: 48px; height: 48px; border-radius: 8px; object-fit: cover;">
                                    </a>
                                </td>
                                <td style="max-width: 220px;" class="text-truncate">{{ $post->caption ?: '—' }}</td>
                                <td class="text-nowrap">
                                    <span class="me-2"><i class="fa-solid fa-heart text-danger"></i> {{ $post->likes_count }}</span>
                                    <span class="me-2"><i class="fa-solid fa-comment text-primary"></i> {{ $post->comments_count }}</span>
                                    <span><i class="fa-solid fa-eye text-info"></i> {{ $post->views_count }}</span>
                                </td>
                                <td><span class="badge rounded-pill bg-success-subtle text-success">{{ ucfirst($post->privacy) }}</span></td>
                                <td><span class="badge rounded-pill bg-info-subtle text-info">{{ ucfirst($post->post_source) }}</span></td>
                                <td class="text-muted text-nowrap">{{ $post->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditPostModal(@json($pEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.social.destroy', $post->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this post?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-5 text-muted">No posts uploaded yet. Users can upload posts from the Flutter app.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $items->links() }}</div>
        </div>
    </div>
</div>

<!-- Edit Post Modal -->
<div class="modal fade" id="editPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="editPostForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Caption</label>
                        <textarea name="caption" id="editPostCaption" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3 text-center">
                        <img id="editPostPreview" src="" alt="Post Preview" style="max-width: 100%; max-height: 220px; border-radius: 12px; object-fit: contain; background: #0f172a; display: none;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Replace Image (Optional)</label>
                        <input type="file" name="media_file" id="editPostFileInput" class="form-control form-control-sm" accept="image/*" onchange="previewEditPostImage(this)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Privacy</label>
                        <select name="privacy" id="editPostPrivacy" class="form-select">
                            <option value="everyone">Everyone</option>
                            <option value="fans">Fans</option>
                            <option value="private">Private</option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editPostActive" value="1">
                        <label class="form-check-label small fw-semibold" for="editPostActive">Active / Visible</label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Update Post</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditPostModal(p) {
    document.getElementById('editPostForm').action = "{{ url('admin/social-media') }}/" + p.id;
    document.getElementById('editPostCaption').value = p.caption || '';
    document.getElementById('editPostPrivacy').value = p.privacy || 'everyone';
    document.getElementById('editPostActive').checked = !!p.is_active;
    const img = document.getElementById('editPostPreview');
    const fileInput = document.getElementById('editPostFileInput');
    if (fileInput) fileInput.value = '';
    if (p.media_url) {
        img.src = p.media_url;
        img.style.display = 'inline-block';
    } else {
        img.style.display = 'none';
    }
    new bootstrap.Modal(document.getElementById('editPostModal')).show();
}
function previewEditPostImage(input) {
    const img = document.getElementById('editPostPreview');
    if (input.files && input.files[0]) {
        img.src = URL.createObjectURL(input.files[0]);
        img.style.display = 'inline-block';
    }
}
</script>
@endpush
