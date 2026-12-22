@extends('layouts.admin')

@section('title', 'AI Flagged Content')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">AI Flagged Content</h1>
        <p class="text-muted small mb-0">Content automatically flagged by moderation or reported by users for admin review.</p>
    </div>

    <!-- 8 Summary Cards (2 rows of 4) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);">
                <div class="text-muted small fw-semibold">TOTAL FLAGGED CONTENT</div>
                <div class="fw-bolder fs-3">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fffbeb, #ffffff);">
                <div class="text-muted small fw-semibold">PENDING REVIEW</div>
                <div class="fw-bolder fs-3 text-warning">{{ $stats['pending'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);">
                <div class="text-muted small fw-semibold">APPROVED CONTENT</div>
                <div class="fw-bolder fs-3 text-success">{{ $stats['approved'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fef2f2, #ffffff);">
                <div class="text-muted small fw-semibold">REMOVED CONTENT</div>
                <div class="fw-bolder fs-3 text-danger">{{ $stats['removed'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfeff, #ffffff);">
                <div class="text-muted small fw-semibold">FLAGGED USERS</div>
                <div class="fw-bolder fs-3 text-info">{{ $stats['users'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #f8fafc, #ffffff);">
                <div class="text-muted small fw-semibold">FLAGGED POSTS</div>
                <div class="fw-bolder fs-3">{{ $stats['posts'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fdf2f8, #ffffff);">
                <div class="text-muted small fw-semibold">FLAGGED SHORTS</div>
                <div class="fw-bolder fs-3 text-danger">{{ $stats['shorts'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff7ed, #ffffff);">
                <div class="text-muted small fw-semibold">FLAGGED COMMENTS</div>
                <div class="fw-bolder fs-3 text-warning">{{ $stats['comments'] }}</div>
            </div>
        </div>
    </div>

    <!-- Status Filter Pills -->
    <div class="d-flex gap-2 mb-3">
        <a href="{{ route('admin.flagged-content.index', ['status' => 'pending', 'search' => $search]) }}"
           class="btn rounded-3 px-4 fw-semibold {{ $status === 'pending' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $status === 'pending' ? 'background:#ec4899;' : '' }}">
            <i class="fa-regular fa-clock me-1"></i> Pending
        </a>
        <a href="{{ route('admin.flagged-content.index', ['status' => 'approved', 'search' => $search]) }}"
           class="btn rounded-3 px-4 fw-semibold {{ $status === 'approved' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $status === 'approved' ? 'background:#16a34a;' : '' }}">
            <i class="fa-regular fa-circle-check me-1"></i> Approved
        </a>
        <a href="{{ route('admin.flagged-content.index', ['status' => 'removed', 'search' => $search]) }}"
           class="btn rounded-3 px-4 fw-semibold {{ $status === 'removed' ? 'text-white' : 'btn-light text-muted' }}"
           style="{{ $status === 'removed' ? 'background:#dc2626;' : '' }}">
            <i class="fa-solid fa-trash me-1"></i> Removed
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.flagged-content.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by User, Flag ID..." value="{{ $search }}">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Flag ID</th>
                            <th>User Details</th>
                            <th>Content Type</th>
                            <th>AI Detection Details</th>
                            <th>Flagged At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($flags as $f)
                            <tr>
                                <td class="fw-bold">{{ $f->flag_code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $f->user?->display_name ?? 'User #' . $f->user_id }}</div>
                                    <small class="text-muted">ID: {{ $f->user?->account_id ?? $f->user_id }}</small>
                                </td>
                                <td><span class="badge rounded-pill bg-secondary-subtle text-dark">{{ strtoupper($f->content_type) }}</span></td>
                                <td>
                                    <div>{{ $f->ai_detection_details ?: 'Policy violation flag' }}</div>
                                    @if($f->content_preview)
                                        <small class="text-muted">{{ Str::limit($f->content_preview, 80) }}</small>
                                    @endif
                                </td>
                                <td class="text-muted text-nowrap">{{ $f->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($f->status === 'pending')
                                        <form action="{{ route('admin.flagged-content.approve', $f->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-3">Approve</button>
                                        </form>
                                        <form action="{{ route('admin.flagged-content.remove', $f->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this flagged content?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Remove</button>
                                        </form>
                                    @else
                                        <span class="badge rounded-pill {{ $f->status === 'approved' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ ucfirst($f->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-shield-check fs-1 mb-2 opacity-25 d-block"></i>
                                    No {{ $status }} flagged content found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $flags->links() }}</div>
        </div>
    </div>
</div>
@endsection
