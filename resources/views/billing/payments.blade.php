@extends('layouts.app')

@section('title', 'Daily Bill Collection & Payment History - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Billing' => route('billing.index'), 'Payments & Collection' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Daily Bill Collection &amp; Payment History</h4>
        <div class="text-muted small">Record full or partial payments via Cash, Bank, bKash, Nagad, or Rocket.</div>
    </div>
    @if(auth()->user()->hasPermission('payments.record'))
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
            <i class="bi bi-cash-coin me-1"></i>Record Payment
        </button>
    @endif
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="saas-card p-3 d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Selected Day Collection</div><div class="fs-4 fw-bold text-success">৳{{ number_format($dailyTotal, 2) }}</div></div>
            <i class="bi bi-calendar-check fs-2 text-success opacity-50"></i>
        </div>
    </div>
    <div class="col-md-6">
        <div class="saas-card p-3 d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">This Month Total Collection</div><div class="fs-4 fw-bold text-primary">৳{{ number_format($monthlyTotal, 2) }}</div></div>
            <i class="bi bi-wallet2 fs-2 text-primary opacity-50"></i>
        </div>
    </div>
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" class="form-control form-control-sm" placeholder="Receipt #, Tx ID, client..." value="{{ request('search') }}"></div>
        <div class="col-md-3">
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">All Methods</option>
                @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'other'] as $m)
                    <option value="{{ $m }}" @selected(request('payment_method') === $m)>{{ strtoupper($m) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}"></div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm w-100">Filter</button>
            <a href="{{ route('billing.payments') }}" class="btn btn-light btn-sm border"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Client</th>
                    <th>Invoice #</th>
                    <th>Method</th>
                    <th>Tx ID</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Received By</th>
                    <th class="text-end">Receipt</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td class="fw-bold">{{ $pay->receipt_number }}</td>
                        <td>{{ $pay->client?->name }} <span class="text-muted">({{ $pay->client?->customer_id }})</span></td>
                        <td><a href="{{ route('billing.show', $pay->invoice) }}" class="text-decoration-none">{{ $pay->invoice?->invoice_number }}</a></td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $pay->payment_method }}</span></td>
                        <td>{{ $pay->transaction_id ?: '-' }}</td>
                        <td class="fw-bold text-success">৳{{ number_format((float) $pay->amount, 2) }}</td>
                        <td>{{ $pay->payment_date->format('d M Y, h:i A') }}</td>
                        <td>{{ $pay->receiver?->name }}</td>
                        <td class="text-end"><a href="{{ route('billing.receipt', $pay) }}" class="btn btn-light btn-sm border"><i class="bi bi-printer"></i> Receipt</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty-state title="No payments found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$payments" /></div>
</div>

@if(auth()->user()->hasPermission('payments.record'))
    <div class="modal fade" id="recordPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('billing.payments.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Record Customer Payment</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2 small">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Select Due Invoice *</label>
                        <select name="invoice_id" id="modalInvoiceSelect" class="form-select form-select-sm" required>
                            <option value="" data-due="">Select an unpaid/partial invoice...</option>
                            @foreach($openInvoices as $inv)
                                <option value="{{ $inv->id }}" data-due="{{ $inv->due_amount }}">{{ $inv->invoice_number }} - {{ $inv->client?->name }} (Due: ৳{{ number_format((float) $inv->due_amount, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Amount (৳) *</label><input type="number" step="0.01" min="0.01" name="amount" id="modalPaymentAmount" class="form-control form-control-sm" required></div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Method *</label>
                        <select name="payment_method" class="form-select form-select-sm" required>
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="bank">Bank</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Transaction ID</label><input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="Optional MFS/Bank ref"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Date</label><input type="datetime-local" name="payment_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Notes</label><textarea name="notes" rows="2" class="form-control form-control-sm"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.getElementById('modalInvoiceSelect')?.addEventListener('change', function () {
    const due = this.options[this.selectedIndex]?.dataset?.due;
    if (due) document.getElementById('modalPaymentAmount').value = due;
});
</script>
@endpush
