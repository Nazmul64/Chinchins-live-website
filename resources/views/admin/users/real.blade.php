@extends('layouts.admin')

@section('title', 'Real Users')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Real Users</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Real Users</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Top 3 Stats Cards: Total / Male / Female -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #f1f5f9; color: #334155;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="text-muted small mb-1">Total Users</div>
                    <div class="fw-bolder fs-2">{{ number_format($totalUsers) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #e0f2fe; color: #0284c7;">
                        <i class="fa-solid fa-mars"></i>
                    </div>
                    <div class="text-muted small mb-1">Male Users</div>
                    <div class="fw-bolder fs-2">{{ number_format($maleUsers) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 38px; height: 38px; background: #fce7f3; color: #db2777;">
                        <i class="fa-solid fa-venus"></i>
                    </div>
                    <div class="text-muted small mb-1">Female Users</div>
                    <div class="fw-bolder fs-2">{{ number_format($femaleUsers) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Users List</h6>
                <form action="{{ route('admin.users.real') }}" method="GET" class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email or ID..." value="{{ $search }}">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Gender</th>
                            <th>Country</th>
                            <th>Level</th>
                            <th>Coins</th>
                            <th>Diamonds</th>
                            <th>Role</th>
                            <th>Created At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $u)
                            @php $isFemale = strtolower((string) $u->gender) === 'female'; @endphp
                            <tr style="font-size: 13px;">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $u->avatar_url }}" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $u->display_name ?? $u->name }}</div>
                                            <small class="text-muted">ID {{ $u->account_id ?: $u->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted">{{ $u->email ?: '—' }}</td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1" style="background: {{ $isFemale ? '#fce7f3' : '#e0f2fe' }}; color: {{ $isFemale ? '#db2777' : '#0284c7' }};">
                                        {{ strtolower($u->gender ?: 'male') }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ $u->country ?: '—' }}</td>
                                <td class="fw-bold">{{ $u->level_number ?? ($u->level ?: 1) }}</td>
                                <td class="fw-semibold">{{ number_format($u->coins ?? 0) }}</td>
                                <td class="fw-semibold">{{ number_format($u->received_coins ?? 0) }}</td>
                                <td><span class="badge bg-light text-dark border">User</span></td>
                                <td class="text-muted text-nowrap">{{ $u->created_at?->format('M j, Y') }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.users.show', $u->id) }}" class="btn btn-sm btn-outline-secondary rounded-3" title="View Profile">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                    <form action="{{ route('admin.users.toggle-fake', $u->id) }}" method="POST" class="d-inline" title="Move to Fake Users">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-3" title="Mark as Fake">
                                            <i class="fa-solid fa-mask"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">No real users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
