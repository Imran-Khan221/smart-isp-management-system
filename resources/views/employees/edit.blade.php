@extends('layouts.app')

@section('title', "Edit {$employee->name} - HR")

@section('content')
<x-breadcrumbs :items="['Employees' => route('employees.index'), $employee->employee_code => null]" />

<div class="saas-card" style="max-width: 720px;">
    <div class="saas-card-header"><h5 class="fw-bold mb-0">Edit Employee: {{ $employee->name }} ({{ $employee->employee_code }})</h5></div>
    <form action="{{ route('employees.update', $employee) }}" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="row g-3 small">
            <div class="col-md-6"><label class="form-label fw-semibold">Full Name</label><input type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}" required></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}"></div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Assigned App User &amp; Role</label>
                @if($employee->user)
                    <select name="role_id" class="form-select">
                        @foreach($roles as $r)<option value="{{ $r->id }}" @selected($employee->user?->role_id == $r->id)>{{ $r->display_name }}</option>@endforeach
                    </select>
                @else
                    <div class="form-control bg-light text-muted">
                        Not assigned yet — <a href="{{ route('system.appUsers') }}" class="fw-semibold">Create App User</a>
                    </div>
                @endif
            </div>
            <div class="col-md-6"><label class="form-label fw-semibold">POP</label><select name="pop_id" class="form-select"><option value="">HQ</option>@foreach($pops as $pop)<option value="{{ $pop->id }}" @selected($employee->pop_id == $pop->id)>{{ $pop->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Department</label><input type="text" name="department" class="form-control" value="{{ old('department', $employee->department) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Designation</label><input type="text" name="designation" class="form-control" value="{{ old('designation', $employee->designation) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Salary (৳)</label><input type="number" step="0.01" name="salary" class="form-control" value="{{ old('salary', $employee->salary) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select">@foreach(['active', 'on_leave', 'inactive'] as $st)<option value="{{ $st }}" @selected($employee->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>@endforeach</select></div>
        </div>
        <div class="mt-4 d-flex gap-2"><button type="submit" class="btn btn-navy">Save Changes</button><a href="{{ route('employees.index') }}" class="btn btn-light border">Cancel</a></div>
    </form>
</div>
@endsection
