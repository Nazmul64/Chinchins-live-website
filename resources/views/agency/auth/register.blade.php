<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agency Registration - Chinchins Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 50%, #ec4899 100%);
            display: flex; align-items: center; justify-content: center; padding: 24px;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .auth-card {
            background: #fff; border-radius: 24px; max-width: 560px; width: 100%;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28); overflow: hidden;
        }
        .auth-header {
            background: linear-gradient(135deg, #7c3aed, #9333ea); color: #fff; padding: 28px; text-align: center;
        }
        .btn-purple {
            background: linear-gradient(135deg, #7c3aed, #ec4899); border: none; color: #fff; font-weight: 600;
        }
        .btn-purple:hover { opacity: .94; color: #fff; }
    </style>
</head>
<body>
<div class="auth-card">
    <div class="auth-header">
        <div class="rounded-4 d-inline-flex align-items-center justify-content-center mb-2" style="width:52px;height:52px;background:rgba(255,255,255,0.18);">
            <i class="fa-solid fa-building-user fs-3"></i>
        </div>
        <h4 class="fw-bold mb-1">Apply for Official Agency</h4>
        <p class="small mb-0 opacity-75">Submit your agency details for Super Admin approval</p>
    </div>

    <div class="p-4">
        @if($errors->any())
            <div class="alert alert-danger small rounded-3">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('agency.register.submit') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Agency Name *</label>
                    <input type="text" name="agency_name" class="form-control" value="{{ old('agency_name') }}" required placeholder="e.g. Starlight Agency">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Owner Full Name *</label>
                    <input type="text" name="owner_name" class="form-control" value="{{ old('owner_name') }}" required placeholder="e.g. Rahim Uddin">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required placeholder="agency@example.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phone Number *</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required placeholder="+8801XXXXXXXXX">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Confirm Password *</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="6" placeholder="Repeat password">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Country</label>
                    <input type="text" name="country" class="form-control" value="{{ old('country', 'Bangladesh') }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">About Your Agency (Optional)</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="How many hosts do you plan to manage?">{{ old('description') }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-purple w-100 py-2 rounded-3 mt-4 mb-3">
                <i class="fa-solid fa-paper-plane me-1"></i> Submit Agency Registration
            </button>
        </form>

        <div class="text-center border-top pt-3 small text-muted">
            Already have an Agency account?
            <a href="{{ route('agency.login') }}" class="fw-bold text-decoration-none" style="color:#7c3aed;">Sign In Here</a>
        </div>
    </div>
</div>
</body>
</html>
