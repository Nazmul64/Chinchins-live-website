<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agency Portal Login - Chinchins Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 50%, #ec4899 100%);
            display: flex; align-items: center; justify-content: center; padding: 20px;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .auth-card {
            background: #fff; border-radius: 24px; max-width: 440px; width: 100%;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28); overflow: hidden;
        }
        .auth-header {
            background: linear-gradient(135deg, #7c3aed, #9333ea); color: #fff; padding: 32px 28px; text-align: center;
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
        <div class="rounded-4 d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;background:rgba(255,255,255,0.18);">
            <i class="fa-solid fa-crown fs-3"></i>
        </div>
        <h4 class="fw-bold mb-1">Agency Portal Login</h4>
        <p class="small mb-0 opacity-75">Chinchins Live Official Host Agency Panel</p>
    </div>

    <div class="p-4">
        @if(session('success'))
            <div class="alert alert-success small rounded-3">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small rounded-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('agency.login.submit') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Agency Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-regular fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="agency@example.com">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control" required placeholder="Enter password">
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberAgency">
                    <label class="form-check-label small text-muted" for="rememberAgency">Remember me</label>
                </div>
            </div>
            <button type="submit" class="btn btn-purple w-100 py-2 rounded-3 mb-3">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In to Agency Portal
            </button>
        </form>

        <div class="text-center border-top pt-3 small text-muted">
            Want to become an official Agency?
            <a href="{{ route('agency.register') }}" class="fw-bold text-decoration-none" style="color:#7c3aed;">Register / Apply Now</a>
        </div>
    </div>
</div>
</body>
</html>
