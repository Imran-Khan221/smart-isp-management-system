@extends('layouts.portal')

@section('title', "Ticket {$ticket->ticket_number} - Customer Portal")

@section('content')
<x-breadcrumbs :items="['Support Tickets' => route('portal.tickets'), $ticket->ticket_number => null]" />

<div class="saas-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <div class="d-flex gap-2 align-items-center mb-1">
                <span class="fw-bold text-primary">{{ $ticket->ticket_number }}</span>
                <x-status-badge :status="$ticket->status" />
                <x-status-badge :status="$ticket->priority" />
            </div>
            <h5 class="fw-bold mb-0">{{ $ticket->subject }}</h5>
        </div>
        <span class="small text-muted">{{ $ticket->created_at->format('d M Y, h:i A') }}</span>
    </div>
    <p class="mb-0">{{ $ticket->description }}</p>
</div>

<div class="saas-card p-4">
    <h6 class="fw-bold mb-3">Conversation History</h6>
    <div class="d-flex flex-column gap-3 mb-4">
        @forelse($ticket->replies as $reply)
            <div class="p-3 rounded border bg-light small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fw-bold">{{ $reply->user?->name }} <span class="badge bg-secondary-subtle text-secondary">{{ $reply->user?->role?->display_name }}</span></span>
                    <span class="text-muted">{{ $reply->created_at->format('d M Y, h:i A') }}</span>
                </div>
                <div>{{ $reply->message }}</div>
            </div>
        @empty
            <div class="text-muted small">Awaiting staff response.</div>
        @endforelse
    </div>

    @if($ticket->status !== 'closed')
        <form action="{{ route('portal.tickets.reply', $ticket) }}" method="POST" class="small border-top pt-3">
            @csrf
            <div class="mb-2"><label class="form-label fw-semibold">Add Follow-up Reply</label><textarea name="message" rows="3" class="form-control" required></textarea></div>
            <button type="submit" class="btn btn-navy btn-sm">Send Reply</button>
        </form>
    @endif
</div>
@endsection
