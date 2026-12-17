@extends('layouts.auth')

@section('title', 'Admin Forgot Password')

@section('content')
<div class="auth-card">
    <div class="auth-card-header">
        <a href="{{ route('admin.login') }}" class="auth-logo">
            <i class="fa-solid fa-key"></i> Admin Password Reset
        </a>
        <p class="auth-subtitle">
            @if (session('otp_sent_email') || old('otp_step'))
                Enter the 6-digit OTP sent to your admin email and choose a new password.
            @else
                Enter your registered admin email to receive a 6-digit verification code.
            @endif
        </p>
    </div>

    <div class="auth-card-body">
        @if (session('status'))
            <div style="background: #ecfdf5; color: #065f46; padding: 10px; border-radius: 6px; font-size: 0.85rem; margin-bottom: 16px;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="background: #fef2f2; color: #991b1b; padding: 10px; border-radius: 6px; font-size: 0.85rem; margin-bottom: 16px;">
                <ul style="padding-left: 18px; margin: 0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $activeEmail = session('otp_sent_email') ?? old('email');
            $isStep2 = !empty(session('otp_sent_email')) || old('otp_step') == '1';
        @endphp

        @if (!$isStep2)
            <form method="POST" action="{{ route('admin.password.send') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Admin Email Address</label>
                    <div class="input-group">
                        <i class="fa-regular fa-envelope input-icon"></i>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            placeholder="admin@chinchins.live"
                        >
                    </div>
                </div>

                <button type="submit" class="btn-primary-auth">
                    <i class="fa-solid fa-paper-plane" style="margin-right: 6px;"></i> Send 6-Digit Reset Code
                </button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.password.reset') }}">
                @csrf
                <input type="hidden" name="otp_step" value="1">

                <div class="form-group">
                    <label class="form-label" for="email">Admin Email</label>
                    <div class="input-group">
                        <i class="fa-regular fa-envelope input-icon"></i>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="{{ $activeEmail }}"
                            readonly
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="code">6-Digit OTP Code</label>
                    <div class="input-group">
                        <i class="fa-solid fa-shield-halved input-icon"></i>
                        <input
                            type="text"
                            id="code"
                            name="code"
                            class="form-control"
                            maxlength="6"
                            required
                            autofocus
                            placeholder="Enter 6-digit code"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">New Password</label>
                    <div class="input-group">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            minlength="6"
                            placeholder="At least 6 characters"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Confirm New Password</label>
                    <div class="input-group">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            required
                            minlength="6"
                            placeholder="Re-enter new password"
                        >
                    </div>
                </div>

                <button type="submit" class="btn-primary-auth">
                    <i class="fa-solid fa-check-circle" style="margin-right: 6px;"></i> Reset Admin Password
                </button>
            </form>
        @endif

        <div style="text-align: center; margin-top: 16px;">
            <a href="{{ route('admin.login') }}" style="color: var(--primary); text-decoration: none; font-size: 0.85rem;">
                <i class="fa-solid fa-arrow-left" style="margin-right: 4px;"></i> Back to Admin Login
            </a>
        </div>
    </div>
</div>
@endsection
