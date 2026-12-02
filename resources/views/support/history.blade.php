@extends('layouts.app')

@section('title', 'Support History - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Support' => route('support.index'), 'Resolved & Closed History' => null]" />

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">Resolved &amp; Closed Support Tickets</h6></div>
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Ticket #</th><th>Client</th><th>Category</th><th>Subject</th><th>Assigned</th><th>Status</th><th>Resolved</th><th class="text-end">View</th></tr></thead>
            <tbody>
                @forelse($tickets as $tkt)
                    <tr>
                        <td class="fw-bold">{{ $tkt->ticket_number }}</td>
                        <td>{{ $tkt->client?->name }}</td>
                        <td>{{ $tkt->category?->name }}</td>
                        <td>{{ $tkt->subject }}</td>
                        <td>{{ $tkt->assignedEmployee?->name ?? '-' }}</td>
                        <td><x-status-badge :status="$tkt->status" /></td>
                        <td>{{ $tkt->resolved_at?->format('d M Y') ?? $tkt->updated_at->format('d M Y') }}</td>
                        <td class="text-end"><a href="{{ route('support.show', $tkt) }}" class="btn btn-light btn-sm border">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No closed tickets yet" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$tickets" /></div>
</div>
@endsection
