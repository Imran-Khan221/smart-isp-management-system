@extends('layouts.app')

@section('title', 'Daily Bill Collection - Smart ISP')

@push('styles')
<style>
    .summary-gradient-blue { background: linear-gradient(135deg, #0099cc 0%, #26c6da 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .summary-gradient-teal { background: linear-gradient(135deg, #1aa3a3 0%, #26b899 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .summary-gradient-purple { background: linear-gradient(135deg, #7e57c2 0%, #64b5f6 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .summary-card-footer { background: rgba(0, 0, 0, 0.14); font-size: 11px; padding: 4px 12px; text-align: center; }
    .btn-dark-pill {
        background-color: #16324f;
        color: #fff;
        border-radius: 20px;
        padding: 5px 15px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        transition: all 0.2s;
    }
    .btn-dark-pill:hover { background-color: #0e2238; color: #fff; }
    .table-collection thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        vertical-align: middle;
        border-color: #24466b;
    }
    .table-collection tbody td {
        font-size: 12px;
        vertical-align: middle;
        white-space: nowrap;
    }
    .client-search-dropdown { position: relative; }
    .client-results-list {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1060;
        max-height: 240px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        display: none;
    }
    .client-result-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s;
    }
    .client-result-item:hover, .client-result-item.active { background-color: #e0f2fe; }
    @media print { .no-print { display: none !important; } }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-file-earmark-text fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Daily Bill Collection</h4>
        <span class="text-muted small">All Daily Collected Bills</span>
    </div>
    <x-breadcrumbs :items="['Billing' => route('billing.index'), 'Daily Bill Collection' => null]" />
</div>

<div class="saas-card p-3 mb-3">
    <div class="mb-3 no-print">
        <span class="badge px-3 py-2 rounded-pill" style="background-color: #16324f; font-size: 12px;">
            <i class="bi bi-list-ul me-1"></i> Collected Bills
        </span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="summary-gradient-blue shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-info rounded p-2 d-flex align-items-center justify-content-center" style="width: 54px; height: 38px;">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Receive</div>
                        <div class="fs-5 fw-bold">{{ number_format($totalReceived ?? 0, 0) }}</div>
                    </div>
                </div>
                <div class="summary-card-footer">Monthly paid client</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-gradient-teal shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="text-white opacity-75">
                        <i class="bi bi-person-badge fs-1"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Discount</div>
                        <div class="fs-5 fw-bold">{{ number_format($totalDiscount ?? 0, 0) }}</div>
                    </div>
                </div>
                <div class="summary-card-footer">Monthly unpaid client</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-gradient-purple shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <div class="bg-white text-primary rounded p-2 d-flex align-items-center justify-content-center" style="width: 54px; height: 38px;">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                    <div>
                        <div class="small opacity-90">Due</div>
                        <div class="fs-5 fw-bold">{{ number_format($totalDue ?? 0, 0) }}</div>
                    </div>
                </div>
                <div class="summary-card-footer">Monthly received bill</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-dark-pill">
                Generate CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-dark-pill">
                Generate PDF
            </button>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if(auth()->user()?->hasPermission('payments.record'))
                <button type="button" class="btn btn-dark-pill" data-bs-toggle="modal" data-bs-target="#receiveBillModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> Receive Bill
                </button>
                <button type="button" class="btn btn-dark-pill" onclick="handleBulkAction('approve')">
                    <i class="bi bi-check-circle me-1"></i> Approve Selected Transaction
                </button>
                <button type="button" class="btn btn-dark-pill" onclick="handleBulkAction('delete')">
                    <i class="bi bi-trash me-1"></i> Delete Selected Transaction
                </button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('billing.payments') }}" id="filterForm" class="no-print">
        <div class="row g-2 mb-3 small">
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">USERNAME</label>
                <select name="client_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All User</option>
                    @foreach($allClients ?? [] as $c)
                        <option value="{{ $c->id }}" @selected(request('client_id') == $c->id)>
                            {{ $c->customer_id }} - {{ $c->name }} ({{ $c->user?->username ?? $c->phone }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">FROM DATE</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">TO DATE</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">RECEIVED BY</label>
                <select name="received_by" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($staffUsers ?? [] as $staff)
                        <option value="{{ $staff->id }}" @selected(request('received_by') == $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">APPROVED BY</label>
                <select name="approved_by" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($staffUsers ?? [] as $staff)
                        <option value="{{ $staff->id }}" @selected(request('approved_by') == $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">CREATED BY</label>
                <select name="created_by" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($staffUsers ?? [] as $staff)
                        <option value="{{ $staff->id }}" @selected(request('created_by') == $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">TRANS. STATUS</label>
                <select name="trans_status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    <option value="approved" @selected(request('trans_status') === 'approved')>Approved</option>
                    <option value="pending" @selected(request('trans_status') === 'pending')>Pending Approval</option>
                    <option value="paid" @selected(request('trans_status') === 'paid')>Paid</option>
                    <option value="partial" @selected(request('trans_status') === 'partial')>Partial</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-uppercase fw-bold text-muted mb-1" style="font-size: 11px;">PAYMENT METHOD</label>
                <select name="payment_method" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach(['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('payment_method') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 25) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" name="search" id="liveTableSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="C.Code, Name, Mobile..." value="{{ request('search') }}">
                @if(request()->anyFilled(['client_id', 'from_date', 'to_date', 'received_by', 'approved_by', 'created_by', 'payment_method', 'trans_status', 'search']))
                    <a href="{{ route('billing.payments') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                @endif
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-collection mb-0" id="collectionTable">
            <thead>
                <tr>
                    <th>Date <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>C.Code</th>
                    <th>UserName</th>
                    <th>Cus.Name</th>
                    <th>MobileNo.</th>
                    <th>Note/Remarks</th>
                    <th>M.Bill</th>
                    <th>Received</th>
                    <th>VAT</th>
                    <th>Discount</th>
                    <th>BalanceDue</th>
                    <th>PaymentMethod</th>
                    <th>ReceivedBy <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>ApprovedBy <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>CreatedBy <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th class="text-center no-print">Action</th>
                    <th class="text-center no-print"><input type="checkbox" id="selectAllRows" class="form-check-input"></th>
                </tr>
            </thead>
            <tbody>
                @php
                    $pageMBill = 0;
                    $pageReceived = 0;
                    $pageVat = 0;
                    $pageDiscount = 0;
                    $pageDue = 0;
                @endphp
                @forelse($payments ?? [] as $pay)
                    @php
                        $mBill = (float) ($pay->invoice?->total_amount ?? $pay->amount);
                        $recAmt = (float) $pay->amount;
                        $vatAmt = (float) ($pay->invoice?->tax_amount ?? 0);
                        $discAmt = (float) ($pay->invoice?->discount ?? 0);
                        $dueAmt = (float) ($pay->invoice?->due_amount ?? 0);

                        $pageMBill += $mBill;
                        $pageReceived += $recAmt;
                        $pageVat += $vatAmt;
                        $pageDiscount += $discAmt;
                        $pageDue += $dueAmt;

                        $portalUsername = $pay->client?->pppoe_username ?: ($pay->client?->user?->username ?? strtolower(str_replace(' ', '', $pay->client?->name ?? 'user')).'-'.$pay->client?->customer_id);
                    @endphp
                    <tr>
                        <td>{{ $pay->payment_date?->format('d M Y h:i A') }}</td>
                        <td class="fw-bold">{{ $pay->client?->customer_id ?? '-' }}</td>
                        <td>{{ $portalUsername }}</td>
                        <td class="fw-semibold">{{ $pay->client?->name ?? '-' }}</td>
                        <td>{{ $pay->client?->phone ?? '-' }}</td>
                        <td>{{ $pay->notes ?: '-' }}</td>
                        <td>{{ number_format($mBill, 0) }}</td>
                        <td class="fw-bold text-success">{{ number_format($recAmt, 0) }}</td>
                        <td>{{ number_format($vatAmt, 0) }}</td>
                        <td>{{ number_format($discAmt, 0) }}</td>
                        <td>{{ number_format($dueAmt, 2) }}</td>
                        <td class="text-capitalize">{{ $pay->payment_method }}</td>
                        <td>{{ $pay->receiver?->name ?? '-' }}</td>
                        <td class="fw-semibold text-primary">{{ $pay->approver?->name ?? '' }}</td>
                        <td>{{ $pay->receiver?->username ?? $pay->receiver?->name ?? '-' }}</td>
                        <td class="text-center no-print">
                            <a href="{{ route('billing.receipt', $pay) }}" class="text-primary me-2" title="Print Receipt"><i class="bi bi-printer-fill"></i></a>
                            <button type="button" class="btn btn-link text-danger p-0" title="Delete Transaction" onclick="deleteSinglePayment({{ $pay->id }})">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </td>
                        <td class="text-center no-print">
                            <input type="checkbox" class="form-check-input row-checkbox" value="{{ $pay->id }}">
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="text-center py-4 text-muted">No collected bills found for the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(($payments ?? collect())->count() > 0)
                <tfoot>
                    <tr class="fw-bold bg-light">
                        <td colspan="6" class="text-center">TOTAL</td>
                        <td>{{ number_format($pageMBill, 0) }}</td>
                        <td>{{ number_format($pageReceived, 0) }}</td>
                        <td>{{ number_format($pageVat, 0) }}</td>
                        <td>{{ number_format($pageDiscount, 0) }}</td>
                        <td>{{ number_format($pageDue, 0) }}</td>
                        <td colspan="6"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small no-print">
        <div class="text-muted">
            Showing {{ $payments->firstItem() ?? 0 }} to {{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} entries
        </div>
        <div>
            {{ $payments->links() }}
        </div>
    </div>
</div>

<form id="bulkPaymentActionForm" action="{{ route('billing.payments.bulkAction') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="action" id="bulkPaymentActionInput">
    <div id="bulkPaymentIdsContainer"></div>
</form>

@if(auth()->user()?->hasPermission('payments.record'))
<div class="modal fade" id="receiveBillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('billing.payments.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h6 class="modal-title fw-bold"><i class="bi bi-cash-coin me-2"></i>Receive Customer Bill</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3 small">
                <div class="col-12 client-search-dropdown">
                    <label class="form-label fw-bold">Search Portal User (Type Client Code, Name, or Mobile) *</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" id="portalClientSearchInput" class="form-control" placeholder="Click to view all portal users or type Client Code (e.g. ISP-1001) / Name..." autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary" id="clearSelectedClientBtn" title="Clear"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <input type="hidden" name="client_id" id="selectedClientId" required>
                    <input type="hidden" name="invoice_id" id="selectedInvoiceId">

                    <div id="portalClientResults" class="client-results-list">
                        @forelse($allClients ?? [] as $client)
                            @php
                                $openInv = $client->invoices->first();
                                $dueAmount = $openInv ? (float) $openInv->due_amount : (float) ($client->package?->monthly_price ?? $client->monthly_fee ?? 0);
                                $uName = $client->pppoe_username ?: ($client->user?->username ?? $client->customer_id);
                            @endphp
                            <div class="client-result-item"
                                 data-id="{{ $client->id }}"
                                 data-code="{{ $client->customer_id }}"
                                 data-name="{{ $client->name }}"
                                 data-username="{{ $uName }}"
                                 data-phone="{{ $client->phone }}"
                                 data-package="{{ $client->package?->name ?? 'Standard' }}"
                                 data-invoice-id="{{ $openInv?->id ?? '' }}"
                                 data-invoice-no="{{ $openInv?->invoice_number ?? 'Auto-Generate' }}"
                                 data-due="{{ $dueAmount }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary me-1">{{ $client->customer_id }}</span>
                                        <strong class="text-dark">{{ $client->name }}</strong>
                                        <span class="text-muted">({{ $uName }})</span>
                                    </div>
                                    <span class="badge {{ $openInv ? 'bg-danger' : 'bg-secondary' }}">
                                        Bill: ৳{{ number_format($dueAmount, 0) }}
                                    </span>
                                </div>
                                <div class="text-muted mt-1" style="font-size: 11px;">
                                    <i class="bi bi-telephone me-1"></i>{{ $client->phone ?? 'N/A' }} |
                                    <i class="bi bi-router me-1"></i>Package: {{ $client->package?->name ?? 'N/A' }} |
                                    <i class="bi bi-receipt me-1"></i>Invoice: {{ $openInv?->invoice_number ?? 'New Monthly Bill' }}
                                </div>
                            </div>
                        @empty
                            <div class="p-3 text-center text-muted">No clients found in portal. Please add a client first.</div>
                        @endforelse
                    </div>
                </div>

                <div class="col-12 d-none" id="selectedClientBanner">
                    <div class="alert alert-info py-2 px-3 mb-0 d-flex justify-content-between align-items-center">
                        <div>
                            <strong id="bannerClientTitle"></strong>
                            <div class="small text-muted" id="bannerClientSub"></div>
                        </div>
                        <span class="badge bg-dark" id="bannerInvoiceBadge"></span>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Received Amount (৳) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="modalReceiveAmount" class="form-control form-control-sm fw-bold text-success" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Discount (৳)</label>
                    <input type="number" step="0.01" min="0" name="discount" id="modalDiscountAmount" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-4">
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
                    <label class="form-label fw-semibold">Transaction ID / Ref</label>
                    <input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="Optional MFS/Bank Transaction ID">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Collection Date &amp; Time</label>
                    <input type="datetime-local" name="payment_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Note / Remarks (e.g. Month/Year)</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. {{ now()->format('Y') }} or Dec 2026 Monthly Bill">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Confirm Receive Bill
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('portalClientSearchInput');
    const resultsList = document.getElementById('portalClientResults');
    const resultItems = document.querySelectorAll('.client-result-item');
    const hiddenClientId = document.getElementById('selectedClientId');
    const hiddenInvoiceId = document.getElementById('selectedInvoiceId');
    const amountInput = document.getElementById('modalReceiveAmount');
    const banner = document.getElementById('selectedClientBanner');
    const clearBtn = document.getElementById('clearSelectedClientBtn');

    if (searchInput && resultsList) {
        searchInput.addEventListener('focus', function () {
            filterClients(this.value);
            resultsList.style.display = 'block';
        });

        searchInput.addEventListener('input', function () {
            filterClients(this.value);
            resultsList.style.display = 'block';
        });

        function filterClients(query) {
            const q = query.toLowerCase().trim();
            resultItems.forEach(item => {
                const text = (
                    item.dataset.code + ' ' +
                    item.dataset.name + ' ' +
                    item.dataset.username + ' ' +
                    item.dataset.phone
                ).toLowerCase();
                item.style.display = text.includes(q) ? 'block' : 'none';
            });
        }

        resultItems.forEach(item => {
            item.addEventListener('click', function () {
                hiddenClientId.value = this.dataset.id;
                hiddenInvoiceId.value = this.dataset.invoiceId;
                searchInput.value = `${this.dataset.code} - ${this.dataset.name} (${this.dataset.username})`;
                amountInput.value = this.dataset.due;

                document.getElementById('bannerClientTitle').textContent = `${this.dataset.name} (Code: ${this.dataset.code})`;
                document.getElementById('bannerClientSub').textContent = `Mobile: ${this.dataset.phone} | Package: ${this.dataset.package}`;
                document.getElementById('bannerInvoiceBadge').textContent = `Invoice: ${this.dataset.invoiceNo}`;
                banner.classList.remove('d-none');

                resultsList.style.display = 'none';
            });
        });

        clearBtn?.addEventListener('click', function () {
            searchInput.value = '';
            hiddenClientId.value = '';
            hiddenInvoiceId.value = '';
            amountInput.value = '';
            banner.classList.add('d-none');
            filterClients('');
            searchInput.focus();
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !resultsList.contains(e.target)) {
                resultsList.style.display = 'none';
            }
        });
    }

    const liveTableSearch = document.getElementById('liveTableSearch');
    const tableRows = document.querySelectorAll('#collectionTable tbody tr');
    liveTableSearch?.addEventListener('keyup', function (e) {
        if (e.key === 'Enter') {
            document.getElementById('filterForm').submit();
            return;
        }
        const term = this.value.toLowerCase().trim();
        tableRows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });

    document.getElementById('selectAllRows')?.addEventListener('change', function () {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
    });
});

function submitPaymentBulk(actionType, ids) {
    document.getElementById('bulkPaymentActionInput').value = actionType;
    const container = document.getElementById('bulkPaymentIdsContainer');
    container.innerHTML = ids.map(id => `<input type="hidden" name="payment_ids[]" value="${id}">`).join('');
    document.getElementById('bulkPaymentActionForm').submit();
}

function handleBulkAction(type) {
    const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one transaction checkbox first.');
        return;
    }
    const label = type === 'approve' ? 'approve' : 'delete';
    if (!confirm(`Are you sure you want to ${label} ${selected.length} selected transaction(s)?`)) {
        return;
    }
    submitPaymentBulk(type, selected);
}

function deleteSinglePayment(id) {
    if (!confirm('Are you sure you want to delete this transaction?')) {
        return;
    }
    submitPaymentBulk('delete', [id]);
}
</script>
@endpush
