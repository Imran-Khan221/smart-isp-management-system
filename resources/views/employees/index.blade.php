@extends('layouts.app')

@section('title', 'Employees & HR - Smart ISP')

@section('content')
<x-breadcrumbs :items="['HR & Employees' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Employee Management</h4>
        <div class="text-muted small">Manage ISP staff, roles, salaries, POP assignments, and portal access.</div>
    </div>
    <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addEmployeeModal"><i class="bi bi-person-plus me-1"></i>Add Employee</button>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Code</th><th>Name &amp; Email</th><th>Role</th><th>Department</th><th>POP</th><th>Salary (৳)</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($employees as $emp)
                    <tr>
                        <td class="fw-bold">{{ $emp->employee_code }}</td>
                        <td><div class="fw-semibold">{{ $emp->name }}</div><div class="text-muted" style="font-size: 0.74rem;">{{ $emp->phone }} &bull; {{ $emp->email }}</div></td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ $emp->user?->role?->display_name }}</span></td>
                        <td>{{ $emp->department }}<div class="text-muted" style="font-size: 0.74rem;">{{ $emp->designation }}</div></td>
                        <td>{{ $emp->pop?->name ?? 'HQ' }}</td>
                        <td class="fw-semibold">৳{{ number_format((float) $emp->salary, 0) }}</td>
                        <td><x-status-badge :status="$emp->status" /></td>
                        <td class="text-end"><a href="{{ route('employees.edit', $emp) }}" class="btn btn-light btn-sm border text-primary"><i class="bi bi-pencil"></i> Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No employees found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$employees" /></div>
</div>

<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('employees.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Staff Employee</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2 small">
                <div class="col-md-6"><label class="form-label fw-semibold">Full Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Username *</label><input type="text" name="username" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Phone *</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Role *</label><select name="role_id" class="form-select form-select-sm" required>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->display_name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label fw-semibold">POP</label><select name="pop_id" class="form-select form-select-sm"><option value="">HQ</option>@foreach($pops as $pop)<option value="{{ $pop->id }}">{{ $pop->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Department *</label><input type="text" name="department" class="form-control form-control-sm" value="Network Ops" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Designation *</label><input type="text" name="designation" class="form-control form-control-sm" value="Support Technician" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Monthly Salary (৳) *</label><input type="number" step="0.01" name="salary" class="form-control form-control-sm" value="25000" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Initial Password *</label><input type="password" name="password" class="form-control form-control-sm" minlength="8" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Create Employee</button></div>
        </form>
    </div>
</div>
@endsection
