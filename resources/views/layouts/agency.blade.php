<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Agency Portal') - Chinchins Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #f4f6fb; font-family: 'Inter', system-ui, sans-serif; }
        .agency-nav { background: linear-gradient(135deg, #4f46e5, #7c3aed); }
        .agency-card { border: 0; border-radius: 16px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05); }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark agency-nav shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('agency.dashboard') }}">
            <i class="fa-solid fa-crown me-2"></i>Chinchins Agency Portal
        </a>
        <div class="navbar-nav ms-auto d-flex flex-row gap-3 align-items-center">
            <a class="nav-link {{ request()->routeIs('agency.dashboard') ? 'active fw-bold' : '' }}" href="{{ route('agency.dashboard') }}">Dashboard</a>
            <a class="nav-link {{ request()->routeIs('agency.hosts*') ? 'active fw-bold' : '' }}" href="{{ route('agency.hosts') }}">My Hosts</a>
            <a class="nav-link {{ request()->routeIs('agency.earnings*') ? 'active fw-bold' : '' }}" href="{{ route('agency.earnings') }}">Commissions</a>
            <a class="nav-link {{ request()->routeIs('agency.withdrawals*') ? 'active fw-bold' : '' }}" href="{{ route('agency.withdrawals') }}">Withdrawals</a>
            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                @csrf
                <button class="btn btn-sm btn-light rounded-pill px-3">Logout</button>
            </form>
        </div>
    </div>
</nav>

<main class="container pb-5">
    @if(session('success'))<div class="alert alert-success rounded-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger rounded-3">{{ session('error') }}</div>@endif
    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
