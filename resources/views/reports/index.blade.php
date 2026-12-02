@extends('layouts.app')

@section('title', 'Reports & Analytics - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Reports & Analytics' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">ISP Financial &amp; Operational Reports</h4>
        <div class="text-muted small">Real-time database billing summaries, overdue receivables, POP growth, and CSV export.</div>
    </div>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
            <button type="submit" class="btn btn-navy btn-sm">Apply</button>
        </form>
        <a href="{{ route('reports.exportDue') }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export Due Bills CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="saas-card p-3"><div class="text-muted small">Billed ({{ $month }})</div><div class="fs-4 fw-bold">৳{{ number_format($financial['billed_month'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="saas-card p-3"><div class="text-muted small">Collected ({{ $month }})</div><div class="fs-4 fw-bold text-success">৳{{ number_format($financial['collected_month'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="saas-card p-3"><div class="text-muted small">Outstanding Due</div><div class="fs-4 fw-bold text-danger">৳{{ number_format($financial['due_total'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="saas-card p-3"><div class="text-muted small">Overdue Invoices</div><div class="fs-4 fw-bold text-warning">{{ $financial['overdue_count'] }}</div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">Collection by Payment Method</h6></div>
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>Method</th><th>Transactions</th><th class="text-end">Total Amount</th></tr></thead>
                    <tbody>
                        @foreach($paymentByMethod as $row)
                            <tr>
                                <td class="text-uppercase fw-semibold">{{ $row->payment_method }}</td>
                                <td>{{ $row->tx_count }}</td>
                                <td class="text-end fw-bold text-success">৳{{ number_format((float) $row->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">POP Area Client Distribution</h6></div>
            <div class="table-responsive">
                <table class="table table-hover small mb-0">
                    <thead><tr><th>POP</th><th>Area</th><th>Active Clients</th><th>Total Clients</th></tr></thead>
                    <tbody>
                        @foreach($areaSummary as $pop)
                            <tr>
                                <td class="fw-semibold">{{ $pop->name }}</td>
                                <td>{{ $pop->area }}</td>
                                <td class="text-success fw-bold">{{ $pop->active_clients_count }}</td>
                                <td>{{ $pop->total_clients_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">Top Due &amp; Overdue Invoices</h6></div>
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Invoice #</th><th>Client</th><th>Phone</th><th>Month</th><th>Due Date</th><th>Due Amount</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($dueInvoices as $inv)
                    <tr>
                        <td><a href="{{ route('billing.show', $inv) }}" class="fw-bold text-decoration-none">{{ $inv->invoice_number }}</a></td>
                        <td>{{ $inv->client?->name }} ({{ $inv->client?->customer_id }})</td>
                        <td>{{ $inv->client?->phone }}</td>
                        <td>{{ $inv->billing_month }}</td>
                        <td>{{ $inv->due_date->format('d M Y') }}</td>
                        <td class="text-danger fw-bold">৳{{ number_format((float) $inv->due_amount, 2) }}</td>
                        <td><x-status-badge :status="$inv->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Zero outstanding dues!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
