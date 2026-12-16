@extends('layouts.app')

@section('title', 'Client List - View All Client')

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
        text-decoration: none;
        transition: all 0.2s;
        cursor: pointer;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .stat-card-blue {
        background: linear-gradient(135deg, #0099cc 0%, #26c6da 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .stat-card-teal {
        background: linear-gradient(135deg, #1aa3a3 0%, #26b899 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .stat-card-purple {
        background: linear-gradient(135deg, #7e57c2 0%, #64b5f6 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .stat-card-dark {
        background: linear-gradient(135deg, #454a52 0%, #5c636e 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .stat-card-bottom {
        background: rgba(0, 0, 0, 0.14);
        font-size: 11px;
        padding: 4px 10px;
        text-align: center;
    }
    .filter-label-mini {
        font-size: 10.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .table-client-list thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        border-color: #24466b;
        padding: 9px 8px;
    }
    .table-client-list tbody td {
        font-size: 12px;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        padding: 8px;
    }
    .dot-online {
        display: inline-block;
        width: 11px;
        height: 11px;
        background-color: #22c55e;
        border: 1.5px solid #16a34a;
        border-radius: 50%;
    }
    .dot-offline {
        display: inline-block;
        width: 11px;
        height: 11px;
        background-color: #ffffff;
        border: 1.5px solid #94a3b8;
        border-radius: 50%;
    }
    .emp-assign-header {
        background-color: #16324f;
        color: #ffffff;
        padding: 14px 20px;
        justify-content: center;
        position: relative;
    }
    .emp-assign-header .btn-close {
        position: absolute;
        right: 16px;
        filter: invert(1);
    }
    .btn-outline-cancel-pill {
        border: 1.5px solid #ef4444;
        color: #ef4444;
        background: #fff;
        border-radius: 20px;
        padding: 6px 34px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-outline-cancel-pill:hover {
        background: #fef2f2;
        color: #dc2626;
    }
    .btn-outline-assign-pill {
        border: 1.5px solid #16324f;
        color: #16324f;
        background: #fff;
        border-radius: 20px;
        padding: 6px 36px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-outline-assign-pill:hover {
        background: #16324f;
        color: #fff;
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
        <h4 class="fw-bold mb-0">Client List</h4>
        <span class="text-muted small">View All Client</span>
    </div>
    <x-breadcrumbs :items="['Client' => route('clients.index'), 'Client List' => null]" />
</div>

<div class="saas-card p-3">
    {{-- Top Bulk & Export Action Pill Buttons --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3 no-print">
        @if(auth()->user()->hasPermission('clients.manage'))
            <a href="{{ route('clients.create') }}" class="btn-pill-navy">
                <i class="bi bi-person-plus-fill"></i> Add New Client
            </a>
        @endif
        <button type="button" onclick="openAssignEmployeeModal()" class="btn-pill-navy" title="If You Want To Assign Bulk of Customers To An Employee Then Select Bulk of Customers and Employee">
            <i class="bi bi-briefcase-fill"></i> Assign To Employee
        </button>
        <button type="button" onclick="handleClientBulk('Info To Mikrotik')" class="btn-pill-navy">
            <i class="bi bi-router-fill"></i> Info To Mikrotik
        </button>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-pill-navy">
            <i class="bi bi-file-earmark-excel-fill"></i> Generate Excel
        </a>
        <button type="button" onclick="window.print()" class="btn-pill-navy">
            <i class="bi bi-file-earmark-pdf-fill"></i> Generate Pdf
        </button>
        <button type="button" onclick="handleClientBulk('Bulk Profile Change')" class="btn-pill-navy">
            <i class="bi bi-arrow-left-right"></i> Bulk Profile Change
        </button>
        <button type="button" onclick="handleClientBulk('Bulk Package Change')" class="btn-pill-navy">
            <i class="bi bi-box-seam"></i> Bulk Package Change
        </button>
        <button type="button" onclick="openBulkStatusModal()" class="btn-pill-navy">
            <i class="bi bi-toggle-on"></i> Bulk Status Change
        </button>
        <button type="button" onclick="submitBulkClientAction('unbind_mac', 'Unbind PPPoE MAC Address')" class="btn-pill-navy">
            <i class="bi bi-unlock-fill"></i> Unbind All PPOE MAC Address
        </button>
        <button type="button" onclick="submitBulkClientAction('bind_mac', 'Bind PPPoE MAC Address')" class="btn-pill-navy">
            <i class="bi bi-lock-fill"></i> Bind All PPOE MAC Address
        </button>
        <a href="{{ route('mikrotik.index') }}" class="btn-pill-navy">
            <i class="bi bi-arrow-repeat"></i> Sync Clients &amp; Servers
        </a>
    </div>

    {{-- 4 Summary Gradient Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card-blue shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-person-check-fill fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">Running Clients</div>
                        <div class="fs-5 fw-bold">{{ $stats['running_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-bottom">Number of clients without LeftOut status</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card-teal shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-person-plus-fill fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">New Clients</div>
                        <div class="fs-5 fw-bold">{{ $stats['new_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-bottom">Monthly number of clients those are new</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card-purple shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-people-fill fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">Renewed Clients</div>
                        <div class="fs-5 fw-bold">{{ $stats['renewed_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-bottom">Monthly number of newly renewed clients</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card-dark shadow-sm">
                <div class="p-3 d-flex align-items-center gap-3">
                    <i class="bi bi-person-dash-fill fs-1 opacity-75"></i>
                    <div>
                        <div class="small opacity-90">Waiver Clients</div>
                        <div class="fs-5 fw-bold">{{ $stats['waiver_clients'] }}</div>
                    </div>
                </div>
                <div class="stat-card-bottom">Number of clients those are free/personal</div>
            </div>
        </div>
    </div>

    {{-- Collapsible 15-Field Filter Panel (Matches Screenshot 2) --}}
    <div class="collapse show mb-2 no-print" id="clientListFilters">
        <form method="GET" action="{{ route('clients.index') }}" class="p-3 bg-white rounded border mb-2">
            <input type="hidden" name="per_page" value="{{ request('per_page', 100) }}">
            @if(request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            {{-- Row 1: SERVER, PROTOCOL TYPE, PROFILE, ZONE, SUB ZONE, BOX --}}
            <div class="row g-2 mb-2">
                <div class="col-md-2">
                    <label class="filter-label-mini">SERVER</label>
                    <select name="server_id" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($servers as $srv)
                            <option value="{{ $srv->id }}" @selected((string) request('server_id') === (string) $srv->id)>{{ $srv->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">PROTOCOL TYPE</label>
                    <select name="protocol" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="PPPoE" @selected(request('protocol') === 'PPPoE')>PPPoE</option>
                        <option value="Static IP" @selected(request('protocol') === 'Static IP')>Static IP</option>
                        <option value="Hotspot" @selected(request('protocol') === 'Hotspot')>Hotspot</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">PROFILE <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select name="profile" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->name }}" @selected(request('profile') === $pkg->name)>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">ZONE</label>
                    <select name="pop_id" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($pops as $pop)
                            <option value="{{ $pop->id }}" @selected((string) request('pop_id') === (string) $pop->id)>{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">SUB ZONE</label>
                    <select name="sub_zone" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($pops as $pop)
                            <option value="{{ $pop->name }}" @selected(request('sub_zone') === $pop->name)>{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">BOX</label>
                    <select name="box" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="TJ-Box-01" @selected(request('box') === 'TJ-Box-01')>TJ-Box-01</option>
                        <option value="Splitter-Box-02" @selected(request('box') === 'Splitter-Box-02')>Splitter-Box-02</option>
                    </select>
                </div>
            </div>

            {{-- Row 2: PACKAGE, CLIENT TYPE, CONNECTION TYPE, B.STATUS, M.STATUS --}}
            <div class="row g-2 mb-2">
                <div class="col-md-2">
                    <label class="filter-label-mini">PACKAGE</label>
                    <select name="package_id" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">CLIENT TYPE</label>
                    <select name="client_type" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="Home" @selected(request('client_type') === 'Home')>Home</option>
                        <option value="Corporate" @selected(request('client_type') === 'Corporate')>Corporate</option>
                        <option value="VIP" @selected(request('client_type') === 'VIP')>VIP / Free</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">CONNECTION TYPE</label>
                    <select name="connection_type" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="Optical Fiber" @selected(request('connection_type') === 'Optical Fiber')>Optical Fiber</option>
                        <option value="UTP Cable" @selected(request('connection_type') === 'UTP Cable')>UTP Cable</option>
                        <option value="Wireless" @selected(request('connection_type') === 'Wireless')>Wireless</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">B.STATUS</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        <option value="waiver" @selected(request('status') === 'waiver')>Personal / Free</option>
                        <option value="left" @selected(request('status') === 'left')>Left</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">M.STATUS</label>
                    <select name="m_status" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="online" @selected(request('m_status') === 'online')>Online / Enabled</option>
                        <option value="offline" @selected(request('m_status') === 'offline')>Offline / Disabled</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary btn-sm w-100">Reset Filters</a>
                </div>
            </div>

            {{-- Row 3: ASGN.CUS.FOR, CUSTOM STATUS, FROM DATE, TO DATE, APPLY FILTER --}}
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="filter-label-mini">ASGN.CUS.FOR <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select name="assigned_technician_id" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((string) request('assigned_technician_id') === (string) $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label-mini">CUSTOM STATUS</label>
                    <select name="custom_status" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="new" @selected(request('custom_status') === 'new')>New Clients</option>
                        <option value="renewed" @selected(request('custom_status') === 'renewed')>Renewed Clients</option>
                        <option value="due" @selected(request('custom_status') === 'due')>Due Clients</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="filter-label-mini">FROM DATE</label>
                    <input type="{{ request('from_date') ? 'date' : 'text' }}" name="from_date" value="{{ request('from_date') }}" onfocus="(this.type='date')" class="form-control form-control-sm" placeholder="select from date">
                </div>
                <div class="col-md-3">
                    <label class="filter-label-mini">TO DATE</label>
                    <input type="{{ request('to_date') ? 'date' : 'text' }}" name="to_date" value="{{ request('to_date') }}" onfocus="(this.type='date')" class="form-control form-control-sm" placeholder="select to date">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-funnel-fill me-1"></i> Apply Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Hidden Bulk Action Form for Bind/Unbind MAC, Status, Package, Employee --}}
    <form id="clientBulkActionForm" action="{{ route('clients.bulkAction') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="action" id="bulkActionType">
        <input type="hidden" name="employee_id" id="bulkActionEmployeeId">
        <input type="hidden" name="package_id" id="bulkActionPackageId">
        <div id="bulkActionClientIdsContainer"></div>
    </form>

    {{-- Centered "Hide ^ / Show v" Toggle Button --}}
    <div class="text-center mb-3 no-print">
        <button class="btn-pill-navy px-4" type="button" id="toggleFilterBarBtn" data-bs-toggle="collapse" data-bs-target="#clientListFilters" aria-expanded="true">
            <span id="filterToggleLabel">Hide</span> <i class="bi bi-chevron-up" id="filterToggleIcon"></i>
        </button>
    </div>

    {{-- Show Entries & Search Bar --}}
    <form method="GET" action="{{ route('clients.index') }}" id="clientSearchForm" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small no-print">
        @foreach(request()->except(['per_page', 'search', 'page']) as $fk => $fv)
            @if(is_scalar($fv) && $fv !== '')
                <input type="hidden" name="{{ $fk }}" value="{{ $fv }}">
            @endif
        @endforeach
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select name="per_page" class="form-select form-select-sm" style="width: 82px;" onchange="this.form.submit()">
                @foreach ([15, 25, 50, 100, 500, 1000] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 100) === $size)>{{ $size }}</option>
                @endforeach
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <div class="input-group input-group-sm" style="width: 260px;">
                <input type="search" name="search" id="liveClientSearch" class="form-control form-control-sm" placeholder="C.Code, ID/IP, Name, Mobile..." value="{{ request('search') }}" autocomplete="off">
                <button type="submit" class="btn btn-navy btn-sm px-2" title="Search"><i class="bi bi-search"></i></button>
            </div>
        </div>
    </form>

    {{-- Full Client List Table (All Clients: Active, Free, Personal, Left) --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-client-list mb-0" id="clientListTable">
            @php
                $curSort = request('sort');
                $curDir = request('dir', 'asc');
                $sortLink = function (string $col) use ($curSort, $curDir): string {
                    $nextDir = ($curSort === $col && $curDir === 'asc') ? 'desc' : 'asc';

                    return request()->fullUrlWithQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]);
                };
                $sortIcon = function (string $col) use ($curSort, $curDir): string {
                    if ($curSort !== $col) {
                        return 'bi-arrow-down-up opacity-75';
                    }

                    return $curDir === 'asc' ? 'bi-arrow-up text-info' : 'bi-arrow-down text-info';
                };
            @endphp
            <thead>
                <tr>
                    <th class="no-print"><input type="checkbox" id="selectAllClients" class="form-check-input"></th>
                    <th>
                        <a href="{{ $sortLink('customer_id') }}" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">
                            C.Code <i class="bi {{ $sortIcon('customer_id') }} small"></i>
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortLink('pppoe_username') }}" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">
                            ID/IP <i class="bi {{ $sortIcon('pppoe_username') }} small"></i>
                        </a>
                    </th>
                    <th>Password</th>
                    <th>Cus. Name</th>
                    <th>Mobile</th>
                    <th>
                        <a href="{{ $sortLink('zone') }}" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">
                            Zone <i class="bi {{ $sortIcon('zone') }} small"></i>
                        </a>
                    </th>
                    <th>Conn. Type</th>
                    <th>Cus. Type</th>
                    <th>R.Address</th>
                    <th>Package/Speed</th>
                    <th>M.Bill</th>
                    <th>MAC Addrs</th>
                    <th>Server</th>
                    <th>B.Status</th>
                    <th>M.Status</th>
                    <th class="no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    @php
                        $isActive = $client->status === 'active';
                        $isOnlineNow = (bool) $client->is_online;
                        $isFree = $client->is_waiver || (float) $client->monthly_fee <= 0;
                        $isLeft = $client->status === 'left';
                        $pppoeId = $client->pppoe_username ?: ($client->user?->username ?? $client->customer_id);
                    @endphp
                    <tr class="{{ $isLeft ? 'table-secondary opacity-75' : '' }}">
                        <td class="no-print">
                            <input type="checkbox" class="form-check-input client-row-cb" value="{{ $client->id }}">
                        </td>
                        <td class="fw-bold">
                            <a href="{{ route('clients.show', $client) }}" class="text-decoration-none text-dark">{{ $client->customer_id }}</a>
                            @if($isFree)
                                <sup class="text-success fw-bold">F</sup>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $pppoeId }}</div>
                            <div class="d-flex justify-content-center align-items-center gap-1 mt-1">
                                <form action="{{ route('clients.syncMikrotik', $client) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-link p-0 text-primary" title="Sync PPPoE & Online Status from MikroTik">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>
                                <span class="{{ $isOnlineNow ? 'dot-online' : 'dot-offline' }}" title="{{ $isOnlineNow ? 'Online in MikroTik' : 'Offline (Not Connected)' }}"></span>
                            </div>
                        </td>
                        <td>
                            <span class="pw-dots fw-bold" id="cpw-dots-{{ $client->id }}">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                            <span class="pw-real d-none text-dark" id="cpw-real-{{ $client->id }}">{{ $client->pppoe_password_encrypted ?: 'Not set' }}</span>
                            <button type="button" class="btn btn-link p-0 ms-1 text-info toggle-client-pw" data-id="{{ $client->id }}" title="Show/Hide Password">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $client->name }}</div>
                            <div class="mt-1">
                                <a href="{{ route('clients.show', $client) }}" class="text-dark" title="Client Details"><i class="bi bi-info-circle-fill"></i></a>
                            </div>
                        </td>
                        <td>{{ $client->phone }}</td>
                        <td class="text-uppercase">{{ $client->pop?->name ?? $client->zone ?? $client->area ?? 'MIRPUR' }}</td>
                        <td>{{ $client->connection_type ?: 'Optical Fiber' }}</td>
                        <td>{{ $isFree ? 'Free/Personal' : 'Home' }}</td>
                        <td>{{ $client->ip_address ?? '' }}</td>
                        <td>
                            @if($client->package)
                                {{ $client->package->name }} ({{ number_format((float) $client->package->monthly_price, 0) }})/{{ $client->package->speedLabel() }}
                            @else
                                Standard ({{ number_format((float) $client->monthly_fee, 0) }})
                            @endif
                        </td>
                        <td class="fw-semibold">{{ number_format((float) $client->monthly_fee, 0) }}</td>
                        <td>
                            @if($client->mac_address)
                                <span class="font-monospace">{{ $client->mac_address }}</span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                            <form action="{{ route('clients.syncMikrotik', $client) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="context" value="mac">
                                <button type="submit" class="btn btn-link p-0 text-success ms-1" title="Refresh MAC from MikroTik">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </form>
                            <form action="{{ route('clients.toggleMacLock', $client) }}" method="POST" class="d-inline">
                                @csrf
                                @if($client->mac_locked)
                                    <button type="submit" class="btn btn-link p-0 text-danger ms-1" title="MAC Locked as Caller-ID on MikroTik (Click to Unlock)">
                                        <i class="bi bi-lock-fill"></i>
                                    </button>
                                @else
                                    <button type="submit" class="btn btn-link p-0 text-success ms-1" title="MAC Unlocked (Click to Lock as Caller-ID on MikroTik)">
                                        <i class="bi bi-unlock-fill"></i>
                                    </button>
                                @endif
                            </form>
                        </td>
                        <td>({{ $client->server?->name ?? 'MAIN_SERVER' }})</td>
                        <td>
                            @if($isLeft)
                                <span class="badge bg-danger">Left</span>
                            @elseif($isFree)
                                <span class="badge bg-info text-dark">Free</span>
                            @elseif($client->status === 'active')
                                <span class="text-dark fw-semibold">Active</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ ucfirst($client->status) }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="form-check form-switch d-inline-block mb-0">
                                <input class="form-check-input mk-status-switch"
                                       type="checkbox"
                                       role="switch"
                                       style="width: 2.3em; height: 1.2em; cursor: pointer;"
                                       data-url="{{ route('clients.toggleMikrotik', $client) }}"
                                       data-client-name="{{ $client->name }}"
                                       {{ $isActive ? 'checked' : '' }}
                                       {{ auth()->user()->canPerformAction('clients.manage', 'write') ? '' : 'disabled' }}
                                       title="Toggle MikroTik PPPoE Secret On/Off">
                            </div>
                        </td>
                        <td class="no-print">
                            <div class="dropdown">
                                <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end small">
                                    <li><a class="dropdown-item" href="{{ route('clients.show', $client) }}"><i class="bi bi-eye me-2"></i>View Profile</a></li>
                                    @if(auth()->user()->canPerformAction('clients.manage', 'write'))
                                        <li><a class="dropdown-item" href="{{ route('clients.edit', $client) }}"><i class="bi bi-pencil me-2"></i>Edit Client</a></li>
                                    @endif
                                    @if(auth()->user()->canPerformAction('clients.manage', 'full') && !$isLeft)
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('clients.destroy', $client) }}" method="POST" onsubmit="return confirm('Move {{ $client->name }} to Left Client status?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash me-2"></i>Mark as Left</button>
                                            </form>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="py-4 text-muted">No clients found. Click <strong>Add New Client</strong> to register a subscriber.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small no-print">
        <div class="text-muted">
            Showing {{ $clients->firstItem() ?? 0 }} to {{ $clients->lastItem() ?? 0 }} of {{ $clients->total() }} entries
        </div>
        <div>
            {{ $clients->links() }}
        </div>
    </div>
</div>

{{-- Reference Screenshot 3: "Employees Assigning" Modal --}}
<div class="modal fade" id="assignEmployeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-header emp-assign-header border-0">
                <h5 class="modal-title fw-bold mb-0">Employees Assigning</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="mb-3">
                    <label class="fw-bold text-muted mb-1">DEPARTMENTS</label>
                    <select class="form-select">
                        <option value="">Select</option>
                        <option value="Network Operations">Network Operations</option>
                        <option value="Billing & Accounts">Billing &amp; Accounts</option>
                        <option value="Support Team">Support Team</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="fw-bold text-muted mb-1">ASSIGN TO EMPLOYEE <span class="text-danger">*</span></label>
                    <select id="bulkAssignEmpSelect" class="form-select" required>
                        <option value="">Select Employees</option>
                        @php
                            foreach ($employees as $emp) {
                                echo '<option value="'.$emp->id.'">'.e($emp->name).' ('.e($emp->designation).')</option>';
                            }
                        @endphp
                    </select>
                </div>

                <div class="mb-3">
                    <label class="fw-bold text-muted mb-1">CUSTOMER ZONE</label>
                    <select class="form-select bg-light">
                        <option value="">Select</option>
                        @php
                            foreach ($pops as $pop) {
                                echo '<option value="'.$pop->id.'">'.e($pop->name).'</option>';
                            }
                        @endphp
                    </select>
                </div>

                <div class="mb-3">
                    <label class="fw-bold text-muted mb-1">CUSTOMER SUBZONE</label>
                    <select class="form-select bg-light">
                        <option value="">Select</option>
                        <option value="Block-A">Block-A</option>
                        <option value="Block-B">Block-B</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="fw-bold text-muted mb-1">CUSTOMER BOX</label>
                    <select class="form-select bg-light">
                        <option value="">Select</option>
                        <option value="TJ-Box-01">TJ-Box-01</option>
                        <option value="Splitter-Box-02">Splitter-Box-02</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 d-flex justify-content-between px-4 pb-4 pt-1">
                <button type="button" class="btn-outline-cancel-pill" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg me-1"></i> Cancel
                </button>
                <button type="button" onclick="confirmBulkEmployeeAssign()" class="btn-outline-assign-pill">
                    <i class="bi bi-check-circle text-warning me-1"></i> Assign
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle Hide ^ / Show v label
    const filterCollapse = document.getElementById('clientListFilters');
    const toggleLabel = document.getElementById('filterToggleLabel');
    const toggleIcon = document.getElementById('filterToggleIcon');

    filterCollapse?.addEventListener('shown.bs.collapse', function () {
        if (toggleLabel) toggleLabel.textContent = 'Hide';
        if (toggleIcon) toggleIcon.className = 'bi bi-chevron-up';
    });
    filterCollapse?.addEventListener('hidden.bs.collapse', function () {
        if (toggleLabel) toggleLabel.textContent = 'Show';
        if (toggleIcon) toggleIcon.className = 'bi bi-chevron-down';
    });

    document.querySelectorAll('.toggle-client-pw').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            document.getElementById('cpw-dots-' + id)?.classList.toggle('d-none');
            document.getElementById('cpw-real-' + id)?.classList.toggle('d-none');
        });
    });

    const liveSearch = document.getElementById('liveClientSearch');
    const rows = document.querySelectorAll('#clientListTable tbody tr');
    liveSearch?.addEventListener('keyup', function (e) {
        if (e.key === 'Enter') {
            document.getElementById('clientSearchForm').submit();
            return;
        }
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });

    document.getElementById('selectAllClients')?.addEventListener('change', function () {
        document.querySelectorAll('.client-row-cb').forEach(cb => cb.checked = this.checked);
    });

    // Interactive M.Status toggle right from Client List
    document.querySelectorAll('.mk-status-switch').forEach(sw => {
        sw.addEventListener('change', function () {
            const checkbox = this;
            const enable = checkbox.checked;
            const url = checkbox.dataset.url;
            checkbox.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({ enable: enable ? 1 : 0 })
            })
            .then(r => r.json())
            .then(data => {
                checkbox.disabled = false;
                if (data.success) {
                    window.location.reload();
                } else {
                    checkbox.checked = !enable;
                    alert(data.message || 'Unable to update M.Status.');
                }
            })
            .catch(() => {
                checkbox.disabled = false;
                checkbox.checked = !enable;
                alert('Failed to update MikroTik status.');
            });
        });
    });
});

function openAssignEmployeeModal() {
    const modalEl = document.getElementById('assignEmployeeModal');
    if (modalEl && window.bootstrap) {
        new bootstrap.Modal(modalEl).show();
    }
}

function confirmBulkEmployeeAssign() {
    const empSelect = document.getElementById('bulkAssignEmpSelect');
    if (!empSelect || !empSelect.value) {
        alert('Please select an employee under ASSIGN TO EMPLOYEE *');
        return;
    }
    const selected = Array.from(document.querySelectorAll('.client-row-cb:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one client checkbox first.');
        return;
    }
    document.getElementById('bulkActionEmployeeId').value = empSelect.value;
    submitBulkClientAction('assign_employee', 'Assign Employee', true);
}

function openBulkStatusModal() {
    const selected = Array.from(document.querySelectorAll('.client-row-cb:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one client checkbox first.');
        return;
    }
    const enable = confirm('Click OK to ACTIVATE selected clients on MikroTik, or Cancel to DEACTIVATE them.');
    submitBulkClientAction(enable ? 'activate' : 'deactivate', enable ? 'Activate Clients' : 'Deactivate Clients', true);
}

function submitBulkClientAction(actionCode, label, requireSelection = false) {
    const selected = Array.from(document.querySelectorAll('.client-row-cb:checked')).map(cb => cb.value);
    if (requireSelection && selected.length === 0) {
        alert('Please select at least one client checkbox first.');
        return;
    }
    const targetDesc = selected.length > 0 ? `${selected.length} selected client(s)` : 'all active PPPoE clients';
    if (!confirm(`Run "${label}" on ${targetDesc}?`)) {
        return;
    }
    const container = document.getElementById('bulkActionClientIdsContainer');
    container.innerHTML = '';
    selected.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'client_ids[]';
        inp.value = id;
        container.appendChild(inp);
    });
    document.getElementById('bulkActionType').value = actionCode;
    document.getElementById('clientBulkActionForm').submit();
}

function handleClientBulk(actionName) {
    const selected = Array.from(document.querySelectorAll('.client-row-cb:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one client checkbox first.');
        return;
    }
    alert(`${actionName}: select target package from Bulk action.`);
}
</script>
@endpush
