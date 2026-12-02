@extends('layouts.app')

@section('title', "Ticket {$ticket->ticket_number} - Smart ISP")

@section('content')
<x-breadcrumbs :items="['Support' => route('support.index'), $ticket->ticket_number => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="fw-bold text-primary">{{ $ticket->ticket_number }}</span>
                        <x-status-badge :status="$ticket->status" />
                        <x-status-badge :status="$ticket->priority" />
                    </div>
                    <h5 class="fw-bold mb-0">{{ $ticket->subject }}</h5>
                </div>
                <div class="text-muted small">{{ $ticket->created_at->format('d M Y, h:i A') }}</div>
            </div>
            <p class="mb-0 text-dark">{{ $ticket->description }}</p>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-chat-dots me-2 text-primary"></i>Ticket Conversation &amp; Updates</h6>
            <div class="d-flex flex-column gap-3 mb-4">
                @forelse($ticket->replies as $reply)
                    <div class="p-3 rounded border {{ $reply->is_internal_note ? 'bg-warning-subtle border-warning' : 'bg-light' }}">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-bold">{{ $reply->user?->name }} <span class="badge bg-secondary-subtle text-secondary">{{ $reply->user?->role?->display_name }}</span>
                                @if($reply->is_internal_note)<span class="badge bg-warning text-dark">Internal Staff Note</span>@endif
                            </span>
                            <span class="text-muted">{{ $reply->created_at->format('d M Y, h:i A') }}</span>
                        </div>
                        <div class="small">{{ $reply->message }}</div>
                        @if($reply->status_changed_to)
                            <div class="mt-1 text-muted" style="font-size: 0.72rem;">Status updated to: <strong>{{ strtoupper(str_replace('_', ' ', $reply->status_changed_to)) }}</strong></div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small">No replies yet.</div>
                @endforelse
            </div>

            @if(auth()->user()->hasPermission('tickets.manage'))
                <form action="{{ route('support.reply', $ticket) }}" method="POST" class="border-top pt-3 small">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Add Reply / Resolution Note *</label>
                        <textarea name="message" rows="3" class="form-control" required placeholder="Type response for customer or internal technical note..."></textarea>
                    </div>
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold mb-1">Update Status</label>
                            <select name="status" class="form-select form-select-sm">
                                @foreach(['open', 'in_progress', 'pending', 'resolved', 'closed'] as $st)
                                    <option value="{{ $st }}" @selected($ticket->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold mb-1">Assign Staff</label>
                            <select name="assigned_to" class="form-select form-select-sm">
                                <option value="">Unassigned</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" @selected($ticket->assigned_to == $emp->id)>{{ $emp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 pt-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_internal_note" value="1" id="internalNote">
                                <label class="form-check-label" for="internalNote">Internal Note (hidden from customer)</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm"><i class="bi bi-send me-1"></i>Post Reply &amp; Update</button>
                </form>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="saas-card p-3 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Ticket Details</h6>
            <div class="mb-2"><span class="text-muted">Customer:</span> <a href="{{ route('clients.show', $ticket->client) }}" class="fw-bold">{{ $ticket->client?->name }}</a> ({{ $ticket->client?->customer_id }})</div>
            <div class="mb-2"><span class="text-muted">Phone:</span> {{ $ticket->client?->phone }}</div>
            <div class="mb-2"><span class="text-muted">POP / Area:</span> {{ $ticket->client?->pop?->name ?? $ticket->client?->area }}</div>
            <div class="mb-2"><span class="text-muted">Category:</span> {{ $ticket->category?->name }}</div>
            <div class="mb-2"><span class="text-muted">Assigned To:</span> {{ $ticket->assignedEmployee?->name ?? 'Unassigned' }}</div>
            <div class="mb-2"><span class="text-muted">SLA Target:</span> {{ $ticket->category?->sla_hours ?? 24 }} hours</div>
        </div>
    </div>
</div>
@endsection
