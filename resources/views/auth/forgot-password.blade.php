@extends('layouts.guest')

@section('title', 'Forgot Password - Smart ISP')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center bg-light p-4">
    <div class="saas-card p-4 p-md-5 w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <x-brand-logo :size="40" :showText="true" :light="false" />
        </div>
        <h5 class="fw-bold mb-1">Reset Password</h5>
        <p class="text-muted small mb-4">Enter your registered email address to request a password reset link.</p>

        <x-alert />

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="name@smartisp.local">
            </div>
            <button type="submit" class="btn btn-navy w-100 mb-3">Send Reset Link</button>
            <div class="text-center">
                <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
            </div>
        </form>
    </div>
</div>
@endsection
