@extends('layouts.admin')

@section('title', 'Fake Live Stream')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Fake Live Stream</h1>
            <p class="text-muted small mb-0">Create and manage simulated live streams shown dynamically in the Flutter app.</p>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #f43f5e, #ec4899);" data-bs-toggle="modal" data-bs-target="#createFakeLiveModal">
            <i class="fa-solid fa-plus me-1"></i> Create Fake Live
        </button>
    </div>

    <!-- 3 Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL FAKE STREAMERS</div>
                <div class="fw-bolder fs-2">{{ $totalStreamers }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">VIDEO LIVE</div>
                <div class="fw-bolder fs-2 text-warning">{{ $videoLiveCount }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: linear-gradient(135deg, #ecfeff, #ffffff);">
                <div class="text-muted small fw-semibold">AUDIO LIVE</div>
                <div class="fw-bolder fs-2 text-info">{{ $audioLiveCount }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.fake-live.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Fake Live Streams</h6>
                    <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $streams->total() }} streams</span>
                </div>
                <div class="d-flex gap-2">
                    <select name="stream_type" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                        <option value="all" {{ $streamType === 'all' ? 'selected' : '' }}>All Types</option>
                        <option value="video" {{ $streamType === 'video' ? 'selected' : '' }}>Video Live</option>
                        <option value="audio" {{ $streamType === 'audio' ? 'selected' : '' }}>Audio Live</option>
                    </select>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" onchange="this.form.submit()">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>User</th>
                            <th>Preview</th>
                            <th>Stream Type</th>
                            <th>Room</th>
                            <th>Source</th>
                            <th>Streaming</th>
                            <th>User Status</th>
                            <th>Created At</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($streams as $s)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $s->user?->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $s->user?->display_name ?? 'User #' . $s->user_id }}</div>
                                            <small class="text-muted">USR{{ $s->user?->account_id ?? $s->user_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($s->full_thumbnail_url)
                                        <img src="{{ $s->full_thumbnail_url }}" alt="" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover;">
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 {{ $s->stream_type === 'video' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info' }}">
                                        <i class="fa-solid fa-{{ $s->stream_type === 'video' ? 'video' : 'microphone' }} me-1"></i>
                                        {{ $s->stream_type === 'video' ? 'Normal Live' : 'Audio Live' }}
                                    </span>
                                </td>
                                <td>{{ $s->room_name ?: ($s->title ?: '—') }}</td>
                                <td class="text-muted">
                                    <div>Thumbnail: <strong>{{ $s->thumbnail_url ? 'File' : 'Default' }}</strong></div>
                                    <div>Stream: <strong>{{ ucfirst($s->source_type) }}</strong></div>
                                </td>
                                <td>
                                    <form action="{{ route('admin.fake-live.toggle', $s->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                            <span class="badge rounded-pill px-3 py-1 {{ $s->is_streaming ? 'bg-danger' : 'bg-secondary' }}">
                                                {{ $s->is_streaming ? 'Live' : 'Off' }}
                                            </span>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    @if($s->user)
                                        <form action="{{ route('admin.fake-live.toggle-block', $s->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $s->user->is_locked ? 'btn-outline-success' : 'btn-outline-warning' }}">
                                                {{ $s->user->is_locked ? 'Unblock User' : 'Block User' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="text-muted text-nowrap">{{ $s->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($s->full_stream_url)
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="playFakeStream(@json($s->full_stream_url), @json($s->title ?? 'Fake Live'))"><i class="fa-solid fa-play"></i></button>
                                    @endif
                                    <form action="{{ route('admin.fake-live.destroy', $s->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this fake live stream?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-5 text-muted">No fake live streams added yet. Click "Create Fake Live" to add one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $streams->links() }}</div>
        </div>
    </div>
</div>

<!-- Create Fake Live Modal -->
<div class="modal fade" id="createFakeLiveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('admin.fake-live.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Create Fake Live Stream</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Select Streamer (Fake / Host User)</label>
                            <select name="user_id" class="form-select" required>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->display_name ?? $u->name }} (ID: {{ $u->account_id ?: $u->id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Stream Type</label>
                            <select name="stream_type" class="form-select" required>
                                <option value="video">Video Live (Normal Live)</option>
                                <option value="audio">Audio Live</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Room / Live Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Chill Music & Chat">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Simulated Viewer Count</label>
                            <input type="number" name="viewer_count" class="form-control" value="150" min="1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Thumbnail Image</label>
                        <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Upload Video / Audio File (MP4 / MP3)</label>
                        <input type="file" name="stream_file" class="form-control" accept="video/*,audio/*">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">OR External Stream Video/Audio URL</label>
                        <input type="url" name="stream_url" class="form-control" placeholder="https://example.com/sample.mp4">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #ec4899;">Create Fake Live</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Fake Stream Preview Modal -->
<div class="modal fade" id="fakeStreamPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 bg-dark text-white">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold" id="fakeStreamTitle">Fake Live Preview</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="document.getElementById('fakeStreamVideo').pause()"></button>
            </div>
            <div class="modal-body text-center p-2">
                <video id="fakeStreamVideo" controls style="max-width: 100%; max-height: 70vh; border-radius: 12px;"></video>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function playFakeStream(url, title) {
    document.getElementById('fakeStreamTitle').textContent = title;
    const v = document.getElementById('fakeStreamVideo');
    v.src = url;
    new bootstrap.Modal(document.getElementById('fakeStreamPreviewModal')).show();
    v.play().catch(() => {});
}
</script>
@endpush
