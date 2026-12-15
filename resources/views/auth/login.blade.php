@extends('layouts.guest')

@section('title', 'Sign In - Smart ISP Management System')

@section('content')
<div class="auth-split">
    <div class="col-lg-5 d-none d-lg-flex auth-brand-panel flex-column justify-content-center align-items-center p-5 text-center">
        <div class="position-relative z-1" style="max-width: 380px;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white shadow-lg mb-4" style="width: 112px; height: 112px;">
                <x-brand-logo :size="62" :showText="false" :light="false" />
            </div>
            <h2 class="fw-bold mb-2">SMART ISP</h2>
            <p class="text-white-50 mb-4">Complete ISP Billing, MikroTik Network &amp; Customer Care Platform for Bangladesh</p>
            <div class="row g-2 text-start small">
                <div class="col-6">
                    <div class="p-2 rounded bg-white bg-opacity-10 border border-white border-opacity-10">
                        <i class="bi bi-shield-check text-info me-1"></i> RBAC Security
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 rounded bg-white bg-opacity-10 border border-white border-opacity-10">
                        <i class="bi bi-receipt text-success me-1"></i> BDT Billing
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 rounded bg-white bg-opacity-10 border border-white border-opacity-10">
                        <i class="bi bi-router text-info me-1"></i> MikroTik Sync
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 rounded bg-white bg-opacity-10 border border-white border-opacity-10">
                        <i class="bi bi-headset text-success me-1"></i> Support Desk
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5 bg-light">
        <div class="w-100" style="max-width: 440px;">
            <div class="d-lg-none text-center mb-4">
                <x-brand-logo :size="44" :showText="true" :light="false" />
            </div>

            <div class="saas-card p-4 p-md-5">
                <h3 class="fw-bold text-dark mb-1">Login To Your Account</h3>
                <p class="text-muted small mb-4">Sign in with your username or email address.</p>

                <x-alert />

                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="login" class="form-label small fw-semibold">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-navy text-white border-0" style="background: var(--isp-navy);"><i class="bi bi-person-fill"></i></span>
                            <input type="text" id="login" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" placeholder="e.g. admin or admin@smartisp.local" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text text-white border-0" style="background: var(--isp-navy);"><i class="bi bi-key-fill"></i></span>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small" for="remember">Remember Me</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none fw-medium">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </button>
                </form>

                @if(app()->environment('local'))
                    <hr class="my-4">
                    <div class="small">
                        <div class="fw-semibold text-muted mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-lightning-charge text-warning me-1"></i>Demo Quick-Fill (Local Only)</span>
                            <span class="badge bg-light text-dark border">Pass: SmartISP@2026</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach(['superadmin' => 'Super Admin', 'admin' => 'Admin', 'accountant' => 'Accountant', 'support' => 'Support', 'technician' => 'Technician', 'pop_mirpur' => 'POP User', 'customer' => 'Customer'] as $u => $label)
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.74rem;"
                                    onclick="document.getElementById('login').value='{{ $u }}'; document.getElementById('password').value='SmartISP@2026';">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
