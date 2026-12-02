<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Invoice - {{ $invoice->invoice_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .invoice-sheet { max-width: 820px; margin: 24px auto; background: #fff; padding: 36px; border: 1px solid #e2e8f0; border-radius: 8px; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .invoice-sheet { margin: 0; border: none; padding: 10px; }
        }
    </style>
</head>
<body>
<div class="invoice-sheet">
    <div class="no-print d-flex justify-content-between mb-4">
        <a href="{{ url()->previous() }}" class="btn btn-light btn-sm border">Back</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm">Print Invoice</button>
    </div>

    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-0">{{ $company['name'] }}</h3>
            <div class="text-muted small">{{ $company['address'] }}</div>
            <div class="text-muted small">{{ $company['phone'] }} &bull; {{ $company['email'] }}</div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold mb-1">INVOICE</h4>
            <div class="fw-semibold">{{ $invoice->invoice_number }}</div>
            <div class="small text-muted">Status: <strong>{{ strtoupper($invoice->status) }}</strong></div>
        </div>
    </div>

    <div class="row mb-4 small">
        <div class="col-6">
            <div class="text-muted fw-semibold">BILL TO:</div>
            <div class="fw-bold">{{ $invoice->client?->name }} ({{ $invoice->client?->customer_id }})</div>
            <div>{{ $invoice->client?->phone }}</div>
            <div>{{ $invoice->client?->address }}</div>
        </div>
        <div class="col-6 text-end">
            <div><strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('d M Y') }}</div>
            <div><strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}</div>
            <div><strong>Billing Month:</strong> {{ $invoice->billing_month }}</div>
        </div>
    </div>

    <table class="table table-bordered small">
        <thead class="table-light">
            <tr><th>Description</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end">৳{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-end">৳{{ number_format((float) $item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end">৳{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
            <tr><th colspan="3" class="text-end">Discount</th><td class="text-end">৳{{ number_format((float) $invoice->discount, 2) }}</td></tr>
            <tr><th colspan="3" class="text-end">Total Amount</th><td class="text-end fw-bold">৳{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
            <tr><th colspan="3" class="text-end">Paid</th><td class="text-end">৳{{ number_format((float) $invoice->paid_amount, 2) }}</td></tr>
            <tr><th colspan="3" class="text-end">Due Balance</th><td class="text-end fw-bold">৳{{ number_format((float) $invoice->due_amount, 2) }}</td></tr>
        </tfoot>
    </table>

    <div class="mt-4 pt-3 border-top text-center text-muted small">
        Thank you for choosing {{ $company['name'] }}. This is a computer-generated invoice.
    </div>
</div>
</body>
</html>
