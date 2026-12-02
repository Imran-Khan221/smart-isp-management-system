@extends('layouts.app')

@section('title', 'Leave Management - Smart ISP')

@section('content')
<x-breadcrumbs :items="['HR & Employees' => route('employees.index'), 'Leave Management' => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="saas-card">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">Employee Leave Requests</h6></div>
            <div class="table-responsive">
                <table class="table table-isp table-hover small mb-0">
                    <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($leaves as $lv)
                            <tr>
                                <td class="fw-semibold">{{ $lv->employee?->name }}</td>
                                <td class="text-capitalize">{{ $lv->leave_type }}</td>
                                <td>{{ $lv->start_date->format('d M') }} – {{ $lv->end_date->format('d M Y') }}</td>
                                <td>{{ $lv->days }}</td>
                                <td>{{ $lv->reason }}</td>
                                <td><x-status-badge :status="$lv->status" /></td>
                                <td class="text-end text-nowrap">
                                    @if($lv->status === 'pending')
                                        <form action="{{ route('employees.leaves.status', $lv) }}" method="POST" class="d-inline">
                                            @csrf <input type="hidden" name="status" value="approved">
                                            <button class="btn btn-success btn-sm py-0">Approve</button>
                                        </form>
                                        <form action="{{ route('employees.leaves.status', $lv) }}" method="POST" class="d-inline">
                                            @csrf <input type="hidden" name="status" value="rejected">
                                            <button class="btn btn-outline-danger btn-sm py-0">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-empty-state title="No leave requests" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3"><x-pagination :paginator="$leaves" /></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Submit Leave Application</h6>
            <form action="{{ route('employees.leaves.store') }}" method="POST" class="small">
                @csrf
                <div class="mb-2"><label class="form-label fw-semibold">Employee *</label><select name="employee_id" class="form-select form-select-sm" required>@foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach</select></div>
                <div class="mb-2"><label class="form-label fw-semibold">Leave Type *</label><select name="leave_type" class="form-select form-select-sm" required><option value="casual">Casual</option><option value="sick">Sick</option><option value="annual">Annual</option><option value="emergency">Emergency</option></select></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label fw-semibold">From *</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label fw-semibold">To *</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-3"><label class="form-label fw-semibold">Reason *</label><textarea name="reason" rows="2" class="form-control form-control-sm" required></textarea></div>
                <button type="submit" class="btn btn-navy btn-sm w-100">Submit Leave</button>
            </form>
        </div>
    </div>
</div>
@endsection
