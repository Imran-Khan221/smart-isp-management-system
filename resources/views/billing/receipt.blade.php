<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - {{ $payment->receipt_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: system-ui, sans-serif; }
        .receipt-box { max-width: 560px; margin: 32px auto; background: #fff; padding: 32px; border-radius: 10px; border: 1px solid #cbd5e1; }
        @media print { .no-print { display: none !important; } body { background: #fff; } .receipt-box { border: none; margin: 0; } }
    </style>
</head>
<body>
<div class="receipt-box">
    <div class="no-print d-flex justify-content-between mb-3">
        <a href="{{ auth()->user()->isCustomer() ? route('portal.payments') : route('billing.payments') }}" class="btn btn-light btn-sm border">Back</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm">Print Receipt</button>
    </div>
    <div class="text-center border-bottom pb-3 mb-3">
        <h4 class="fw-bold text-primary mb-0">{{ $company['name'] }}</h4>
        <div class="text-muted small">{{ $company['address'] }} &bull; {{ $company['phone'] }}</div>
        <span class="badge bg-success mt-2 px-3 py-1">OFFICIAL PAYMENT RECEIPT</span>
    </div>
    <table class="table table-sm table-borderless small mb-3">
        <tr><td class="text-muted">Receipt Number:</td><td class="text-end fw-bold">{{ $payment->receipt_number }}</td></tr>
        <tr><td class="text-muted">Payment Date:</td><td class="text-end">{{ $payment->payment_date->format('d M Y, h:i A') }}</td></tr>
        <tr><td class="text-muted">Customer Name:</td><td class="text-end fw-semibold">{{ $payment->client?->name }} ({{ $payment->client?->customer_id }})</td></tr>
        <tr><td class="text-muted">Invoice Number:</td><td class="text-end">{{ $payment->invoice?->invoice_number }} ({{ $payment->invoice?->billing_month }})</td></tr>
        <tr><td class="text-muted">Payment Method:</td><td class="text-end text-uppercase">{{ $payment->payment_method }}</td></tr>
        <tr><td class="text-muted">Transaction ID:</td><td class="text-end">{{ $payment->transaction_id ?: 'N/A' }}</td></tr>
        <tr><td class="text-muted">Received By:</td><td class="text-end">{{ $payment->receiver?->name }}</td></tr>
    </table>
    <div class="p-3 bg-light rounded text-center border mb-3">
        <div class="text-muted small">Amount Paid</div>
        <div class="fs-3 fw-bold text-success">৳{{ number_format((float) $payment->amount, 2) }}</div>
        <div class="small text-muted">Remaining Invoice Due: ৳{{ number_format((float) ($payment->invoice?->due_amount ?? 0), 2) }}</div>
    </div>
    <div class="text-center text-muted small">Thank you for your timely payment.</div>
</div>
</body>
</html>
