@extends('layouts.app')

@section('title', 'Roles & Permissions - Smart ISP')

@section('content')
<x-breadcrumbs :items="['System' => null, 'Roles & Permissions' => null]" />

<div class="mb-3">
    <h4 class="fw-bold mb-0">Role-Based Access Control (RBAC)</h4>
    <div class="text-muted small">Configure backend permission keys assigned to each staff role. Enforced on every server route.</div>
</div>

<div class="row g-4">
    @foreach($roles as $role)
        <div class="col-lg-6">
            <div class="saas-card h-100">
                <div class="saas-card-header">
                    <div>
                        <h6 class="fw-bold mb-0">{{ $role->display_name }} <span class="badge bg-light text-dark border ms-1">{{ $role->users_count }} users</span></h6>
                        <div class="text-muted" style="font-size: 0.76rem;">{{ $role->description }}</div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">{{ $role->name }}</span>
                </div>
                <form action="{{ route('system.roles.permissions', $role) }}" method="POST" class="p-3 small">
                    @csrf @method('PUT')
                    @if($role->name === 'super_admin')
                        <div class="alert alert-info py-2 small mb-0">Super Admin automatically holds all system permissions.</div>
                    @elseif($role->name === 'customer')
                        <div class="alert alert-secondary py-2 small mb-0">Customer role is strictly isolated to the Customer Self-Service Portal.</div>
                    @else
                        <div class="row g-2 mb-3">
                            @foreach($permissionsByModule as $module => $perms)
                                <div class="col-md-6">
                                    <div class="p-2 border rounded bg-light h-100">
                                        <div class="fw-bold text-uppercase text-muted mb-1" style="font-size: 0.7rem;">{{ $module }}</div>
                                        @foreach($perms as $perm)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                    id="r{{ $role->id }}p{{ $perm->id }}" @checked($role->permissions->contains('id', $perm->id))>
                                                <label class="form-check-label" for="r{{ $role->id }}p{{ $perm->id }}">{{ $perm->display_name }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-navy btn-sm">Update {{ $role->display_name }} Permissions</button>
                    @endif
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
