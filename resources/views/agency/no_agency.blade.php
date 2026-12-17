@extends('layouts.agency')
@section('title', 'No Agency Assigned')
@section('content')
<div class="card agency-card p-5 text-center">
    <i class="fa-solid fa-building-circle-exclamation fa-3x text-warning mb-3"></i>
    <h4 class="fw-bold">No Active Agency Account Found</h4>
    <p class="text-muted">Your account does not currently own an approved Chinchins Live Agency. Please contact Super Admin or apply via the app.</p>
</div>
@endsection
