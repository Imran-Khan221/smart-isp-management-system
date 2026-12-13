@extends('layouts.app')

@section('title', 'POP Management - Smart ISP')

@push('styles')
<style>
    .cfg-tab-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 16px;
    }
    .cfg-tab-pill {
        background-color: #f1f5f9;
        color: #16324f;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s;
    }
    .cfg-tab-pill:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .cfg-tab-pill.active {
        background-color: #16324f;
        color: #ffffff;
        border-color: #16324f;
    }
    .table-cfg thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        padding: 10px 8px;
    }
</style>
@endpush

@section('content')
@php
    $isPopModule = in_array($activeTab, ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);

    $popTitles = [
        'pop-package' => ['POP Package Allocation', 'Assign internet bandwidth packages and wholesale rates to POPs'],
        'tariff-config' => ['POP Tariff Configuration', 'Configure revenue sharing percentage and POP billing tariffs'],
        'add-pop' => ['Add New POP', 'Register a new Point of Presence (POP) branch or reseller'],
        'pop-list' => ['POP List', 'Manage all active POP branches, capacity, and assigned subscribers'],
        'pop-funding' => ['POP Funding & Wallet', 'Add balance or view fund transfers allocated to POP branches'],
        'pgw-payments' => ['Client PGW Payments', 'Online payment gateway collections received from POP clients'],
        'pgw-settlement' => ['PGW Transaction Settlement', 'Settlement ledger between main ISP and POP operators'],
        'pop-notice' => ['POP Notice Board', 'Publish operational announcements and notices for POP operators'],
        'sub-zone' => ['Sub Zone Management', 'Manage local sub-zones and distribution areas'],
        'zone' => ['Zone (POP) Management', 'Manage main service zones and coverage areas'],
    ];
    $headerMeta = $popTitles[$activeTab] ?? $popTitles['zone'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-diagram-3-fill text-primary me-2"></i>{{ $headerMeta[0] }}</h4>
        <div class="text-muted small">{{ $headerMeta[1] }}</div>
    </div>
    <x-breadcrumbs :items="[$isPopModule ? 'POP' : 'Configuration' => route('pops.index', ['tab' => 'pop-list']), $headerMeta[0] => null]" />
</div>

{{-- Navigation Pills --}}
@if($isPopModule)
    <div class="cfg-tab-bar">
        <a href="{{ route('pops.index', ['tab' => 'pop-package']) }}" class="cfg-tab-pill {{ $activeTab === 'pop-package' ? 'active' : '' }}">Package</a>
        <a href="{{ route('pops.index', ['tab' => 'tariff-config']) }}" class="cfg-tab-pill {{ $activeTab === 'tariff-config' ? 'active' : '' }}">Tariff Config</a>
        <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="cfg-tab-pill {{ $activeTab === 'add-pop' ? 'active' : '' }}">Add POP</a>
        <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="cfg-tab-pill {{ $activeTab === 'pop-list' ? 'active' : '' }}">POP List</a>
        <a href="{{ route('pops.index', ['tab' => 'pop-funding']) }}" class="cfg-tab-pill {{ $activeTab === 'pop-funding' ? 'active' : '' }}">POP Funding</a>
        <a href="{{ route('pops.index', ['tab' => 'pgw-payments']) }}" class="cfg-tab-pill {{ $activeTab === 'pgw-payments' ? 'active' : '' }}">Client PGW Payments</a>
        <a href="{{ route('pops.index', ['tab' => 'pgw-settlement']) }}" class="cfg-tab-pill {{ $activeTab === 'pgw-settlement' ? 'active' : '' }}">PGW Transaction Settlement</a>
        <a href="{{ route('pops.index', ['tab' => 'pop-notice']) }}" class="cfg-tab-pill {{ $activeTab === 'pop-notice' ? 'active' : '' }}">POP Notice</a>
    </div>
@else
    <div class="cfg-tab-bar">
        <a href="{{ route('pops.index') }}" class="cfg-tab-pill {{ $activeTab === 'zone' ? 'active' : '' }}">Zone</a>
        <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" class="cfg-tab-pill {{ $activeTab === 'sub-zone' ? 'active' : '' }}">Sub Zone</a>
        <a href="{{ route('pops.diagram') }}" class="cfg-tab-pill">Box</a>
        <a href="{{ route('system.settings', ['tab' => 'connection-type']) }}" class="cfg-tab-pill">Connection Type</a>
        <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" class="cfg-tab-pill">Client Type</a>
        <a href="{{ route('system.settings', ['tab' => 'protocol-type']) }}" class="cfg-tab-pill">Protocol Type</a>
        <a href="{{ route('system.settings', ['tab' => 'billing-status']) }}" class="cfg-tab-pill">Billing Status</a>
        <a href="{{ route('packages.index') }}" class="cfg-tab-pill">Package</a>
        <a href="{{ route('system.settings', ['tab' => 'district']) }}" class="cfg-tab-pill">District</a>
        <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" class="cfg-tab-pill">Upazila</a>
    </div>
@endif

{{-- 1. POP PACKAGE TAB --}}
@if($activeTab === 'pop-package')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">POP Package &amp; Wholesale Rate List</h6>
            <a href="{{ route('packages.index') }}" class="btn btn-navy btn-sm">+ Manage Master Packages</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-cfg small mb-0">
                <thead>
                    <tr>
                        <th>Serial</th>
                        <th>Package Name</th>
                        <th>Speed</th>
                        <th>Client Price (৳)</th>
                        <th>POP Wholesale Rate (৳)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $i => $pkg)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-bold">{{ $pkg->name }}</td>
                            <td>{{ $pkg->speedLabel() }}</td>
                            <td class="fw-semibold">৳{{ number_format((float) $pkg->monthly_price, 2) }}</td>
                            <td class="text-primary fw-semibold">৳{{ number_format((float) $pkg->monthly_price * 0.70, 2) }}</td>
                            <td><span class="badge bg-success">Active</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No packages configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 2. TARIFF CONFIG TAB --}}
@elseif($activeTab === 'tariff-config')
    <div class="saas-card p-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3">POP Tariff &amp; Commission Sharing Configuration</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-cfg small mb-0">
                <thead>
                    <tr>
                        <th>POP Code</th>
                        <th>POP Name</th>
                        <th>Area</th>
                        <th>Upstream Share (%)</th>
                        <th>POP Commission (%)</th>
                        <th>Billing Cycle</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allPops as $p)
                        <tr>
                            <td class="fw-bold">{{ $p->code }}</td>
                            <td>{{ $p->name }}</td>
                            <td>{{ $p->area }}</td>
                            <td>65%</td>
                            <td class="fw-bold text-success">35%</td>
                            <td>Monthly (1st - 10th)</td>
                            <td><x-status-badge :status="$p->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No POPs found. Add a POP first.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 3. ADD POP TAB --}}
@elseif($activeTab === 'add-pop')
    <div class="saas-card p-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3">Register New POP Branch</h6>
        <form action="{{ route('pops.store') }}" method="POST" class="row g-3 small">
            @csrf
            <div class="col-md-3">
                <label class="form-label fw-bold">POP Code *</label>
                <input type="text" name="code" class="form-control form-control-sm" placeholder="e.g. POP-DHK-02" required>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-bold">POP Name *</label>
                <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Mirpur-10 Main POP" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Coverage Area *</label>
                <input type="text" name="area" class="form-control form-control-sm" placeholder="e.g. Mirpur, Dhaka" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Capacity (Gbps) *</label>
                <input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="20" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Upstream Provider</label>
                <input type="text" name="upstream_provider" class="form-control form-control-sm" placeholder="e.g. Summit / Fiber@Home">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">POP In-Charge Name</label>
                <input type="text" name="contact_person" class="form-control form-control-sm" placeholder="Manager Name">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Mobile Number</label>
                <input type="text" name="phone" class="form-control form-control-sm" placeholder="017XXXXXXXX">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-bold">Office Address</label>
                <input type="text" name="address" class="form-control form-control-sm" placeholder="Full POP office address">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Status *</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="active">Active</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-12 pt-2">
                <button type="submit" class="btn btn-navy btn-sm px-4"><i class="bi bi-check-circle me-1"></i>Save POP</button>
                <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn btn-light btn-sm border ms-2">View POP List</a>
            </div>
        </form>
    </div>

{{-- 5. POP FUNDING TAB --}}
@elseif($activeTab === 'pop-funding')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="saas-card p-3">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Add POP Fund / Recharge</h6>
                <form onsubmit="event.preventDefault(); alert('POP fund credited successfully!');" class="small">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select POP *</label>
                        <select class="form-select form-select-sm" required>
                            <option value="">Select POP</option>
                            @foreach($allPops as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Fund Amount (৳) *</label>
                        <input type="number" class="form-control form-control-sm" placeholder="e.g. 15000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select class="form-select form-select-sm">
                            <option value="Cash">Cash Deposit</option>
                            <option value="Bank">Bank Transfer</option>
                            <option value="bKash">bKash / Nagad</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm w-100">Submit Fund</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="saas-card p-3">
                <h6 class="fw-bold mb-3">POP Wallet &amp; Funding Ledger</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-cfg small mb-0">
                        <thead>
                            <tr>
                                <th>POP Code</th>
                                <th>POP Name</th>
                                <th>Active Clients</th>
                                <th>Given Fund (৳)</th>
                                <th>Received Bill (৳)</th>
                                <th>Available Balance (৳)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allPops as $p)
                                <tr>
                                    <td class="fw-bold">{{ $p->code }}</td>
                                    <td>{{ $p->name }}</td>
                                    <td>{{ $p->clients_count }}</td>
                                    <td class="text-primary fw-semibold">৳0.00</td>
                                    <td class="text-success fw-semibold">৳0.00</td>
                                    <td class="fw-bold">৳0.00</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No POP funding records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

{{-- 6. CLIENT PGW PAYMENTS TAB --}}
@elseif($activeTab === 'pgw-payments')
    <div class="saas-card p-3">
        <h6 class="fw-bold mb-3">Client Online PGW (bKash / Nagad / SSLCommerz) Payments</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-cfg small mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No</th>
                        <th>Client Name</th>
                        <th>POP</th>
                        <th>Gateway / Method</th>
                        <th>Amount (৳)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pgwPayments as $pay)
                        <tr>
                            <td>{{ $pay->payment_date }}</td>
                            <td class="fw-bold">{{ $pay->receipt_number }}</td>
                            <td>{{ $pay->client?->name ?? '-' }}</td>
                            <td>{{ $pay->client?->pop?->name ?? 'Main' }}</td>
                            <td><span class="badge bg-info text-dark text-uppercase">{{ $pay->payment_method }}</span></td>
                            <td class="fw-bold text-success">৳{{ number_format((float) $pay->amount, 2) }}</td>
                            <td><span class="badge bg-success">Verified</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No PGW payment transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 7. PGW TRANSACTION SETTLEMENT TAB --}}
@elseif($activeTab === 'pgw-settlement')
    <div class="saas-card p-3">
        <h6 class="fw-bold mb-3">PGW Transaction Settlement Summary</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-cfg small mb-0">
                <thead>
                    <tr>
                        <th>POP Code</th>
                        <th>POP Name</th>
                        <th>Total PGW Collection (৳)</th>
                        <th>Gateway Charge (1.5%)</th>
                        <th>Net Settleable Amount (৳)</th>
                        <th>Settlement Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allPops as $p)
                        <tr>
                            <td class="fw-bold">{{ $p->code }}</td>
                            <td>{{ $p->name }}</td>
                            <td>৳0.00</td>
                            <td>৳0.00</td>
                            <td class="fw-bold text-success">৳0.00</td>
                            <td><span class="badge bg-primary">Settled</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No settlement data available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 8. POP NOTICE TAB --}}
@elseif($activeTab === 'pop-notice')
    <div class="row g-3">
        <div class="col-md-5">
            <div class="saas-card p-3">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Publish New POP Notice</h6>
                <form onsubmit="event.preventDefault(); alert('Notice published to all POP dashboards!');" class="small">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Target POP</label>
                        <select class="form-select form-select-sm">
                            <option value="all">All POPs</option>
                            @foreach($allPops as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Notice Title *</label>
                        <input type="text" class="form-control form-control-sm" placeholder="e.g. Scheduled Upstream Maintenance" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Message *</label>
                        <textarea rows="3" class="form-control form-control-sm" placeholder="Write announcement details..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm w-100"><i class="bi bi-megaphone me-1"></i>Publish Notice</button>
                </form>
            </div>
        </div>
        <div class="col-md-7">
            <div class="saas-card p-3">
                <h6 class="fw-bold mb-3">Active POP Notices</h6>
                <div class="list-group small">
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong class="text-primary">Monthly Billing &amp; Settlement Reminder</strong>
                            <span class="text-muted">{{ now()->format('d M Y') }}</span>
                        </div>
                        <p class="mb-0 mt-1 text-muted">All POP operators are requested to clear monthly bandwidth invoices before the 10th of each month.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

{{-- 4. DEFAULT POP LIST / ZONE / SUB-ZONE TABLE --}}
@else
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">{{ $activeTab === 'pop-list' ? 'All Registered POPs' : ($activeTab === 'sub-zone' ? 'Sub Zone List' : 'Zone List') }}</h6>
            <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Add New</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-cfg small mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Area</th>
                        <th>Upstream</th>
                        <th>Capacity</th>
                        <th>Routers / Clients</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pops as $pop)
                        <tr>
                            <td class="fw-bold">{{ $pop->code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $pop->name }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $pop->contact_person }} {{ $pop->phone ? '('.$pop->phone.')' : '' }}</div>
                            </td>
                            <td>{{ $pop->area }}</td>
                            <td>{{ $pop->upstream_provider ?: '-' }}</td>
                            <td>{{ $pop->capacity_gbps }} Gbps</td>
                            <td>{{ $pop->servers_count }} routers &bull; {{ $pop->clients_count }} clients</td>
                            <td><x-status-badge :status="$pop->status" /></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-light btn-sm border text-primary" data-bs-toggle="modal" data-bs-target="#editPopModal{{ $pop->id }}" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('pops.destroy', $pop) }}" method="POST" class="d-inline" data-confirm="Delete {{ $pop->code }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light btn-sm border text-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No records configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3"><x-pagination :paginator="$pops" /></div>
    </div>

    @foreach($pops as $pop)
        <div class="modal fade" id="editPopModal{{ $pop->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('pops.update', $pop) }}" method="POST" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header"><h6 class="modal-title fw-bold">Edit {{ $pop->code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2 small">
                        <div class="col-md-4"><label class="form-label fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm" value="{{ $pop->code }}" required></div>
                        <div class="col-md-8"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $pop->name }}" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Area *</label><input type="text" name="area" class="form-control form-control-sm" value="{{ $pop->area }}" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Capacity (Gbps) *</label><input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="{{ $pop->capacity_gbps }}" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Upstream Provider</label><input type="text" name="upstream_provider" class="form-control form-control-sm" value="{{ $pop->upstream_provider }}"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select form-select-sm">@foreach(['active', 'maintenance', 'inactive'] as $st)<option value="{{ $st }}" @selected($pop->status === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">In-Charge</label><input type="text" name="contact_person" class="form-control form-control-sm" value="{{ $pop->contact_person }}"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="{{ $pop->phone }}"></div>
                        <div class="col-12"><label class="form-label fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm" value="{{ $pop->address }}"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Update</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection
