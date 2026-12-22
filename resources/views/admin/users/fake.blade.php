@extends('layouts.admin')

@section('title', 'Fake Users')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Fake Users</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Fake Users</li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);" data-bs-toggle="modal" data-bs-target="#addFakeUserModal">
            <i class="fa-solid fa-user-plus me-1"></i> Add Fake User
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold mb-0">Fake Users List <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $totalFake }}</span></h6>
                <form action="{{ route('admin.users.fake') }}" method="GET" class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email or ID..." value="{{ $search }}">
                    </div>
                    <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                        @foreach([10, 15, 25, 50] as $pp)
                            <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>User</th>
                            <th>ID</th>
                            <th>Email</th>
                            <th>Gender</th>
                            <th>Country</th>
                            <th>Level</th>
                            <th>Coins</th>
                            <th>Diamonds</th>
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
                                            <small class="text-muted">{{ $u->nickname ?: ('@user_' . $u->id) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold">{{ $u->account_id ?: $u->id }}</td>
                                <td class="text-muted">{{ $u->email ?: '—' }}</td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1" style="background: {{ $isFemale ? '#ffedd5' : '#e0f2fe' }}; color: {{ $isFemale ? '#ea580c' : '#0284c7' }};">
                                        {{ strtolower($u->gender ?: 'female') }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ $u->country ?: '—' }}</td>
                                <td class="fw-bold">{{ $u->level_number ?? 0 }}</td>
                                <td>{{ number_format($u->coins ?? 0) }}</td>
                                <td>{{ number_format($u->received_coins ?? 0) }}</td>
                                <td class="text-muted text-nowrap">{{ $u->created_at?->format('M j, Y') }}</td>
                                <td class="text-end text-nowrap">
                                    <form action="{{ route('admin.users.toggle-fake', $u->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-3" title="Convert to Real User">
                                            <i class="fa-solid fa-user-check"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.users.show', $u->id) }}" class="btn btn-sm btn-outline-secondary rounded-3" title="View Profile">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">No fake users created yet. Click "Add Fake User" to create one.</td>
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

<!-- Add Fake User Modal -->
<div class="modal fade" id="addFakeUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('admin.users.fake.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Create Fake User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Maya Fischer" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Optional — auto-generated if empty)</label>
                        <input type="email" name="email" class="form-control" placeholder="demo@chinchins.local">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="female">Female</option>
                                <option value="male">Male</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Country</label>
                            <input type="text" name="country" class="form-control" value="Bangladesh">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Initial Coins</label>
                        <input type="number" name="coins" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold" style="background: #6366f1;">Create Fake User</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
