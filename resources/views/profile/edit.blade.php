@extends(auth()->user()->isCustomer() ? 'layouts.portal' : 'layouts.app')

@section('title', 'Profile & Password - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Profile & Security' => null]" />

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-circle me-2 text-primary"></i>Account Profile</h6>
                <span class="badge bg-primary-subtle text-primary">{{ $user->role?->display_name }}</span>
            </div>
            <div class="p-4">
                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" class="form-control bg-light" value="{{ $user->username }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                    </div>
                    <button type="submit" class="btn btn-navy">Save Profile Changes</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock me-2 text-success"></i>Change Password</h6>
            </div>
            <div class="p-4">
                <form action="{{ route('profile.password') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password (min 8 chars)</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-success">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
