@extends('layouts.app')

@section('title', "{$client->name} ({$client->customer_id}) - Client Profile")

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), $client->customer_id => null]" />

<div class="saas-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 58px; height: 58px;">
                {{ strtoupper(substr($client->name, 0, 1)) }}
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h4 class="fw-bold mb-0">{{ $client->name }}</h4>
                    <x-status-badge :status="$client->status" />
                    @if($client->is_online)
                        <span class="badge bg-success"><i class="bi bi-circle-fill me-1" style="font-size: 7px;"></i>Online (Connected)</span>
                    @else
                        <span class="badge bg-secondary">Offline</span>
                    @endif
                    @if($client->is_waiver)<span class="badge bg-info-subtle text-info-emphasis">Waiver</span>@endif
                </div>
                <div class="text-muted small mt-1">
                    ID: <strong>{{ $client->customer_id }}</strong> &bull;
                    Phone: <strong>{{ $client->phone }}</strong> &bull;
                    Zone/Area: <strong>{{ $client->zone ?: ($client->area ?: '-') }}</strong> &bull;
                    POP: <strong>{{ $client->pop?->name ?? 'HQ' }}</strong>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(auth()->user()->hasPermission('subscriptions.manage'))
                <a href="{{ route('subscriptions.create', ['client_id' => $client->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Assign / Upgrade Plan</a>
            @endif
            @if(auth()->user()->canPerformAction('clients.manage', 'write'))
                <a href="{{ route('clients.edit', $client) }}" class="btn btn-navy btn-sm"><i class="bi bi-pencil me-1"></i>Edit Client</a>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="saas-card p-3 h-100 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Personal &amp; Address</h6>
            <div class="mb-2"><span class="text-muted">Address:</span> <div class="fw-medium">{{ $client->address ?: '-' }}</div></div>
            <div class="mb-2"><span class="text-muted">Email:</span> <span class="fw-medium">{{ $client->email ?: 'N/A' }}</span></div>
            <div class="mb-2"><span class="text-muted">Zone / Sub-Zone / Box:</span> <span class="fw-medium">{{ $client->zone ?: '-' }} / {{ $client->sub_zone ?: '-' }} / {{ $client->box ?: '-' }}</span></div>
            <div class="mb-2"><span class="text-muted">NID / Reference:</span> <span class="fw-medium">{{ $client->nid_number ?: '-' }} / {{ $client->reference_by ?: '-' }}</span></div>
            <div class="mb-2"><span class="text-muted">Portal Login:</span> <span class="fw-medium">{{ $client->user?->username ?? 'No portal user' }}</span></div>
            <div><span class="text-muted">Installed / Technician:</span> <span class="fw-medium">{{ $client->installation_date?->format('d M Y') ?? '-' }} ({{ $client->assignedTechnician?->name ?? 'Unassigned' }})</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="saas-card p-3 h-100 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-router me-2 text-info"></i>Technical &amp; Network</h6>
            <div class="mb-2"><span class="text-muted">Package:</span> <span class="fw-bold text-primary">{{ $client->package?->name ?? 'None' }}</span></div>
            <div class="mb-2"><span class="text-muted">Monthly Fee / Discount:</span> <span class="fw-bold">৳{{ number_format((float) $client->monthly_fee, 2) }}</span> (Disc: ৳{{ number_format((float) ($client->discount_amount ?? 0), 2) }})</div>
            <div class="mb-2"><span class="text-muted">Connection / Cable:</span> <span class="fw-medium">{{ $client->connection_type ?: '-' }} ({{ $client->cable_type ?: 'Standard' }})</span></div>
            <div class="mb-2"><span class="text-muted">PPPoE User:</span> <code>{{ $client->pppoe_username ?: '-' }}</code></div>
            <div class="mb-2"><span class="text-muted">Router:</span> <span class="fw-medium">{{ $client->server?->name ?? 'N/A' }}</span></div>
            <div class="mb-2"><span class="text-muted">IP / MAC:</span> <span class="fw-medium">{{ $client->ip_address ?: '-' }} / {{ $client->mac_address ?: '-' }}</span></div>
            <div><span class="text-muted">Uptime / Expire Date:</span> <span class="fw-medium">{{ $client->session_uptime ?: '-' }} / {{ $client->expire_date?->format('d M Y') ?? '-' }}</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="saas-card p-3 h-100 small">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-wallet2 me-2 text-success"></i>Financial Summary</h6>
            @php
                $totalBilled = $client->invoices->sum('total_amount');
                $totalPaid = $client->payments->sum('amount');
                $totalDue = $client->invoices->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');
            @endphp
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Billed:</span> <span class="fw-semibold">৳{{ number_format((float) $totalBilled, 2) }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Paid:</span> <span class="fw-bold text-success">৳{{ number_format((float) $totalPaid, 2) }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Current Due:</span> <span class="fw-bold text-danger">৳{{ number_format((float) $totalDue, 2) }}</span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Open Tickets:</span> <span class="fw-semibold">{{ $client->tickets->whereNotIn('status', ['resolved', 'closed'])->count() }}</span></div>
        </div>
    </div>
</div>

{{-- Tabbed History: Subscriptions, Invoices, Payments, Support --}}
<div class="saas-card">
    <ul class="nav nav-tabs px-3 pt-2" role="tablist">
        <li class="nav-item"><button class="nav-link active small fw-semibold" data-bs-toggle="tab" data-bs-target="#tabInvoices" type="button">Billing History ({{ $client->invoices->count() }})</button></li>
        <li class="nav-item"><button class="nav-link small fw-semibold" data-bs-toggle="tab" data-bs-target="#tabPayments" type="button">Payment History ({{ $client->payments->count() }})</button></li>
        <li class="nav-item"><button class="nav-link small fw-semibold" data-bs-toggle="tab" data-bs-target="#tabSubs" type="button">Subscriptions ({{ $client->subscriptions->count() }})</button></li>
        <li class="nav-item"><button class="nav-link small fw-semibold" data-bs-toggle="tab" data-bs-target="#tabTickets" type="button">Support History ({{ $client->tickets->count() }})</button></li>
    </ul>
    <div class="tab-content p-3">
        <div class="tab-pane fade show active" id="tabInvoices">
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Invoice #</th><th>Month</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($client->invoices as $inv)
                            <tr>
                                <td class="fw-semibold">{{ $inv->invoice_number }}</td>
                                <td>{{ $inv->billing_month }}</td>
                                <td>৳{{ number_format((float) $inv->total_amount, 2) }}</td>
                                <td class="text-success">৳{{ number_format((float) $inv->paid_amount, 2) }}</td>
                                <td class="text-danger fw-semibold">৳{{ number_format((float) $inv->due_amount, 2) }}</td>
                                <td><x-status-badge :status="$inv->status" /></td>
                                <td class="text-end"><a href="{{ route('billing.show', $inv) }}" class="btn btn-light btn-sm border">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No invoices yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="tabPayments">
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Receipt #</th><th>Invoice #</th><th>Method</th><th>Tx ID</th><th>Amount</th><th>Date</th><th class="text-end">Receipt</th></tr></thead>
                    <tbody>
                        @forelse($client->payments as $pay)
                            <tr>
                                <td class="fw-semibold">{{ $pay->receipt_number }}</td>
                                <td>{{ $pay->invoice?->invoice_number }}</td>
                                <td class="text-uppercase">{{ $pay->payment_method }}</td>
                                <td>{{ $pay->transaction_id ?: '-' }}</td>
                                <td class="text-success fw-bold">৳{{ number_format((float) $pay->amount, 2) }}</td>
                                <td>{{ $pay->payment_date->format('d M Y, h:i A') }}</td>
                                <td class="text-end"><a href="{{ route('billing.receipt', $pay) }}" class="btn btn-light btn-sm border">Print</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="tabSubs">
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Package</th><th>Cycle</th><th>Agreed Price</th><th>Start</th><th>Expiry</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($client->subscriptions as $sub)
                            <tr>
                                <td class="fw-semibold">{{ $sub->package?->name }}</td>
                                <td class="text-capitalize">{{ $sub->billing_cycle }}</td>
                                <td>৳{{ number_format((float) $sub->agreed_price, 2) }}</td>
                                <td>{{ $sub->start_date->format('d M Y') }}</td>
                                <td>{{ $sub->expiry_date->format('d M Y') }}</td>
                                <td><x-status-badge :status="$sub->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No subscriptions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="tabTickets">
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Ticket #</th><th>Category</th><th>Subject</th><th>Priority</th><th>Status</th><th class="text-end">Open</th></tr></thead>
                    <tbody>
                        @forelse($client->tickets as $tkt)
                            <tr>
                                <td class="fw-semibold">{{ $tkt->ticket_number }}</td>
                                <td>{{ $tkt->category?->name }}</td>
                                <td>{{ $tkt->subject }}</td>
                                <td><x-status-badge :status="$tkt->priority" /></td>
                                <td><x-status-badge :status="$tkt->status" /></td>
                                <td class="text-end"><a href="{{ route('support.show', $tkt) }}" class="btn btn-light btn-sm border">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No support tickets.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
