<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Agency Portal') - Chinchins Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f6f7fb; font-family: 'Inter', system-ui, sans-serif; color: #1e293b; }
        .ag-shell { display: flex; min-height: 100vh; }
        .ag-sidebar {
            width: 250px; background: #fff; border-right: 1px solid #e2e8f0;
            display: flex; flex-direction: column; flex-shrink: 0; position: sticky; top: 0; height: 100vh; overflow-y: auto;
        }
        .ag-brand { padding: 18px 20px; font-weight: 800; font-size: 20px; color: #7c3aed; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #f1f5f9; }
        .ag-section { font-size: 10px; font-weight: 700; color: #94a3b8; letter-spacing: 0.8px; padding: 14px 20px 6px; text-transform: uppercase; }
        .ag-link {
            display: flex; align-items: center; gap: 12px; padding: 10px 16px; margin: 2px 12px;
            border-radius: 12px; color: #475569; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.15s;
        }
        .ag-link:hover { background: #f5f3ff; color: #7c3aed; }
        .ag-link.active { background: linear-gradient(135deg, #7c3aed, #9333ea); color: #fff; font-weight: 600; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.25); }
        .ag-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .ag-topbar { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; }
        .ag-content { padding: 24px; flex: 1; }
        .ag-card { background: #fff; border: 1px solid #eef2f7; border-radius: 16px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03); }
        @media (max-width: 991px) { .ag-sidebar { display: none; } }
    </style>
    @stack('styles')
</head>
<body>
@php
    $navAgency = $agency ?? null;
@endphp
<div class="ag-shell">
    <!-- Left Sidebar -->
    <aside class="ag-sidebar">
        <a href="{{ route('agency.dashboard') }}" class="ag-brand text-decoration-none">
            <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width: 34px; height: 34px; background: linear-gradient(135deg, #7c3aed, #ec4899);">
                <i class="fa-solid fa-crown"></i>
            </span>
            <span>Chinchins</span>
        </a>

        <div class="ag-section">Menu</div>
        <a href="{{ route('agency.dashboard') }}" class="ag-link {{ request()->routeIs('agency.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-grid-2 fa-fw"></i><span>Dashboard</span>
        </a>

        <div class="ag-section">Host Management</div>
        <a href="{{ route('agency.host-requests') }}" class="ag-link {{ request()->routeIs('agency.host-requests*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-plus fa-fw"></i><span>Host Request</span>
        </a>
        <a href="{{ route('agency.hosts') }}" class="ag-link {{ request()->routeIs('agency.hosts*') ? 'active' : '' }}">
            <i class="fa-solid fa-users fa-fw"></i><span>Host</span>
        </a>
        <a href="{{ route('agency.live-hosts') }}" class="ag-link {{ request()->routeIs('agency.live-hosts*') ? 'active' : '' }}">
            <i class="fa-solid fa-tower-broadcast fa-fw"></i><span>Live Host</span>
        </a>

        <div class="ag-section">Finance</div>
        <a href="{{ route('agency.payment-methods') }}" class="ag-link {{ request()->routeIs('agency.payment-methods*') ? 'active' : '' }}">
            <i class="fa-regular fa-credit-card fa-fw"></i><span>Payment Method</span>
        </a>
        <a href="{{ route('agency.host-withdrawals') }}" class="ag-link {{ request()->routeIs('agency.host-withdrawals*') ? 'active' : '' }}">
            <i class="fa-solid fa-arrow-down-to-bracket fa-fw"></i><span>Host Withdrawal</span>
        </a>
        <a href="{{ route('agency.withdrawals') }}" class="ag-link {{ request()->routeIs('agency.withdrawals*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-invoice-dollar fa-fw"></i><span>Agency Withdrawal</span>
        </a>
        <a href="{{ route('agency.earnings') }}" class="ag-link {{ request()->routeIs('agency.earnings*') ? 'active' : '' }}">
            <i class="fa-solid fa-layer-group fa-fw"></i><span>Agency Earning</span>
        </a>

        <div class="ag-section">Setting</div>
        <a href="{{ route('agency.profile') }}" class="ag-link {{ request()->routeIs('agency.profile*') ? 'active' : '' }}">
            <i class="fa-solid fa-gear fa-fw"></i><span>Setting</span>
        </a>

        <div class="mt-auto p-3 border-top">
            <a href="{{ route('agency.profile') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none mb-2" style="background: #f5f3ff;">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 36px; height: 36px; background: #7c3aed;">
                    {{ strtoupper(substr($navAgency?->name ?? 'A', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-dark small text-truncate">{{ $navAgency?->name ?? 'Agency' }}</div>
                    <div class="text-muted" style="font-size: 11px;">Agency</div>
                </div>
            </a>
            <form method="POST" action="{{ route('agency.logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm w-100 rounded-3 fw-semibold" style="background: #fff1f2; color: #e11d48;">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Log Out
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="ag-main">
        <header class="ag-topbar">
            <div class="fw-semibold text-muted small">@yield('title', 'Agency Portal')</div>
            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Back to Admin</a>
                @endif
                <a href="{{ route('agency.profile') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 34px; height: 34px; background: #7c3aed;">
                        {{ strtoupper(substr($navAgency?->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="d-none d-sm-block">
                        <div class="fw-bold small lh-1">{{ $navAgency?->name ?? 'Agency' }}</div>
                        <small class="text-muted" style="font-size: 11px;">Agency</small>
                    </div>
                </a>
            </div>
        </header>

        <main class="ag-content">
            @if(session('success'))<div class="alert alert-success border-0 rounded-3 shadow-sm">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger border-0 rounded-3 shadow-sm">{{ session('error') }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
