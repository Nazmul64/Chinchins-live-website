@extends('layouts.agency')
@section('title', 'No Agency Assigned')

@section('content')
<div class="ag-card p-5 text-center mx-auto" style="max-width: 520px;">
    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;background:#f5f3ff;color:#7c3aed;">
        <i class="fa-solid fa-building-user fs-3"></i>
    </div>
    <h4 class="fw-bold mb-2">No Agency Account Found</h4>
    <p class="text-muted small mb-4">Your account is not linked to an active Agency yet. Please create an agency from the Super Admin panel or contact support.</p>
    @if(auth()->user()?->isSuperAdmin())
        <a href="{{ route('admin.host-agency.agencies') }}" class="btn btn-primary rounded-pill px-4" style="background:#7c3aed;border:none;">
            Create Agency in Admin Panel
        </a>
    @endif
</div>
@endsection
