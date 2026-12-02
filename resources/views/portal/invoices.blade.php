@extends('layouts.portal')

@section('title', 'My Invoices - Customer Portal')

@section('content')
<x-breadcrumbs :items="['My Invoices' => null]" />

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">My Monthly Invoices</h6></div>
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Invoice #</th><th>Month</th><th>Total</th><th>Paid</th><th>Due</th><th>Due Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="fw-bold">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->billing_month }}</td>
                        <td>৳{{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="text-success">৳{{ number_format((float) $inv->paid_amount, 2) }}</td>
                        <td class="text-danger fw-bold">৳{{ number_format((float) $inv->due_amount, 2) }}</td>
                        <td>{{ $inv->due_date->format('d M Y') }}</td>
                        <td><x-status-badge :status="$inv->status" /></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('portal.invoices.show', $inv) }}" class="btn btn-light btn-sm border">View</a>
                            <a href="{{ route('portal.invoices.pdf', $inv) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf"></i> PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No invoices found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$invoices" /></div>
</div>
@endsection
