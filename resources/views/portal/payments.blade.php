@extends('layouts.portal')

@section('title', 'Payment History - Customer Portal')

@section('content')
<x-breadcrumbs :items="['Payment History' => null]" />

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">My Payment History</h6></div>
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Receipt #</th><th>Invoice #</th><th>Method</th><th>Tx ID</th><th>Amount</th><th>Date</th><th class="text-end">Receipt</th></tr></thead>
            <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td class="fw-bold">{{ $pay->receipt_number }}</td>
                        <td>{{ $pay->invoice?->invoice_number }}</td>
                        <td class="text-uppercase">{{ $pay->payment_method }}</td>
                        <td>{{ $pay->transaction_id ?: '-' }}</td>
                        <td class="text-success fw-bold">৳{{ number_format((float) $pay->amount, 2) }}</td>
                        <td>{{ $pay->payment_date->format('d M Y, h:i A') }}</td>
                        <td class="text-end"><a href="{{ route('portal.payments.receipt', $pay) }}" class="btn btn-light btn-sm border">Receipt</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="No payments found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$payments" /></div>
</div>
@endsection
