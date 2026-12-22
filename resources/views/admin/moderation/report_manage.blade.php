@extends('layouts.admin')

@section('title', 'Report Management')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Report Management</h1>
        <p class="text-muted small mb-0">Review and manage reported Shorts, Posts, Users, and Comments</p>
    </div>

    <!-- 7 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff1f2, #ffffff);"><div class="text-muted small fw-semibold">TOTAL REPORTS</div><div class="fw-bolder fs-3">{{ $stats['total'] }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fffbeb, #ffffff);"><div class="text-muted small fw-semibold">PENDING</div><div class="fw-bolder fs-3 text-warning">{{ $stats['pending'] }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfdf5, #ffffff);"><div class="text-muted small fw-semibold">RESOLVED</div><div class="fw-bolder fs-3 text-success">{{ $stats['resolved'] }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #ecfeff, #ffffff);"><div class="text-muted small fw-semibold">USER REPORTS</div><div class="fw-bolder fs-3 text-info">{{ $stats['users'] }}</div></div></div>
        <div class="col-4"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="text-muted small fw-semibold">SHORT REPORTS</div><div class="fw-bolder fs-4">{{ $stats['shorts'] }}</div></div></div>
        <div class="col-4"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fdf2f8, #ffffff);"><div class="text-muted small fw-semibold">POST REPORTS</div><div class="fw-bolder fs-4 text-danger">{{ $stats['posts'] }}</div></div></div>
        <div class="col-4"><div class="card border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #fff7ed, #ffffff);"><div class="text-muted small fw-semibold">COMMENT REPORTS</div><div class="fw-bolder fs-4 text-warning">{{ $stats['comments'] }}</div></div></div>
    </div>

    <!-- 4 Type Tabs + Status Dropdown -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex gap-2 flex-wrap">
            @foreach(['short' => 'Short Reports', 'post' => 'Post Reports', 'user' => 'User Reports', 'comment' => 'Comment Reports'] as $tk => $tl)
                <a href="{{ route('admin.report-manage.index', ['type' => $tk, 'status' => $status, 'reason' => $reasonFilter]) }}"
                   class="btn btn-sm rounded-3 px-3 py-2 fw-semibold {{ $type === $tk ? 'text-white' : 'btn-light text-muted' }}"
                   style="{{ $type === $tk ? 'background:#ec4899;' : '' }}">{{ $tl }}</a>
            @endforeach
        </div>
        <form action="{{ route('admin.report-manage.index') }}" method="GET" class="d-flex gap-2">
            <input type="hidden" name="type" value="{{ $type }}">
            <select name="status" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                <option value="dismissed" {{ $status === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
            </select>
            <select name="reason" class="form-select form-select-sm" style="width: 180px;" onchange="this.form.submit()">
                <option value="">All Reasons</option>
                @foreach($reasons as $rs)
                    <option value="{{ $rs }}" {{ $reasonFilter === $rs ? 'selected' : '' }}>{{ $rs }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.report-manage.index') }}" method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search reporter, reason, content..." value="{{ $search }}" style="max-width: 280px;">
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateFilter }}" style="width: 160px;" onchange="this.form.submit()">
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th>Reporter</th>
                            <th>Report Reason</th>
                            <th>Reported User</th>
                            <th>Reported {{ ucfirst($type) }}</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $r)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $r->reporter?->display_name ?? 'User #' . $r->reporter_id }}</div>
                                    <small class="text-muted">USR{{ $r->reporter?->account_id ?? $r->reporter_id }}</small>
                                </td>
                                <td><span class="badge bg-danger-subtle text-danger">{{ $r->reason_text }}</span></td>
                                <td>
                                    @if($r->reportedUser)
                                        <div class="fw-semibold">{{ $r->reportedUser->display_name }}</div>
                                        <small class="text-muted">USR{{ $r->reportedUser->account_id ?? $r->reported_user_id }}</small>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td style="max-width: 220px;" class="text-truncate">{{ $r->target_preview ?: ($r->target_id ? '#' . $r->target_id : '—') }}</td>
                                <td class="text-muted text-nowrap">{{ $r->created_at?->format('d/m/Y, h:i A') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($r->status === 'pending')
                                        <form action="{{ route('admin.report-manage.resolve', $r->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-3" title="Resolve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                        <form action="{{ route('admin.report-manage.dismiss', $r->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3" title="Dismiss"><i class="fa-solid fa-eye-slash"></i></button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.report-manage.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete report?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">No {{ $type }} reports found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">{{ $reports->links() }}</div>
        </div>
    </div>
</div>
@endsection
