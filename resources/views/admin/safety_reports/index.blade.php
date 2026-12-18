@extends('layouts.admin')

@section('title', 'Child Safety & In-App Reports')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="page-title fw-bold mb-1" style="font-size: 24px;">
                <i class="fa-solid fa-shield-halved text-danger me-2"></i> Child Safety &amp; In-App Reports
            </h2>
            <p class="text-muted mb-0" style="font-size: 13px;">
                Review CSAE/CSAM reports, user safety complaints, and in-app feedback submitted from chinchins.live.
            </p>
        </div>
        <a href="{{ route('child-safety-standards') }}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Public Safety Standards Page
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 shadow-sm" style="background: var(--card-bg-light); border: 1px solid var(--border-color);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-semibold" style="font-size: 12px; text-transform: uppercase;">Total Reports</span>
                        <h3 class="fw-bold mb-0 mt-1">{{ number_format($stats['total']) }}</h3>
                    </div>
                    <div style="background: rgba(59, 130, 246, 0.15); color: #3b82f6; width: 46px; height: 46px; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fa-solid fa-flag"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 shadow-sm" style="background: var(--card-bg-light); border: 1px solid var(--border-color);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-semibold" style="font-size: 12px; text-transform: uppercase;">Pending Review</span>
                        <h3 class="fw-bold mb-0 mt-1 text-warning">{{ number_format($stats['pending']) }}</h3>
                    </div>
                    <div style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; width: 46px; height: 46px; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 shadow-sm" style="background: var(--card-bg-light); border: 1px solid var(--border-color);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-semibold" style="font-size: 12px; text-transform: uppercase;">Child Safety / CSAE</span>
                        <h3 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($stats['csae']) }}</h3>
                    </div>
                    <div style="background: rgba(239, 68, 68, 0.15); color: #ef4444; width: 46px; height: 46px; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fa-solid fa-shield-exclamation"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 shadow-sm" style="background: var(--card-bg-light); border: 1px solid var(--border-color);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted fw-semibold" style="font-size: 12px; text-transform: uppercase;">Resolved</span>
                        <h3 class="fw-bold mb-0 mt-1 text-success">{{ number_format($stats['resolved']) }}</h3>
                    </div>
                    <div style="background: rgba(16, 185, 129, 0.15); color: #10b981; width: 46px; height: 46px; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.safety-reports.index') }}" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="User name, ID, reason, description...">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="reviewed" {{ request('status') === 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="dismissed" {{ request('status') === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Target Type</label>
                    <select name="target_type" class="form-select form-select-sm">
                        <option value="all" {{ request('target_type', 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                        <option value="user" {{ request('target_type') === 'user' ? 'selected' : '' }}>User</option>
                        <option value="live_room" {{ request('target_type') === 'live_room' ? 'selected' : '' }}>Live Room</option>
                        <option value="video_call" {{ request('target_type') === 'video_call' ? 'selected' : '' }}>Video Call</option>
                        <option value="chat_message" {{ request('target_type') === 'chat_message' ? 'selected' : '' }}>Chat Message</option>
                        <option value="general_feedback" {{ request('target_type') === 'general_feedback' ? 'selected' : '' }}>General Feedback</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="{{ route('admin.safety-reports.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Report ID</th>
                        <th>Reporter</th>
                        <th>Reported User</th>
                        <th>Target Type</th>
                        <th>Reason</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th style="min-width: 260px;">Moderation Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                        @php
                            $isCsae = stripos($report->reason, 'CSAE') !== false || stripos($report->reason, 'Child Safety') !== false;
                            $badgeClass = match($report->status) {
                                'pending' => 'bg-warning text-dark',
                                'reviewed' => 'bg-info text-dark',
                                'resolved' => 'bg-success',
                                'dismissed' => 'bg-secondary',
                                default => 'bg-secondary',
                            };
                        @endphp
                        <tr class="{{ $isCsae && $report->status === 'pending' ? 'table-danger' : '' }}">
                            <td class="fw-bold">#{{ $report->id }}</td>
                            <td>
                                @if($report->reporter)
                                    <a href="{{ route('admin.users.show', $report->reporter->id) }}" class="fw-semibold text-decoration-none">
                                        {{ $report->reporter->name ?? 'User #' . $report->reporter->id }}
                                    </a>
                                    <div class="small text-muted">ID: {{ $report->reporter->account_id ?? $report->reporter->id }}</div>
                                @else
                                    <span class="text-muted">Deleted / Guest</span>
                                @endif
                            </td>
                            <td>
                                @if($report->reportedUser)
                                    <a href="{{ route('admin.users.show', $report->reportedUser->id) }}" class="fw-semibold text-decoration-none text-danger">
                                        {{ $report->reportedUser->name ?? 'User #' . $report->reportedUser->id }}
                                    </a>
                                    <div class="small text-muted">
                                        ID: {{ $report->reportedUser->account_id ?? $report->reportedUser->id }}
                                        @if($report->reportedUser->is_locked)
                                            <span class="badge bg-danger ms-1">Banned</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $report->target_type }}</span>
                                @if($report->target_id)
                                    <div class="small text-muted">Target #{{ $report->target_id }}</div>
                                @endif
                            </td>
                            <td>
                                @if($isCsae)
                                    <span class="badge bg-danger">{{ $report->reason }}</span>
                                @else
                                    <span class="fw-semibold">{{ $report->reason }}</span>
                                @endif
                            </td>
                            <td style="max-width: 260px;">
                                <div class="small" style="white-space: pre-wrap;">{{ $report->description ?: '—' }}</div>
                                @if($report->admin_note)
                                    <div class="small text-primary mt-1"><strong>Admin note:</strong> {{ $report->admin_note }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }} text-uppercase">{{ $report->status }}</span>
                            </td>
                            <td class="small text-muted text-nowrap">
                                {{ $report->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.safety-reports.update-status', $report->id) }}" class="d-flex flex-column gap-1 mb-2">
                                    @csrf
                                    @method('PATCH')
                                    <div class="d-flex gap-1">
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="pending" {{ $report->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="reviewed" {{ $report->status === 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                                            <option value="resolved" {{ $report->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                            <option value="dismissed" {{ $report->status === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">Save</button>
                                    </div>
                                    <input type="text" name="admin_note" value="{{ $report->admin_note }}" class="form-control form-control-sm" placeholder="Add admin note...">
                                </form>

                                @if($report->reportedUser && !$report->reportedUser->is_locked)
                                    <form method="POST" action="{{ route('admin.safety-reports.ban-user', $report->id) }}" onsubmit="return confirm('Permanently suspend/ban this reported user and mark report resolved?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger w-100">
                                            <i class="fa-solid fa-ban me-1"></i> Suspend / Ban User
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fa-solid fa-shield-check fa-2x mb-2 text-success"></i>
                                <div>No safety reports found.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div class="card-footer bg-transparent">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
