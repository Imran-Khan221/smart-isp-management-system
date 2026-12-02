@extends('layouts.app')

@section('title', 'Billing & Invoices - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Billing & Invoices' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Billing &amp; Invoice Management</h4>
        <div class="text-muted small">Generate monthly bills, track unpaid/partial/overdue invoices, and collect payments in BDT (৳).</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->hasPermission('invoices.manage'))
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#generateBillsModal"><i class="bi bi-calendar2-plus me-1"></i>Generate Monthly Bills</button>
            <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#singleInvoiceModal"><i class="bi bi-plus-lg me-1"></i>Create Invoice</button>
        @endif
        <a href="{{ route('billing.payments') }}" class="btn btn-success btn-sm"><i class="bi bi-cash-coin me-1"></i>Daily Collection</a>
    </div>
</div>

{{-- Billing Dashboard Summary --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="saas-card p-3">
            <div class="text-muted small">Total / Paid Invoices</div>
            <div class="fs-5 fw-bold mt-1">{{ $summary['total_invoices'] }} <span class="text-success fs-6">({{ $summary['paid_invoices'] }} Paid)</span></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="saas-card p-3">
            <div class="text-muted small">Unpaid / Partial / Overdue</div>
            <div class="fs-5 fw-bold mt-1 text-warning">{{ $summary['unpaid_invoices'] + $summary['partial_invoices'] }} <span class="text-danger fs-6">({{ $summary['overdue_invoices'] }} Overdue)</span></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="saas-card p-3">
            <div class="text-muted small">Monthly Revenue</div>
            <div class="fs-5 fw-bold mt-1 text-success">৳{{ number_format($summary['monthly_revenue'], 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="saas-card p-3">
            <div class="text-muted small">Total Receivable Due</div>
            <div class="fs-5 fw-bold mt-1 text-danger">৳{{ number_format($summary['total_due'], 2) }}</div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="saas-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" class="form-control form-control-sm" placeholder="Invoice #, client name, ID, phone..." value="{{ request('search') }}"></div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['unpaid', 'partial', 'paid', 'overdue', 'void'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="month" name="billing_month" class="form-control form-control-sm" value="{{ request('billing_month') }}"></div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm w-100">Filter</button>
            <a href="{{ route('billing.index') }}" class="btn btn-light btn-sm border"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Client</th>
                    <th>Month</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Due</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="fw-bold"><a href="{{ route('billing.show', $inv) }}" class="text-decoration-none">{{ $inv->invoice_number }}</a></td>
                        <td>
                            <a href="{{ route('clients.show', $inv->client) }}" class="fw-semibold text-dark text-decoration-none">{{ $inv->client?->name }}</a>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $inv->client?->customer_id }}</div>
                        </td>
                        <td>{{ $inv->billing_month }}</td>
                        <td class="fw-semibold">৳{{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="text-success">৳{{ number_format((float) $inv->paid_amount, 2) }}</td>
                        <td class="text-danger fw-bold">৳{{ number_format((float) $inv->due_amount, 2) }}</td>
                        <td>{{ $inv->due_date->format('d M Y') }}</td>
                        <td><x-status-badge :status="$inv->status" /></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('billing.show', $inv) }}" class="btn btn-light btn-sm border" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('billing.print', $inv) }}" target="_blank" class="btn btn-light btn-sm border" title="Print"><i class="bi bi-printer"></i></a>
                            <a href="{{ route('billing.pdf', $inv) }}" class="btn btn-light btn-sm border text-danger" title="PDF"><i class="bi bi-file-pdf"></i></a>
                            @if(auth()->user()->hasPermission('payments.record') && in_array($inv->status, ['unpaid', 'partial', 'overdue']))
                                <a href="{{ route('billing.show', $inv) }}#recordPayment" class="btn btn-success btn-sm">Pay</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty-state title="No invoices found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$invoices" /></div>
</div>

@if(auth()->user()->hasPermission('invoices.manage'))
    {{-- Generate Monthly Bills Modal --}}
    <div class="modal fade" id="generateBillsModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <form action="{{ route('billing.generateMonthly') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Generate Monthly Bills</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body small">
                    <label class="form-label fw-semibold">Billing Month *</label>
                    <input type="month" name="billing_month" class="form-control" value="{{ now()->format('Y-m') }}" required>
                    <div class="text-muted mt-2" style="font-size: 0.76rem;">Generates invoices for all active non-waiver subscriptions that have not been billed for this month yet.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy btn-sm">Generate Now</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Single Custom Invoice Modal --}}
    <div class="modal fade" id="singleInvoiceModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('billing.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Create Custom Invoice</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2 small">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Client *</label>
                        <select name="client_id" class="form-select form-select-sm" required>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Billing Month *</label><input type="month" name="billing_month" class="form-control form-control-sm" value="{{ now()->format('Y-m') }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Due Date *</label><input type="date" name="due_date" class="form-control form-control-sm" value="{{ now()->addDays(7)->toDateString() }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Subtotal (৳) *</label><input type="number" step="0.01" name="subtotal" class="form-control form-control-sm" value="1000" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Discount (৳)</label><input type="number" step="0.01" name="discount" class="form-control form-control-sm" value="0"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Description *</label><input type="text" name="description" class="form-control form-control-sm" value="Monthly Broadband / Installation Charge" required></div>
                    <div class="col-12"><label class="form-label fw-semibold">Notes</label><textarea name="notes" rows="2" class="form-control form-control-sm"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy btn-sm">Create Invoice</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
