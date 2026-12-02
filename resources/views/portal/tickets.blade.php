@extends('layouts.portal')

@section('title', 'My Support Tickets - Customer Portal')

@section('content')
<x-breadcrumbs :items="['Support Tickets' => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="saas-card">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">My Support Tickets</h6></div>
            <div class="table-responsive">
                <table class="table table-isp table-hover small mb-0">
                    <thead><tr><th>Ticket #</th><th>Category</th><th>Subject</th><th>Priority</th><th>Status</th><th class="text-end">View</th></tr></thead>
                    <tbody>
                        @forelse($tickets as $tkt)
                            <tr>
                                <td class="fw-bold">{{ $tkt->ticket_number }}</td>
                                <td>{{ $tkt->category?->name }}</td>
                                <td>{{ $tkt->subject }}</td>
                                <td><x-status-badge :status="$tkt->priority" /></td>
                                <td><x-status-badge :status="$tkt->status" /></td>
                                <td class="text-end"><a href="{{ route('portal.tickets.show', $tkt) }}" class="btn btn-light btn-sm border">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state title="No tickets submitted yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3"><x-pagination :paginator="$tickets" /></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-2"></i>Submit Support Ticket</h6>
            <form action="{{ route('portal.tickets.store') }}" method="POST" class="small">
                @csrf
                <div class="mb-2">
                    <label class="form-label fw-semibold">Issue Category *</label>
                    <select name="category_id" class="form-select form-select-sm" required>
                        @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Priority *</label>
                    <select name="priority" class="form-select form-select-sm" required>
                        <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label fw-semibold">Subject *</label><input type="text" name="subject" class="form-control form-control-sm" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">Description *</label><textarea name="description" rows="4" class="form-control form-control-sm" required placeholder="Describe your connectivity or billing issue..."></textarea></div>
                <button type="submit" class="btn btn-navy btn-sm w-100">Submit Ticket</button>
            </form>
        </div>
    </div>
</div>
@endsection
