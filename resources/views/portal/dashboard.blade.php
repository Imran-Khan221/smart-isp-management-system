@extends('layouts.portal')

@section('title', 'Customer Portal - Smart ISP')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Welcome, {{ $client->name }}</h4>
        <div class="text-muted small">Customer ID: <strong>{{ $client->customer_id }}</strong> &bull; Area: {{ $client->area }}</div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="small text-muted">Connection:</span>
        <x-status-badge :status="$client->status" />
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <x-stat-card title="Current Package" :value="$client->package?->name ?? 'N/A'" :subtitle="$client->package ? $client->package->speedLabel() : 'No active plan'" icon="bi-speedometer2" variant="navy" :href="route('portal.package')" />
    </div>
    <div class="col-md-6 col-xl-3">
        <x-stat-card title="Current Monthly Bill" :value="'৳' . number_format((float) ($currentInvoice?->total_amount ?? $client->monthly_fee), 2)" :subtitle="$currentInvoice ? 'Month: ' . $currentInvoice->billing_month : 'Standard monthly fee'" icon="bi-receipt" variant="blue" :href="route('portal.invoices')" />
    </div>
    <div class="col-md-6 col-xl-3">
        <x-stat-card title="Total Due Amount" :value="'৳' . number_format($totalDue, 2)" :subtitle="$totalDue > 0 ? 'Please clear due before due date' : 'All bills settled'" icon="bi-exclamation-circle" :variant="$totalDue > 0 ? 'amber' : 'emerald'" :href="route('portal.invoices')" />
    </div>
    <div class="col-md-6 col-xl-3">
        <x-stat-card title="Last Payment" :value="$lastPayment ? '৳' . number_format((float) $lastPayment->amount, 2) : '৳0.00'" :subtitle="$lastPayment ? $lastPayment->payment_date->format('d M Y') . ' (' . strtoupper($lastPayment->payment_method) . ')' : 'No payments yet'" icon="bi-check2-circle" variant="emerald" :href="route('portal.payments')" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-wallet2 text-success me-2"></i>Recent Payment History</h6>
                <a href="{{ route('portal.payments') }}" class="small text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Receipt #</th><th>Month</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($recentPayments as $pay)
                            <tr>
                                <td><a href="{{ route('portal.payments.receipt', $pay) }}" class="fw-semibold">{{ $pay->receipt_number }}</a></td>
                                <td>{{ $pay->invoice?->billing_month ?? '-' }}</td>
                                <td class="text-uppercase">{{ $pay->payment_method }}</td>
                                <td class="text-end fw-bold text-success">৳{{ number_format((float) $pay->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-life-preserver text-primary me-2"></i>My Support Tickets</h6>
                <a href="{{ route('portal.tickets') }}" class="btn btn-navy btn-sm">Open New Ticket</a>
            </div>
            <div class="list-group list-group-flush small">
                @forelse($recentTickets as $tkt)
                    <a href="{{ route('portal.tickets.show', $tkt) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-primary">{{ $tkt->ticket_number }}</span>
                            <x-status-badge :status="$tkt->status" />
                        </div>
                        <div class="fw-semibold text-dark">{{ $tkt->subject }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ $tkt->category?->name }} &bull; {{ $tkt->created_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <div class="p-4 text-center text-muted">No support tickets submitted.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
