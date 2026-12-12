@extends('layouts.portal')

@section('title', "Invoice {$invoice->invoice_number} - Customer Portal")

@section('content')
<x-breadcrumbs :items="['My Invoices' => route('portal.invoices'), $invoice->invoice_number => null]" />

<div class="saas-card p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $invoice->invoice_number }}</h5>
            <div class="small text-muted">Billing Month: {{ $invoice->billing_month }} &bull; Due Date: {{ $invoice->due_date->format('d M Y') }}</div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <x-status-badge :status="$invoice->status" />
            <a href="{{ route('portal.invoices.pdf', $invoice) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Download PDF</a>
        </div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table table-bordered small mb-0">
            <thead class="table-light"><tr><th>Description</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                @foreach($invoice->items as $item)
                    <tr><td>{{ $item->description }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">৳{{ number_format((float) $item->unit_price, 2) }}</td><td class="text-end">৳{{ number_format((float) $item->total_price, 2) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end">৳{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
                <tr><th colspan="3" class="text-end">Discount</th><td class="text-end">- ৳{{ number_format((float) $invoice->discount, 2) }}</td></tr>
                <tr><th colspan="3" class="text-end">Total Payable</th><td class="text-end fw-bold">৳{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
                <tr><th colspan="3" class="text-end text-success">Paid</th><td class="text-end text-success fw-bold">৳{{ number_format((float) $invoice->paid_amount, 2) }}</td></tr>
                <tr><th colspan="3" class="text-end text-danger">Remaining Due</th><td class="text-end text-danger fw-bold">৳{{ number_format((float) $invoice->due_amount, 2) }}</td></tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
