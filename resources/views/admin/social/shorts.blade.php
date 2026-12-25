@extends('layouts.admin')

@section('title', 'Social Media - Shorts')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Shorts</h1>
        <p class="text-muted small mb-0">View, preview, edit, and manage user short videos uploaded from the app.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">SHORTS</div>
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
            <form action="{{ route('admin.social.shorts') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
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
                            <th>Short ID</th>
                            <th>Thumbnail</th>
                            <th>Video</th>
                            <th>Caption</th>
                            <th>Duration</th>
                            <th>Interactions</th>
                            <th>Privacy</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $short)
                            @php
                                $sEdit = [
                                    'id' => $short->id,
                                    'caption' => $short->caption,
                                    'privacy' => $short->privacy,
                                    'is_active' => (bool) $short->is_active,
                                    'media_url' => $short->full_media_url,
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $short->user?->avatar_url }}" alt="" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $short->user?->display_name ?? 'User #' . $short->user_id }}</div>
                                            <small class="text-muted">USR{{ $short->user?->account_id ?? $short->user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">{{ $short->code }}</td>
                                <td>
                                    @php
                                        $thumbUrl = $short->full_thumbnail_url;
                                        $isVideoThumb = preg_match('/\.(mp4|webm|mov|m4v|ogg)(\?|$)/i', $thumbUrl);
                                    @endphp
                                    @if($isVideoThumb)
                                        <video src="{{ $short->full_media_url }}#t=0.5" muted preload="metadata" style="width: 48px; height: 48px; border-radius: 8px; object-fit: cover; background: #111; cursor: pointer;" onclick='playShortVideo(@json($short->full_media_url), @json($short->caption ?? $short->code))'></video>
                                    @else
                                        <img src="{{ $thumbUrl }}" alt="" style="width: 48px; height: 48px; border-radius: 8px; object-fit: cover;">
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-dark rounded-pill px-3" onclick='playShortVideo(@json($short->full_media_url), @json($short->caption ?? $short->code))'>
                                        <i class="fa-solid fa-play me-1"></i> Play
                                    </button>
                                </td>
                                <td style="max-width: 200px;" class="text-truncate">{{ $short->caption ?: '—' }}</td>
                                <td>{{ $short->duration_seconds }}s</td>
                                <td class="text-nowrap">
                                    <span class="me-2"><i class="fa-solid fa-heart text-danger"></i> {{ $short->likes_count }}</span>
                                    <span class="me-2"><i class="fa-solid fa-comment text-primary"></i> {{ $short->comments_count }}</span>
                                    <span><i class="fa-solid fa-eye text-info"></i> {{ $short->views_count }}</span>
                                </td>
                                <td><span class="badge rounded-pill bg-success-subtle text-success">{{ ucfirst($short->privacy) }}</span></td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick='openEditShortModal(@json($sEdit))'><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('admin.social.destroy', $short->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this short?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-5 text-muted">No shorts uploaded yet. Users can upload short videos from the Flutter app.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $items->links() }}</div>
        </div>
    </div>
</div>

<!-- Video Player Modal -->
<div class="modal fade" id="shortVideoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 bg-dark text-white">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold" id="shortVideoTitle">Short Video</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="document.getElementById('shortVideoPlayer').pause()"></button>
            </div>
            <div class="modal-body text-center p-2">
                <video id="shortVideoPlayer" controls style="max-width: 100%; max-height: 70vh; border-radius: 12px;"></video>
            </div>
        </div>
    </div>
</div>

<!-- Edit Short Modal -->
<div class="modal fade" id="editShortModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="editShortForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Short</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Caption</label>
                        <textarea name="caption" id="editShortCaption" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3 text-center">
                        <video id="editShortPreview" controls style="max-width: 100%; max-height: 240px; border-radius: 12px; background: #000; display: none;"></video>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Replace Video (Optional)</label>
                        <input type="file" name="media_file" id="editShortFileInput" class="form-control form-control-sm" accept="video/*" onchange="previewEditShortVideo(this)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Privacy</label>
                        <select name="privacy" id="editShortPrivacy" class="form-select">
                            <option value="everyone">Everyone</option>
                            <option value="fans">Fans</option>
                            <option value="private">Private</option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editShortActive" value="1">
                        <label class="form-check-label small fw-semibold" for="editShortActive">Active / Visible</label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Update Short</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function playShortVideo(url, title) {
    document.getElementById('shortVideoTitle').textContent = title || 'Short Video';
    const v = document.getElementById('shortVideoPlayer');
    v.src = url;
    new bootstrap.Modal(document.getElementById('shortVideoModal')).show();
    v.play().catch(() => {});
}
function openEditShortModal(s) {
    document.getElementById('editShortForm').action = "{{ url('admin/social-media') }}/" + s.id;
    document.getElementById('editShortCaption').value = s.caption || '';
    document.getElementById('editShortPrivacy').value = s.privacy || 'everyone';
    document.getElementById('editShortActive').checked = !!s.is_active;
    const vid = document.getElementById('editShortPreview');
    const fileInput = document.getElementById('editShortFileInput');
    if (fileInput) fileInput.value = '';
    if (s.media_url) {
        vid.src = s.media_url;
        vid.style.display = 'inline-block';
    } else {
        vid.pause();
        vid.removeAttribute('src');
        vid.style.display = 'none';
    }
    const modalEl = document.getElementById('editShortModal');
    modalEl.addEventListener('hidden.bs.modal', () => { vid.pause(); }, { once: true });
    new bootstrap.Modal(modalEl).show();
}
function previewEditShortVideo(input) {
    const vid = document.getElementById('editShortPreview');
    if (input.files && input.files[0]) {
        vid.src = URL.createObjectURL(input.files[0]);
        vid.style.display = 'inline-block';
        vid.load();
    }
}
</script>
@endpush
