@extends('layouts.portal')

@section('title', 'My Profile - Customer Portal')

@section('content')
<x-breadcrumbs :items="['My Profile' => null]" />

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card p-4 h-100 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Subscriber Details</h6>
            <div class="mb-2"><span class="text-muted">Customer ID:</span> <strong>{{ $client->customer_id }}</strong></div>
            <div class="mb-2"><span class="text-muted">Name:</span> <strong>{{ $client->name }}</strong></div>
            <div class="mb-2"><span class="text-muted">Phone:</span> {{ $client->phone }}</div>
            <div class="mb-2"><span class="text-muted">Email:</span> {{ $client->email ?: '-' }}</div>
            <div class="mb-2"><span class="text-muted">Address:</span> {{ $client->address }}, {{ $client->area }}</div>
            <div class="mb-2"><span class="text-muted">POP Hub:</span> {{ $client->pop?->name ?? '-' }}</div>
            <div><span class="text-muted">PPPoE Username:</span> <code>{{ $client->pppoe_username ?: '-' }}</code></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="saas-card p-4 h-100 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Change Portal Password</h6>
            <form action="{{ route('portal.password.update') }}" method="POST">
                @csrf @method('PUT')
                <div class="mb-3"><label class="form-label fw-semibold">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">New Password (min 8 chars)</label><input type="password" name="password" class="form-control" required minlength="8"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Confirm New Password</label><input type="password" name="password_confirmation" class="form-control" required minlength="8"></div>
                <button type="submit" class="btn btn-navy btn-sm">Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
