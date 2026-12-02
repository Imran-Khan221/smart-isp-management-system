@extends('layouts.app')

@section('title', 'Client Support Tickets - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Support & Ticketing' => null, 'Client Support' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Support &amp; Ticketing Desk</h4>
        <div class="text-muted small">Track customer complaints, assign field technicians, and update ticket statuses.</div>
    </div>
    @if(auth()->user()->hasPermission('tickets.manage'))
        <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#createTicketModal"><i class="bi bi-plus-lg me-1"></i>Create Ticket</button>
    @endif
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" class="form-control form-control-sm" placeholder="Ticket #, subject, client..." value="{{ request('search') }}"></div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                @foreach(['open', 'in_progress', 'pending', 'resolved', 'closed'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-select form-select-sm">
                <option value="">All Priority</option>
                @foreach(['low', 'medium', 'high', 'urgent'] as $pr)
                    <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm w-100">Filter</button>
            <a href="{{ route('support.index') }}" class="btn btn-light btn-sm border"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr><th>Ticket #</th><th>Client</th><th>Category</th><th>Subject</th><th>Priority</th><th>Assigned To</th><th>Status</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($tickets as $tkt)
                    <tr>
                        <td class="fw-bold"><a href="{{ route('support.show', $tkt) }}" class="text-decoration-none">{{ $tkt->ticket_number }}</a></td>
                        <td>{{ $tkt->client?->name }} <div class="text-muted" style="font-size: 0.74rem;">{{ $tkt->client?->customer_id }}</div></td>
                        <td>{{ $tkt->category?->name }}</td>
                        <td><a href="{{ route('support.show', $tkt) }}" class="text-dark fw-semibold text-decoration-none">{{ $tkt->subject }}</a></td>
                        <td><x-status-badge :status="$tkt->priority" /></td>
                        <td>{{ $tkt->assignedEmployee?->name ?? 'Unassigned' }}</td>
                        <td><x-status-badge :status="$tkt->status" /></td>
                        <td class="text-end"><a href="{{ route('support.show', $tkt) }}" class="btn btn-light btn-sm border">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No support tickets found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$tickets" /></div>
</div>

@if(auth()->user()->hasPermission('tickets.manage'))
    <div class="modal fade" id="createTicketModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('support.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Create Support Ticket</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2 small">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Client *</label>
                        <select name="client_id" class="form-select form-select-sm" required>
                            @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category_id" class="form-select form-select-sm" required>
                            @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Priority *</label>
                        <select name="priority" class="form-select form-select-sm" required>
                            <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Assign Staff / Technician</label>
                        <select name="assigned_to" class="form-select form-select-sm">
                            <option value="">Unassigned</option>
                            @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->designation }})</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label fw-semibold">Subject *</label><input type="text" name="subject" class="form-control form-control-sm" required></div>
                    <div class="col-12"><label class="form-label fw-semibold">Description *</label><textarea name="description" rows="3" class="form-control form-control-sm" required></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy btn-sm">Create Ticket</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
