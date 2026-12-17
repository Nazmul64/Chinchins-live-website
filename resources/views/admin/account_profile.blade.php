@extends('layouts.admin')

@section('title', 'My Admin Profile')

@section('content')
<div class="container-fluid px-0">
    <div class="premium-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">
                <i class="fa-solid fa-user-shield text-primary"></i>
                <span>My Admin Profile</span>
            </h1>
            <p class="page-subtitle mb-0">Update your admin name, profile picture, email address, and password.</p>
        </div>
        <a href="{{ url('/admin/settings') }}" class="btn btn-outline-primary" style="border-radius: 10px; font-weight: 600;">
            <i class="fa-solid fa-image me-1"></i> App Logo & Branding Settings
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm" style="border: 1px solid rgba(0,0,0,0.06) !important;">
                <div class="card-body p-4">
                    <form action="{{ route('admin.account.profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Admin Avatar Preview & Upload -->
                        <div class="d-flex align-items-center gap-4 mb-4 pb-3 border-bottom flex-wrap">
                            @php
                                $adminAvatar = $admin->avatar_url ?: ('https://ui-avatars.com/api/?name=' . urlencode($admin->name ?? 'Admin') . '&background=6366f1&color=fff&size=128');
                            @endphp
                            <img id="adminAvatarPreview" src="{{ $adminAvatar }}" alt="Admin Avatar"
                                 style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #6366f1; box-shadow: 0 4px 12px rgba(99,102,241,0.2);">
                            <div>
                                <h6 class="fw-bold mb-1">Admin Profile Picture</h6>
                                <p class="text-muted mb-2" style="font-size: 12.5px;">JPG, PNG, or WEBP (Max 10MB). Shown in top header.</p>
                                <input type="file" name="avatar" id="adminAvatarInput" accept="image/*" class="form-control form-control-sm" style="max-width: 300px;">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Admin Name *</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $admin->name) }}" required style="border-radius: 10px;">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Admin Email *</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $admin->email) }}" required style="border-radius: 10px;">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Phone Number (Optional)</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $admin->phone) }}" placeholder="017XXXXXXXX" style="border-radius: 10px;">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Role</label>
                                <input type="text" class="form-control bg-light" value="{{ $admin->role->name ?? 'Super Admin' }}" readonly style="border-radius: 10px;">
                            </div>

                            <div class="col-12 mt-4 pt-3 border-top">
                                <h6 class="fw-bold mb-1"><i class="fa-solid fa-lock text-warning me-1"></i> Change Password (Optional)</h6>
                                <p class="text-muted mb-3" style="font-size: 12.5px;">Leave blank if you do not want to change your password.</p>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">New Password</label>
                                <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Min 6 characters" style="border-radius: 10px;">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Confirm New Password</label>
                                <input type="password" name="new_password_confirmation" class="form-control" minlength="6" placeholder="Re-enter new password" style="border-radius: 10px;">
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold" style="border-radius: 10px;">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Admin Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('adminAvatarInput')?.addEventListener('change', function(e) {
    const file = e.target.files?.[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('adminAvatarPreview').src = ev.target.result;
        };
        reader.readAsDataURL(file);
    }
});
</script>
@endsection
