@extends('layouts.app')

@section('title', 'Billing List - All Clients Bill')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 11.5px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
        text-decoration: none;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .btn-pill-slate {
        background-color: #4f6478;
        color: #ffffff;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 11.5px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-pill-slate:hover {
        background-color: #3a4b5c;
        color: #ffffff;
    }
    .card-grad-blue {
        background: linear-gradient(135deg, #0099cc 0%, #26c6da 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .card-grad-teal {
        background: linear-gradient(135deg, #1aa3a3 0%, #26b899 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .card-grad-purple {
        background: linear-gradient(135deg, #7e57c2 0%, #64b5f6 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .card-grad-dark {
        background: linear-gradient(135deg, #454a52 0%, #5c636e 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .stat-card-footer {
        background: rgba(0, 0, 0, 0.14);
        font-size: 11px;
        padding: 4px 10px;
        text-align: center;
    }
    .table-billing-list thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        vertical-align: middle;
        border-color: #24466b;
        padding: 9px 8px;
    }
    .table-billing-list tbody td {
        font-size: 12px;
        vertical-align: middle;
        white-space: nowrap;
        padding: 7px 8px;
    }
    .status-dot-green {
        display: inline-block;
        width: 10px;
        height: 10px;
        background-color: #16a34a;
        border-radius: 50%;
    }
    .status-dot-red {
        display: inline-block;
        width: 10px;
        height: 10px;
        background-color: #dc2626;
        border-radius: 50%;
    }
    @media print {
        .no-print { display: none !important; }
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-card-list fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Billing List</h4>
        <span class="text-muted small">All Clients Bill</span>
    </div>
    <x-breadcrumbs :items="['Billing' => route('billing.index'), 'Billing List' => null]" />
</div>

<div class="saas-card p-3 mb-3">
    {{-- Top Bulk & Quick Action Pill Buttons (3 Rows matching reference) --}}
    <div class="d-flex flex-wrap gap-2 mb-3 no-print">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-pill-navy">
            <i class="bi bi-file-earmark-excel"></i> Generate Excel
        </a>
        <button type="button" onclick="window.print()" class="btn-pill-navy">
            <i class="bi bi-file-earmark-pdf"></i> Generate PDF
        </button>
        @if(auth()->user()->hasPermission('invoices.manage'))
            <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#generateMonthlyModal">
                <i class="bi bi-arrow-repeat"></i> Generate Monthly Bills
            </button>
            <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#createSingleInvoiceModal">
                <i class="bi bi-plus-circle"></i> Create Single Bill
            </button>
        @endif
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Disable Selected Clients')">
            <i class="bi bi-slash-circle"></i> Disable Selected Clients
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Bulk Status Change')">
            <i class="bi bi-arrow-left-right"></i> Bulk Status Change
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Bulk Zone Change')">
            <i class="bi bi-geo-alt"></i> Bulk Zone Change
        </button>
        <button type="button" class="btn-pill-slate" onclick="triggerBulk('Enable Selected Clients')">
            <i class="bi bi-check-circle"></i> Enable Selected Clients
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Download Invoice')">
            <i class="bi bi-download"></i> Download Invoice
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('SMS Selected Clients')">
            <i class="bi bi-chat-dots"></i> SMS Selected Clients
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Email Selected Clients')">
            <i class="bi bi-envelope"></i> Email Selected Clients
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Info To Mikrotik')">
            <i class="bi bi-router"></i> Info To Mikrotik
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Assign To Employee')">
            <i class="bi bi-person-check"></i> Assign To Employee
        </button>
        <button type="button" class="btn-pill-navy" onclick="triggerBulk('Bulk Billing Date Extend')">
            <i class="bi bi-calendar-plus"></i> Bulk Billing Date Extend
        </button>
    </div>

    {{-- 7 Summary Gradient Cards (4 on top row, 3 on bottom row) --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-blue shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-people-fill fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">Paid Client</div>
                        <div class="fs-5 fw-bold">{{ $summary['paid_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Monthly paid client</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-teal shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-people fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">Unpaid Client</div>
                        <div class="fs-5 fw-bold">{{ $summary['unpaid_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Monthly unpaid client</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-purple shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-primary rounded p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 34px;">
                        <i class="bi bi-cash fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Received Bill</div>
                        <div class="fs-5 fw-bold">৳{{ number_format($summary['received_bill'], 0) }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Monthly received bill</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-dark shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-dark rounded p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 34px;">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Due Amount</div>
                        <div class="fs-5 fw-bold">৳{{ number_format($summary['due_amount'], 0) }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">All over due amount</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card-grad-blue shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-info rounded p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 34px;">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Generated Bill</div>
                        <div class="fs-5 fw-bold">৳{{ number_format($summary['generated_bill'], 0) }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Monthly generated bill</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-teal shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-success rounded p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 34px;">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Advance Amount</div>
                        <div class="fs-5 fw-bold">৳{{ number_format($summary['advance_amount'], 0) }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Monthly advance amount</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-grad-purple shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-primary rounded p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 34px;">
                        <i class="bi bi-calendar2-check fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Monthly Bill</div>
                        <div class="fs-5 fw-bold">৳{{ number_format($summary['monthly_bill'], 0) }}</div>
                    </div>
                </div>
                <div class="stat-card-footer">Current month total customer monthly bill</div>
            </div>
        </div>
    </div>

    {{-- Centered "Show v" Filter Toggle Button --}}
    <div class="text-center mb-3 no-print">
        <button class="btn-pill-navy px-4" type="button" data-bs-toggle="collapse" data-bs-target="#advancedBillingFilters" aria-expanded="{{ request()->anyFilled(['billing_month', 'status', 'pop_id']) ? 'true' : 'false' }}">
            Show <i class="bi bi-chevron-down"></i>
        </button>
    </div>

    {{-- Collapsible Advanced Filters --}}
    <div class="collapse {{ request()->anyFilled(['billing_month', 'status', 'pop_id']) ? 'show' : '' }} mb-3 no-print" id="advancedBillingFilters">
        <form method="GET" action="{{ route('billing.index') }}" class="row g-2 p-3 bg-light rounded border small">
            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">BILLING MONTH</label>
                <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ request('billing_month') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">BILLING STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="unpaid" @selected(request('status') === 'unpaid')>Due / Unpaid</option>
                    <option value="partial" @selected(request('status') === 'partial')>Partial</option>
                    <option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">ZONE / POP</label>
                <select name="pop_id" class="form-select form-select-sm">
                    <option value="">All Zones</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(request('pop_id') == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filter</button>
                <a href="{{ route('billing.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Show Entries & Search Bar --}}
    <form method="GET" action="{{ route('billing.index') }}" id="billingSearchForm" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small no-print">
        <input type="hidden" name="billing_month" value="{{ request('billing_month') }}">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <input type="hidden" name="pop_id" value="{{ request('pop_id') }}">

        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                @foreach([15, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 100) === $size)>{{ $size }}</option>
                @endforeach
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" name="search" id="liveBillingSearch" class="form-control form-control-sm" style="width: 230px;" placeholder="C.Code, ID/IP, Name, Mobile..." value="{{ request('search') }}">
        </div>
    </form>

    {{-- Full Columns Billing List Table --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-billing-list mb-0" id="billingListTable">
            <thead>
                <tr>
                    <th class="text-center no-print"><input type="checkbox" id="selectAllBillingRows" class="form-check-input"></th>
                    <th>C.Code</th>
                    <th>ID/IP <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>Cus. Name</th>
                    <th>MobileNumber</th>
                    <th>Zone <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>Cus.<br>Type</th>
                    <th>Conn.<br>Type</th>
                    <th>R.Address</th>
                    <th>Package</th>
                    <th>Speed</th>
                    <th>Ex.Date <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>M.Bill</th>
                    <th>Received</th>
                    <th>VAT</th>
                    <th>BalanceDue</th>
                    <th>Advance</th>
                    <th>PaymentDate</th>
                    <th>Server</th>
                    <th>M.Status</th>
                    <th>B.Status</th>
                    <th class="text-center no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    @php
                        $c = $inv->client;
                        $pkg = $inv->subscription?->package ?? $c?->package;
                        $lastPayment = $inv->payments->first();
                        $isActive = ($c?->status ?? 'active') === 'active';
                        $isPaid = $inv->status === 'paid' || (float) $inv->due_amount <= 0;
                        $pppoeId = $c?->pppoe_username ?? $c?->user?->username ?? strtolower(str_replace(' ', '-', $c?->name ?? 'client')).'-'.$c?->customer_id;
                    @endphp
                    <tr>
                        <td class="text-center no-print">
                            <input type="checkbox" class="form-check-input billing-row-cb" value="{{ $inv->id }}">
                        </td>
                        <td class="fw-bold">{{ $c?->customer_id ?? '-' }}</td>
                        <td class="text-center">
                            <div class="fw-semibold text-dark">{{ $pppoeId }}</div>
                            <div class="d-flex justify-content-center align-items-center gap-1 mt-1">
                                <i class="bi bi-arrow-repeat text-primary" title="Sync"></i>
                                <span class="{{ $isActive ? 'status-dot-green' : 'status-dot-red' }}"></span>
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="fw-semibold">{{ $c?->name ?? '-' }}</div>
                            <div class="d-flex justify-content-center gap-1 mt-1">
                                @if($c)
                                    <a href="{{ route('clients.show', $c) }}" class="text-dark" title="Client Info"><i class="bi bi-info-circle-fill"></i></a>
                                    <a href="{{ route('clients.edit', $c) }}" class="text-secondary" title="Edit Client"><i class="bi bi-pencil-square"></i></a>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div>{{ $c?->phone ?? '-' }}</div>
                            @if($c)
                                <a href="{{ route('clients.edit', $c) }}" class="text-muted small"><i class="bi bi-pencil-square"></i></a>
                            @endif
                        </td>
                        <td>{{ $c?->pop?->name ?? 'MIRPUR-1' }}</td>
                        <td>{{ ucfirst($c?->connection_type ?? 'Home') }}</td>
                        <td>Optical<br>Fiber</td>
                        <td>{{ $c?->ip_address ?? '-' }}</td>
                        <td>
                            {{ $pkg?->name ?? 'Standard' }}<br>
                            <span class="text-muted">({{ number_format((float) ($pkg?->price ?? $inv->subtotal), 0) }})</span>
                        </td>
                        <td>{{ $pkg ? ($pkg->download_speed.'Mbps') : '-' }}</td>
                        <td class="text-center">
                            <div>{{ $inv->due_date?->format('d') ?? '10' }}</div>
                            <i class="bi bi-calendar3 text-secondary" title="{{ $inv->due_date?->format('d M Y') }}"></i>
                        </td>
                        <td class="fw-semibold">{{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="text-success fw-semibold">{{ (float) $inv->paid_amount > 0 ? number_format((float) $inv->paid_amount, 2) : '' }}</td>
                        <td>{{ number_format((float) ($inv->tax_amount ?? 0), 2) }}</td>
                        <td class="fw-bold {{ (float) $inv->due_amount > 0 ? 'text-danger' : 'text-muted' }}">{{ number_format((float) $inv->due_amount, 2) }}</td>
                        <td>0.00</td>
                        <td>{{ $lastPayment?->payment_date?->format('d M Y') ?? '' }}</td>
                        <td>{{ $c?->mikrotikServer?->name ?? 'Main' }}</td>
                        <td class="text-center">
                            <div class="form-check form-switch d-inline-block mb-0">
                                <input class="form-check-input" type="checkbox" {{ $isActive ? 'checked' : '' }} disabled>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                @if(!$isPaid && auth()->user()->hasPermission('payments.record'))
                                    <button type="button"
                                            class="btn btn-light btn-sm border py-0 px-2 fw-semibold open-quick-pay-btn"
                                            style="font-size: 11px;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#quickPayModal"
                                            data-invoice-id="{{ $inv->id }}"
                                            data-invoice-no="{{ $inv->invoice_number }}"
                                            data-client-name="{{ $c?->name }} ({{ $c?->customer_id }})"
                                            data-due="{{ $inv->due_amount }}">
                                        Pay
                                    </button>
                                @endif

                                @if($isPaid)
                                    <span class="badge bg-success" style="font-size: 11px;">Paid</span>
                                @else
                                    <span class="badge bg-danger" style="font-size: 11px;">Due</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center no-print">
                            <div class="dropdown">
                                <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end small">
                                    <li><a class="dropdown-item" href="{{ route('billing.show', $inv) }}"><i class="bi bi-eye me-2"></i>View Invoice</a></li>
                                    <li><a class="dropdown-item" href="{{ route('billing.print', $inv) }}" target="_blank"><i class="bi bi-printer me-2"></i>Print Invoice</a></li>
                                    <li><a class="dropdown-item" href="{{ route('billing.pdf', $inv) }}"><i class="bi bi-file-pdf me-2"></i>Download PDF</a></li>
                                    @if((float) $inv->paid_amount == 0 && $inv->status !== 'void' && auth()->user()->hasPermission('invoices.manage'))
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('billing.void', $inv) }}" method="POST" onsubmit="return confirm('Void this invoice?')">
                                                @csrf
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-x-circle me-2"></i>Void Invoice</button>
                                            </form>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="22" class="text-center py-4 text-muted">No billing records found. Click "Generate Monthly Bills" or "Create Single Bill" to get started.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Footer --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small no-print">
        <div class="text-muted">
            Showing {{ $invoices->firstItem() ?? 0 }} to {{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }} entries
        </div>
        <div>
            {{ $invoices->links() }}
        </div>
    </div>
</div>

{{-- Quick Pay Modal (Triggered by clicking "Pay" button on any row) --}}
@if(auth()->user()->hasPermission('payments.record'))
<div class="modal fade" id="quickPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('billing.payments.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="invoice_id" id="qpInvoiceId">
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold"><i class="bi bi-cash-coin me-2"></i>Receive Bill Payment</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2 small">
                <div class="col-12">
                    <div class="alert alert-light border py-2 mb-1">
                        <div><strong>Client:</strong> <span id="qpClientName"></span></div>
                        <div><strong>Invoice:</strong> <span id="qpInvoiceNo"></span></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Received Amount (৳) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="qpAmount" class="form-control form-control-sm fw-bold text-success" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Discount (৳)</label>
                    <input type="number" step="0.01" min="0" name="discount" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Payment Method *</label>
                    <select name="payment_method" class="form-select form-select-sm" required>
                        <option value="cash">Cash</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Date &amp; Time</label>
                    <input type="datetime-local" name="payment_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Transaction ID</label>
                    <input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="Optional MFS/Bank Ref">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Note / Remarks</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional remarks">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-3 fw-bold">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Generate Monthly Bills Modal --}}
@if(auth()->user()->hasPermission('invoices.manage'))
<div class="modal fade" id="generateMonthlyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('billing.generateMonthly') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold">Generate Monthly Bills</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2 small">
                <div class="col-12">
                    <label class="form-label fw-semibold">Billing Month *</label>
                    <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ now()->format('Y-m') }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Client (Optional - leave blank for all active clients)</label>
                    <select name="client_id" class="form-select form-select-sm">
                        <option value="">All Active Clients</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Generate Bills</button>
            </div>
        </form>
    </div>
</div>

{{-- Create Single Invoice Modal --}}
<div class="modal fade" id="createSingleInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('billing.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold">Create Single Client Bill</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2 small">
                <div class="col-12">
                    <label class="form-label fw-semibold">Select Client *</label>
                    <select name="client_id" class="form-select form-select-sm" required>
                        <option value="">Choose client...</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Billing Month *</label>
                    <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ now()->format('Y-m') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Due Date *</label>
                    <input type="date" name="due_date" class="form-control form-control-sm" value="{{ now()->addDays(10)->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Amount (৳) *</label>
                    <input type="number" step="0.01" min="1" name="subtotal" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Discount (৳)</label>
                    <input type="number" step="0.01" min="0" name="discount" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description *</label>
                    <input type="text" name="description" class="form-control form-control-sm" value="Monthly Internet Subscription" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm">Create Bill</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Populate Quick Pay Modal when clicking "Pay" button
    document.querySelectorAll('.open-quick-pay-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('qpInvoiceId').value = this.dataset.invoiceId;
            document.getElementById('qpInvoiceNo').textContent = this.dataset.invoiceNo;
            document.getElementById('qpClientName').textContent = this.dataset.clientName;
            document.getElementById('qpAmount').value = this.dataset.due;
        });
    });

    // Live instant filter on table rows as you type in SEARCH box
    const liveSearch = document.getElementById('liveBillingSearch');
    const rows = document.querySelectorAll('#billingListTable tbody tr');
    liveSearch?.addEventListener('keyup', function (e) {
        if (e.key === 'Enter') {
            document.getElementById('billingSearchForm').submit();
            return;
        }
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });

    // Select all checkboxes
    document.getElementById('selectAllBillingRows')?.addEventListener('change', function () {
        document.querySelectorAll('.billing-row-cb').forEach(cb => cb.checked = this.checked);
    });
});

function triggerBulk(actionName) {
    const selected = Array.from(document.querySelectorAll('.billing-row-cb:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one client row checkbox first.');
        return;
    }
    alert(`${actionName} will be applied to ${selected.length} selected record(s).`);
}
</script>
@endpush
