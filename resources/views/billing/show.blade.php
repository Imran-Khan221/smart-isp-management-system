@extends('layouts.app')

@section('title', "Invoice {$invoice->invoice_number} - Smart ISP")

@section('content')
<x-breadcrumbs :items="['Billing' => route('billing.index'), $invoice->invoice_number => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="saas-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-3 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">{{ $invoice->invoice_number }}</h4>
                    <div class="text-muted small">
                        Billing Period: {{ $invoice->billing_period_start->format('d M Y') }} – {{ $invoice->billing_period_end->format('d M Y') }}
                        &bull; Due Date: <strong>{{ $invoice->due_date->format('d M Y') }}</strong>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <x-status-badge :status="$invoice->status" />
                    <a href="{{ route('billing.print', $invoice) }}" target="_blank" class="btn btn-light btn-sm border"><i class="bi bi-printer me-1"></i>Print</a>
                    <a href="{{ route('billing.pdf', $invoice) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                </div>
            </div>

            <div class="row g-3 mb-4 small">
                <div class="col-sm-6">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Billed To</div>
                    <div class="fw-bold fs-6">{{ $invoice->client?->name }}</div>
                    <div>ID: {{ $invoice->client?->customer_id }} &bull; {{ $invoice->client?->phone }}</div>
                    <div class="text-muted">{{ $invoice->client?->address }}</div>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Service Details</div>
                    <div>Package: <strong>{{ $invoice->client?->package?->name ?? 'Broadband Service' }}</strong></div>
                    <div>POP: {{ $invoice->client?->pop?->name ?? 'Core' }}</div>
                    <div>Invoice Date: {{ $invoice->invoice_date->format('d M Y') }}</div>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-bordered small mb-0">
                    <thead class="table-light">
                        <tr><th>Description</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items as $item)
                            <tr>
                                <td>{{ $item->description }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">৳{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="text-end fw-semibold">৳{{ number_format((float) $item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end">৳{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
                        <tr><th colspan="3" class="text-end">Discount</th><td class="text-end">- ৳{{ number_format((float) $invoice->discount, 2) }}</td></tr>
                        <tr><th colspan="3" class="text-end">Total Payable</th><td class="text-end fw-bold">৳{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
                        <tr><th colspan="3" class="text-end text-success">Paid Amount</th><td class="text-end text-success fw-bold">৳{{ number_format((float) $invoice->paid_amount, 2) }}</td></tr>
                        <tr class="table-light"><th colspan="3" class="text-end text-danger">Remaining Due</th><td class="text-end text-danger fw-bold fs-6">৳{{ number_format((float) $invoice->due_amount, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <h6 class="fw-bold small text-uppercase text-muted mt-4 mb-2">Payment History for This Invoice</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover small mb-0">
                    <thead><tr><th>Receipt #</th><th>Method</th><th>Tx ID</th><th>Date</th><th>Received By</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody>
                        @forelse($invoice->payments as $pay)
                            <tr>
                                <td class="fw-semibold">{{ $pay->receipt_number }}</td>
                                <td class="text-uppercase">{{ $pay->payment_method }}</td>
                                <td>{{ $pay->transaction_id ?: '-' }}</td>
                                <td>{{ $pay->payment_date->format('d M Y, h:i A') }}</td>
                                <td>{{ $pay->receiver?->name }}</td>
                                <td class="text-end fw-bold text-success">৳{{ number_format((float) $pay->amount, 2) }}</td>
                                <td class="text-end"><a href="{{ route('billing.receipt', $pay) }}" class="btn btn-light btn-sm border py-0">Receipt</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No payments recorded against this invoice yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if(auth()->user()->hasPermission('payments.record') && in_array($invoice->status, ['unpaid', 'partial', 'overdue']))
            <div class="saas-card p-4 mb-3" id="recordPayment">
                <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin text-success me-2"></i>Record Payment</h6>
                <form action="{{ route('billing.payments.store') }}" method="POST" class="small">
                    @csrf
                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount (BDT ৳) *</label>
                        <input type="number" step="0.01" max="{{ $invoice->due_amount }}" min="0.01" name="amount" class="form-control" value="{{ old('amount', $invoice->due_amount) }}" required>
                        <div class="text-muted mt-1" style="font-size: 0.74rem;">Max payable due: ৳{{ number_format((float) $invoice->due_amount, 2) }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash (MFS)</option>
                            <option value="nagad">Nagad (MFS)</option>
                            <option value="rocket">Rocket (MFS)</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Transaction ID (for MFS / Bank)</label>
                        <input type="text" name="transaction_id" class="form-control" value="{{ old('transaction_id') }}" placeholder="e.g. BKASH-981234">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Date</label>
                        <input type="datetime-local" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" rows="2" class="form-control"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">Confirm &amp; Record Payment</button>
                </form>
            </div>
        @endif

        @if(auth()->user()->hasPermission('invoices.manage') && (float) $invoice->paid_amount == 0 && $invoice->status !== 'void')
            <div class="saas-card p-3">
                <form action="{{ route('billing.void', $invoice) }}" method="POST" data-confirm="Void invoice {{ $invoice->invoice_number }}? This cannot be undone.">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Void Unpaid Invoice</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
