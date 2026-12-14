@extends('layouts.app')

@section('title', 'Billing List - All Clients Bill')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 5px 13px;
        font-size: 11.5px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
        text-decoration: none;
        cursor: pointer;
    }
    .btn-pill-navy:hover { background-color: #0d2136; color: #ffffff; }
    .btn-pill-slate {
        background-color: #4f6478;
        color: #ffffff;
        border-radius: 20px;
        padding: 5px 13px;
        font-size: 11.5px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
    }
    .btn-pill-slate:hover { background-color: #3a4b5c; color: #ffffff; }
    .card-grad-blue { background: linear-gradient(135deg, #0099cc 0%, #26c6da 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .card-grad-teal { background: linear-gradient(135deg, #1aa3a3 0%, #26b899 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .card-grad-purple { background: linear-gradient(135deg, #7e57c2 0%, #64b5f6 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .card-grad-dark { background: linear-gradient(135deg, #454a52 0%, #5c636e 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .stat-card-footer { background: rgba(0, 0, 0, 0.14); font-size: 11px; padding: 4px 10px; text-align: center; }
    .table-billing-list thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        vertical-align: middle;
        border-color: #24466b;
        padding: 9px 7px;
        text-align: center;
    }
    .table-billing-list tbody td {
        font-size: 12px;
        vertical-align: middle;
        white-space: nowrap;
        padding: 7px 7px;
        text-align: center;
    }
    .status-dot-green { display: inline-block; width: 10px; height: 10px; background-color: #22c55e; border-radius: 50%; }
    .status-dot-red { display: inline-block; width: 10px; height: 10px; background-color: #ef4444; border-radius: 50%; }
    .mk-switch { width: 2.4em !important; height: 1.25em !important; cursor: pointer; }
    @media print { .no-print { display: none !important; } }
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
    {{-- Top Action Pill Buttons --}}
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
            <button type="button" class="btn-pill-navy" onclick="submitDirectBulk('sync_mikrotik')">
                <i class="bi bi-arrow-repeat"></i> Sync Clients &amp; Servers
            </button>
            <button type="button" class="btn-pill-navy" onclick="submitDirectBulk('disable_clients')">
                <i class="bi bi-slash-circle"></i> Disable Selected Clients
            </button>
            <button type="button" class="btn-pill-navy" onclick="openBulkModal('status_change', 'Bulk Status Change')">
                <i class="bi bi-arrow-left-right"></i> Bulk Status Change
            </button>
            <button type="button" class="btn-pill-navy" onclick="openBulkModal('zone_change', 'Bulk Zone Change')">
                <i class="bi bi-geo-alt"></i> Bulk Zone Change
            </button>
            <button type="button" class="btn-pill-slate" onclick="submitDirectBulk('enable_clients')">
                <i class="bi bi-check-circle"></i> Enable Selected Clients
            </button>
            <button type="button" class="btn-pill-navy" onclick="downloadSelectedInvoices()">
                <i class="bi bi-download"></i> Download Invoice
            </button>
            <button type="button" class="btn-pill-navy" onclick="openBulkModal('assign_employee', 'Assign To Employee')">
                <i class="bi bi-person-check"></i> Assign To Employee
            </button>
            <button type="button" class="btn-pill-navy" onclick="openBulkModal('extend_date', 'Bulk Billing Date Extend')">
                <i class="bi bi-calendar-plus"></i> Bulk Billing Date Extend
            </button>
            <button type="button" class="btn-pill-navy" onclick="openBulkModal('profile_change', 'Bulk Profile / Package Change')">
                <i class="bi bi-sliders"></i> Bulk Profile Change
            </button>
        @endif
    </div>

    {{-- 7 Summary Gradient Cards --}}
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

    {{-- Multi-Select Advanced Filters (Matching Reference) --}}
    <div class="collapse {{ request()->anyFilled(['billing_month', 'status', 'pop_id', 'server_id', 'package_id', 'mikrotik_status', 'connection_type', 'from_date', 'to_date']) ? 'show' : '' }} mb-3 no-print" id="advancedBillingFilters">
        <form method="GET" action="{{ route('billing.index') }}" class="row g-2 p-3 bg-light rounded border small">
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">SERVER</label>
                <select name="server_id" class="form-select form-select-sm">
                    <option value="">Select</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected(request('server_id') == $srv->id)>{{ $srv->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">PROTOCOL TYPE</label>
                <select name="connection_type" class="form-select form-select-sm">
                    <option value="">Select</option>
                    <option value="PPPoE" @selected(request('connection_type') === 'PPPoE')>PPPoE</option>
                    <option value="Static IP" @selected(request('connection_type') === 'Static IP')>Static IP</option>
                    <option value="Hotspot" @selected(request('connection_type') === 'Hotspot')>Hotspot</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">PACKAGE / PROFILE</label>
                <select name="package_id" class="form-select form-select-sm">
                    <option value="">Select</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected(request('package_id') == $pkg->id)>{{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">ZONE / POP</label>
                <select name="pop_id" class="form-select form-select-sm">
                    <option value="">Select</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(request('pop_id') == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">BILLING STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Select</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="unpaid" @selected(request('status') === 'unpaid')>Due / Unpaid</option>
                    <option value="partial" @selected(request('status') === 'partial')>Partial</option>
                    <option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-bold mb-1">MIKROTIK STATUS</label>
                <select name="mikrotik_status" class="form-select form-select-sm">
                    <option value="">Select</option>
                    <option value="active" @selected(request('mikrotik_status') === 'active')>Enabled (Active)</option>
                    <option value="suspended" @selected(request('mikrotik_status') === 'suspended')>Disabled (Suspended)</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label fw-bold mb-1">BILLING MONTH</label>
                <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ request('billing_month') }}">
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label fw-bold mb-1">FROM EX.DATE</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label fw-bold mb-1">TO EX.DATE</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
            </div>
            <div class="col-md-3 col-sm-6 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filter</button>
                <a href="{{ route('billing.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Centered Show/Hide Toggle Button --}}
    <div class="text-center mb-3 no-print">
        <button class="btn-pill-navy px-4" type="button" id="filterToggleBtn" data-bs-toggle="collapse" data-bs-target="#advancedBillingFilters">
            <span>Show</span> <i class="bi bi-chevron-down"></i>
        </button>
    </div>

    {{-- Show Entries & Search Bar --}}
    <form method="GET" action="{{ route('billing.index') }}" id="billingSearchForm" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small no-print">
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

    {{-- Full Columns Billing List Table (Exact Match to Reference) --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-billing-list mb-0" id="billingListTable">
            <thead>
                <tr>
                    <th class="no-print"><input type="checkbox" id="selectAllBillingRows" class="form-check-input"></th>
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
                    <th class="no-print">Action</th>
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
                        $pppoeId = $c?->pppoe_username ?: ($c?->user?->username ?: ($c?->customer_id ?? '-'));
                        $pkgPrice = (float) ($pkg?->monthly_price ?? $inv->subtotal);
                        $totalClientDue = $c ? (float) ($clientTotalDues[$c->id] ?? $inv->due_amount) : (float) $inv->due_amount;
                    @endphp
                    <tr>
                        <td class="no-print">
                            <input type="checkbox" class="form-check-input billing-row-cb" value="{{ $inv->id }}">
                        </td>
                        <td class="fw-bold">
                            {{ $c?->customer_id ?? '-' }}<sup class="text-success fw-bold">&reg;</sup>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $pppoeId }}</div>
                            <div class="d-flex justify-content-center align-items-center gap-2 mt-1">
                                @if($c?->server)
                                    <form action="{{ route('mikrotik.sync', $c->server) }}" method="POST" class="d-inline m-0 p-0">
                                        @csrf
                                        <button type="submit" class="btn btn-link p-0 text-primary" title="Sync Router">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>
                                @else
                                    <i class="bi bi-arrow-repeat text-primary"></i>
                                @endif
                                <span id="dot-client-{{ $c?->id }}" class="{{ $isActive ? 'status-dot-green' : 'status-dot-red' }}" title="{{ $isActive ? 'Online / Enabled' : 'Disabled' }}"></span>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                {{ $c?->name ?? '-' }}
                                <i class="bi bi-file-earmark-text text-success small"></i>
                            </div>
                            <div class="d-flex justify-content-center gap-2 mt-1">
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
                        <td>{{ $c?->zone ?: ($c?->pop?->name ?? 'MIRPUR-1') }}</td>
                        <td>Home</td>
                        <td>Optical<br>Fiber</td>
                        <td>{{ $c?->ip_address ?? '' }}</td>
                        <td>
                            {{ $pkg?->name ?? 'Standard' }}<br>
                            <span class="text-muted">({{ number_format($pkgPrice, 0) }})</span>
                        </td>
                        <td>{{ $pkg?->mikrotik_profile ?: ($pkg ? $pkg->download_speed_mbps.'Mbps' : '-') }}</td>
                        <td>
                            <div>{{ $inv->due_date?->format('d') ?? '10' }}</div>
                            <button type="button"
                                    class="btn btn-link p-0 text-secondary open-extend-date-btn"
                                    title="Change Expiry Date ({{ $inv->due_date?->format('M-d-Y') }})"
                                    data-bs-toggle="modal"
                                    data-bs-target="#extendDateModal"
                                    data-invoice-id="{{ $inv->id }}"
                                    data-due-date="{{ $inv->due_date?->format('Y-m-d') ?? now()->format('Y-m-d') }}">
                                <i class="bi bi-calendar-fill"></i>
                            </button>
                        </td>
                        <td class="fw-semibold">{{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="text-dark fw-semibold">{{ (float) $inv->paid_amount > 0 ? number_format((float) $inv->paid_amount, 2) : '' }}</td>
                        <td>{{ number_format((float) ($inv->tax_amount ?? 0), 2) }}</td>
                        <td class="fw-bold {{ !$isPaid ? 'text-danger' : '' }}">{{ !$isPaid && $totalClientDue > 0 ? number_format($totalClientDue, 2) : '' }}</td>
                        <td></td>
                        <td>{{ $isPaid && $lastPayment?->payment_date ? $lastPayment->payment_date->format('M-d-Y') : '' }}</td>
                        <td>{{ $c?->server?->name ?? 'Main' }}</td>
                        <td>
                            @if($c)
                                <div class="form-check form-switch d-inline-block mb-0">
                                    <input class="form-check-input mk-switch toggle-mikrotik-switch"
                                           type="checkbox"
                                           data-url="{{ route('billing.toggleMikrotik', $c) }}"
                                           data-client-id="{{ $c->id }}"
                                           {{ $isActive ? 'checked' : '' }}
                                           title="Toggle MikroTik Status (On/Off)">
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex justify-content-center align-items-center gap-1">
                                @if($isPaid)
                                    <span class="badge bg-success px-2 py-1" style="font-size: 11px;">Paid</span>
                                @else
                                    @if(auth()->user()->hasPermission('payments.record'))
                                        <button type="button"
                                                class="btn btn-secondary btn-sm py-0 px-2 fw-semibold open-quick-pay-btn"
                                                style="font-size: 11px; background-color: #6c757d; border: none;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#quickPayModal"
                                                data-invoice-id="{{ $inv->id }}"
                                                data-invoice-no="{{ $inv->invoice_number }}"
                                                data-client-name="{{ $c?->name }} ({{ $c?->customer_id }})"
                                                data-due="{{ $inv->due_amount }}">
                                            Pay
                                        </button>
                                    @endif
                                    <span class="badge bg-danger px-2 py-1" style="font-size: 11px;">Due</span>
                                @endif
                            </div>
                        </td>
                        <td class="no-print">
                            <div class="dropdown">
                                <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical fs-6"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end small shadow-sm">
                                    <li><a class="dropdown-item" href="{{ route('billing.show', $inv) }}"><i class="bi bi-eye me-2"></i>View Invoice</a></li>
                                    <li><a class="dropdown-item" href="{{ route('billing.print', $inv) }}" target="_blank"><i class="bi bi-printer me-2"></i>Print Invoice</a></li>
                                    <li><a class="dropdown-item" href="{{ route('billing.pdf', $inv) }}"><i class="bi bi-file-pdf me-2"></i>Download PDF</a></li>
                                    @if($c)
                                        <li><a class="dropdown-item" href="{{ route('clients.show', $c) }}"><i class="bi bi-person me-2"></i>Client Profile</a></li>
                                    @endif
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

{{-- Hidden Form for Direct Bulk Actions --}}
<form id="directBulkForm" action="{{ route('billing.bulkAction') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="action" id="directBulkActionInput">
    <div id="directBulkIdsContainer"></div>
</form>

{{-- Quick Pay Modal --}}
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

{{-- Extend Single Expiry Date Modal --}}
<div class="modal fade" id="extendDateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <form id="extendDateForm" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold">Change Expiry Date</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <label class="form-label fw-semibold">New Expiry / Due Date *</label>
                <input type="date" name="due_date" id="extendDateInput" class="form-control form-control-sm" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Update Date</button>
            </div>
        </form>
    </div>
</div>

{{-- Dynamic Bulk Action Modal --}}
<div class="modal fade" id="dynamicBulkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('billing.bulkAction') }}" method="POST" class="modal-content" id="modalBulkForm">
            @csrf
            <input type="hidden" name="action" id="modalBulkActionInput">
            <div id="modalBulkIdsContainer"></div>
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold" id="modalBulkTitle">Bulk Action</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div id="bulkFieldStatus" class="bulk-field d-none">
                    <label class="form-label fw-semibold">Select New Client Status</label>
                    <select name="status_value" class="form-select form-select-sm">
                        <option value="active">Active (Enable in MikroTik)</option>
                        <option value="suspended">Suspended (Disable in MikroTik)</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div id="bulkFieldZone" class="bulk-field d-none">
                    <label class="form-label fw-semibold">Select Target Zone / POP</label>
                    <select name="pop_id" class="form-select form-select-sm">
                        @foreach($pops as $pop)
                            <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="bulkFieldProfile" class="bulk-field d-none">
                    <label class="form-label fw-semibold">Select New Package / Profile</label>
                    <select name="package_id" class="form-select form-select-sm">
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} (৳{{ number_format((float)$pkg->monthly_price, 0) }})</option>
                        @endforeach
                    </select>
                </div>
                <div id="bulkFieldEmployee" class="bulk-field d-none">
                    <label class="form-label fw-semibold">Assign To Technician / Employee</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="bulkFieldExtend" class="bulk-field d-none">
                    <label class="form-label fw-semibold">Extend Expiry Date By (Days)</label>
                    <input type="number" name="extend_days" class="form-control form-control-sm" value="5" min="1" max="60">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy btn-sm px-3">Apply Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- Generate Monthly Bills Modal --}}
@if(auth()->user()->hasPermission('invoices.manage'))
<div class="modal fade" id="generateMonthlyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('billing.generateMonthly') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold">Auto-Generate Monthly Bills (Package Wise)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2 small">
                <div class="col-12">
                    <label class="form-label fw-semibold">Billing Month *</label>
                    <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ now()->format('Y-m') }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Client (Leave blank to generate for ALL active clients based on their package)</label>
                    <select name="client_id" class="form-select form-select-sm">
                        <option value="">All Active Clients (Package Auto-Bill)</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->customer_id }} - {{ $c->name }} ({{ $c->package?->name ?? 'No Pkg' }} - ৳{{ number_format((float)($c->package?->monthly_price ?? $c->monthly_fee), 0) }})</option>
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
                    <select name="client_id" id="singleBillClientSelect" class="form-select form-select-sm" required>
                        <option value="">Choose client...</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" data-price="{{ $c->package?->monthly_price ?? $c->monthly_fee }}">{{ $c->customer_id }} - {{ $c->name }} ({{ $c->phone }})</option>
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
                    <input type="number" step="0.01" min="1" name="subtotal" id="singleBillAmountInput" class="form-control form-control-sm" required>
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
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    // Auto-fill package price when selecting client in Create Single Bill
    document.getElementById('singleBillClientSelect')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.dataset.price) {
            document.getElementById('singleBillAmountInput').value = opt.dataset.price;
        }
    });

    // Populate Quick Pay Modal
    document.querySelectorAll('.open-quick-pay-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('qpInvoiceId').value = this.dataset.invoiceId;
            document.getElementById('qpInvoiceNo').textContent = this.dataset.invoiceNo;
            document.getElementById('qpClientName').textContent = this.dataset.clientName;
            document.getElementById('qpAmount').value = this.dataset.due;
        });
    });

    // Populate Extend Date Modal
    document.querySelectorAll('.open-extend-date-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('extendDateForm').action = `/billing/invoices/${this.dataset.invoiceId}/extend-date`;
            document.getElementById('extendDateInput').value = this.dataset.dueDate;
        });
    });

    // Live AJAX M.Status MikroTik On/Off Switch
    document.querySelectorAll('.toggle-mikrotik-switch').forEach(sw => {
        sw.addEventListener('change', async function () {
            const enable = this.checked;
            const url = this.dataset.url;
            const clientId = this.dataset.clientId;
            this.disabled = true;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ enable: enable ? 1 : 0 })
                });
                const data = await res.json();
                const dot = document.getElementById(`dot-client-${clientId}`);
                if (dot) {
                    dot.className = enable ? 'status-dot-green' : 'status-dot-red';
                }
                if (data.message) {
                    alert(data.message);
                }
            } catch (err) {
                this.checked = !enable;
                alert('Failed to update MikroTik status.');
            } finally {
                this.disabled = false;
            }
        });
    });

    // Toggle Show / Hide Filter Button Text
    const filterEl = document.getElementById('advancedBillingFilters');
    const toggleBtn = document.getElementById('filterToggleBtn');
    filterEl?.addEventListener('shown.bs.collapse', () => {
        toggleBtn.innerHTML = '<span>Hide</span> <i class="bi bi-chevron-up"></i>';
    });
    filterEl?.addEventListener('hidden.bs.collapse', () => {
        toggleBtn.innerHTML = '<span>Show</span> <i class="bi bi-chevron-down"></i>';
    });

    // Live instant filter on table rows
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

function getSelectedInvoiceIds() {
    return Array.from(document.querySelectorAll('.billing-row-cb:checked')).map(cb => cb.value);
}

function submitDirectBulk(actionKey) {
    const ids = getSelectedInvoiceIds();
    if (ids.length === 0) {
        alert('Please select at least one client row checkbox first.');
        return;
    }
    if (!confirm(`Apply this action to ${ids.length} selected client(s)?`)) return;

    document.getElementById('directBulkActionInput').value = actionKey;
    const container = document.getElementById('directBulkIdsContainer');
    container.innerHTML = ids.map(id => `<input type="hidden" name="invoice_ids[]" value="${id}">`).join('');
    document.getElementById('directBulkForm').submit();
}

function openBulkModal(actionKey, title) {
    const ids = getSelectedInvoiceIds();
    if (ids.length === 0) {
        alert('Please select at least one client row checkbox first.');
        return;
    }
    document.getElementById('modalBulkTitle').textContent = `${title} (${ids.length} selected)`;
    document.getElementById('modalBulkActionInput').value = actionKey;
    document.getElementById('modalBulkIdsContainer').innerHTML = ids.map(id => `<input type="hidden" name="invoice_ids[]" value="${id}">`).join('');

    document.querySelectorAll('.bulk-field').forEach(el => el.classList.add('d-none'));
    if (actionKey === 'status_change') document.getElementById('bulkFieldStatus').classList.remove('d-none');
    if (actionKey === 'zone_change') document.getElementById('bulkFieldZone').classList.remove('d-none');
    if (actionKey === 'profile_change') document.getElementById('bulkFieldProfile').classList.remove('d-none');
    if (actionKey === 'assign_employee') document.getElementById('bulkFieldEmployee').classList.remove('d-none');
    if (actionKey === 'extend_date') document.getElementById('bulkFieldExtend').classList.remove('d-none');

    new bootstrap.Modal(document.getElementById('dynamicBulkModal')).show();
}

function downloadSelectedInvoices() {
    const ids = getSelectedInvoiceIds();
    if (ids.length === 0) {
        alert('Please select at least one invoice checkbox to download.');
        return;
    }
    ids.forEach(id => window.open(`/billing/invoices/${id}/pdf`, '_blank'));
}
</script>
@endpush
