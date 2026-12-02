@extends('layouts.guest')

@section('title', 'Set New Password - Smart ISP')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center bg-light p-4">
    <div class="saas-card p-4 p-md-5 w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <x-brand-logo :size="40" :showText="true" :light="false" />
        </div>
        <h5 class="fw-bold mb-1">Create New Password</h5>
        <p class="text-muted small mb-4">Choose a strong password of at least 8 characters.</p>

        <x-alert />

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password</label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Confirm Password</label>
                <input type="password" name="password_confirmation" class="form-control" required minlength="8">
            </div>
            <button type="submit" class="btn btn-navy w-100">Reset Password</button>
        </form>
    </div>
</div>
@endsection
