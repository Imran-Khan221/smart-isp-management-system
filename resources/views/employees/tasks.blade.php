@extends('layouts.app')

@section('title', 'Field & Technical Tasks - Smart ISP')

@section('content')
<x-breadcrumbs :items="['HR & Employees' => route('employees.index'), 'Task Management' => null]" />

<div class="row g-4">
    <div class="{{ $canManageAll ? 'col-lg-8' : 'col-12' }}">
        <div class="saas-card">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">{{ $canManageAll ? 'Assigned Field & Network Tasks' : 'My Assigned Technical Tasks' }}</h6></div>
            <div class="table-responsive">
                <table class="table table-isp table-hover small mb-0">
                    <thead><tr><th>Task</th><th>Technician</th><th>Client</th><th>Priority</th><th>Due</th><th>Status</th><th class="text-end">Update</th></tr></thead>
                    <tbody>
                        @forelse($tasks as $task)
                            <tr>
                                <td class="fw-semibold">{{ $task->title }}<div class="text-muted" style="font-size: 0.74rem;">{{ $task->description }}</div></td>
                                <td>{{ $task->employee?->name }}</td>
                                <td>{{ $task->client?->customer_id ?? '-' }}</td>
                                <td><x-status-badge :status="$task->priority" /></td>
                                <td>{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                                <td><x-status-badge :status="$task->status" /></td>
                                <td class="text-end">
                                    <form action="{{ route('employees.tasks.status', $task) }}" method="POST" class="d-inline">
                                        @csrf
                                        <select name="status" class="form-select form-select-sm" style="min-width: 132px;" onchange="this.form.submit()">
                                            @foreach(['pending', 'in_progress', 'completed'] as $st)
                                                <option value="{{ $st }}" @selected($task->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-empty-state title="No tasks assigned" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3"><x-pagination :paginator="$tasks" /></div>
        </div>
    </div>
    @if($canManageAll)
        <div class="col-lg-4">
            <div class="saas-card p-4">
                <h6 class="fw-bold mb-3">Assign New Task</h6>
                <form action="{{ route('employees.tasks.store') }}" method="POST" class="small">
                    @csrf
                    <div class="mb-2"><label class="form-label fw-semibold">Staff / Technician *</label><select name="employee_id" class="form-select form-select-sm" required>@foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label fw-semibold">Client (Optional)</label><select name="client_id" class="form-select form-select-sm"><option value="">General</option>@foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label fw-semibold">Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label fw-semibold">Priority</label><select name="priority" class="form-select form-select-sm"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></div>
                        <div class="col-6"><label class="form-label fw-semibold">Due Date</label><input type="date" name="due_date" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                    <button type="submit" class="btn btn-navy btn-sm w-100">Assign Task</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
