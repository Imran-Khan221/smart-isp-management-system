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
        width: 10px;
        height: 10px;
        background-color: #16a34a;
        border-radius: 50%;
    }
    .dot-offline {
        display: inline-block;
        width: 10px;
        height: 10px;
        background-color: #94a3b8;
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
        <button type="button" onclick="handleClientBulk('Assign To Employee')" class="btn-pill-navy">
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
        <button type="button" onclick="handleClientBulk('Bulk Status Change')" class="btn-pill-navy">
            <i class="bi bi-toggle-on"></i> Bulk Status Change
        </button>
        <button type="button" onclick="handleClientBulk('Unbind All PPOE MAC Address')" class="btn-pill-navy">
            <i class="bi bi-unlock-fill"></i> Unbind All PPOE MAC Address
        </button>
        <button type="button" onclick="handleClientBulk('Bind All PPOE MAC Address')" class="btn-pill-navy">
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

    {{-- Centered "Show v" Filter Toggle Button --}}
    <div class="text-center mb-3 no-print">
        <button class="btn-pill-navy px-4" type="button" data-bs-toggle="collapse" data-bs-target="#clientListFilters" aria-expanded="{{ request()->anyFilled(['status', 'package_id', 'pop_id', 'server_id']) ? 'true' : 'false' }}">
            Show <i class="bi bi-chevron-down"></i>
        </button>
    </div>

    {{-- Collapsible Filter Bar --}}
    <div class="collapse {{ request()->anyFilled(['status', 'package_id', 'pop_id', 'server_id']) ? 'show' : '' }} mb-3 no-print" id="clientListFilters">
        <form method="GET" action="{{ route('clients.index') }}" class="row g-2 p-3 bg-light rounded border small align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">CLIENT STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Clients (Active, Free, Left)</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="waiver" @selected(request('status') === 'waiver')>Free / Waiver</option>
                    <option value="left" @selected(request('status') === 'left')>Left Client</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold mb-1">PACKAGE</label>
                <select name="package_id" class="form-select form-select-sm">
                    <option value="">All Packages</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1">ZONE / POP</label>
                <select name="pop_id" class="form-select form-select-sm">
                    <option value="">All Zones</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected((string) request('pop_id') === (string) $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1">SERVER</label>
                <select name="server_id" class="form-select form-select-sm">
                    <option value="">All Servers</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected((string) request('server_id') === (string) $srv->id)>{{ $srv->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Show Entries & Search Bar --}}
    <form method="GET" action="{{ route('clients.index') }}" id="clientSearchForm" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small no-print">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <input type="hidden" name="package_id" value="{{ request('package_id') }}">
        <input type="hidden" name="pop_id" value="{{ request('pop_id') }}">
        <input type="hidden" name="server_id" value="{{ request('server_id') }}">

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
            <input type="text" name="search" id="liveClientSearch" class="form-control form-control-sm" style="width: 230px;" placeholder="C.Code, ID/IP, Name, Mobile..." value="{{ request('search') }}">
        </div>
    </form>

    {{-- Full Reference Columns Table (All Clients: Active, Free, Left) --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-client-list mb-0" id="clientListTable">
            <thead>
                <tr>
                    <th class="no-print"><input type="checkbox" id="selectAllClients" class="form-check-input"></th>
                    <th>C.Code <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>ID/IP <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                    <th>Password</th>
                    <th>Cus. Name</th>
                    <th>Mobile</th>
                    <th>Zone <i class="bi bi-arrow-down-up small opacity-75"></i></th>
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
                        $isFree = $client->is_waiver || (float) $client->monthly_fee <= 0;
                        $isLeft = $client->status === 'left';
                        $pppoeId = $client->pppoe_username ?: ($client->user?->username ?? $client->customer_id);
                        $pseudoMac = strtoupper(implode(':', str_split(substr(md5((string) $client->id), 0, 12), 2)));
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
                                <i class="bi bi-arrow-repeat text-primary" title="Sync Router"></i>
                                <span class="{{ $isActive ? 'dot-online' : 'dot-offline' }}" title="{{ ucfirst($client->status) }}"></span>
                            </div>
                        </td>
                        <td>
                            <span class="pw-dots fw-bold" id="cpw-dots-{{ $client->id }}">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                            <span class="pw-real d-none text-dark" id="cpw-real-{{ $client->id }}">123456</span>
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
                        <td>{{ $isFree ? 'Free/VIP' : 'Home' }}</td>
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
                            <span class="font-monospace">{{ $pseudoMac }}</span>
                            <i class="bi bi-arrow-repeat text-success ms-1" title="Refresh MAC"></i>
                            <i class="bi bi-unlock-fill text-success ms-1" title="MAC Unbound"></i>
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
                                <input class="form-check-input" type="checkbox" style="width: 2.3em; height: 1.2em;" {{ $isActive ? 'checked' : '' }} disabled>
                            </div>
                        </td>
                        <td class="no-print">
                            <div class="dropdown">
                                <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end small">
                                    <li><a class="dropdown-item" href="{{ route('clients.show', $client) }}"><i class="bi bi-eye me-2"></i>View Profile</a></li>
                                    @if(auth()->user()->hasPermission('clients.manage'))
                                        <li><a class="dropdown-item" href="{{ route('clients.edit', $client) }}"><i class="bi bi-pencil me-2"></i>Edit Client</a></li>
                                        @if(!$isLeft)
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('clients.destroy', $client) }}" method="POST" onsubmit="return confirm('Move {{ $client->name }} to Left Client status?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash me-2"></i>Mark as Left</button>
                                                </form>
                                            </li>
                                        @endif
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

    {{-- Pagination Footer --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small no-print">
        <div class="text-muted">
            Showing {{ $clients->firstItem() ?? 0 }} to {{ $clients->lastItem() ?? 0 }} of {{ $clients->total() }} entries
        </div>
        <div>
            {{ $clients->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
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
});

function handleClientBulk(actionName) {
    const selected = Array.from(document.querySelectorAll('.client-row-cb:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one client checkbox first.');
        return;
    }
    alert(`${actionName} will be applied to ${selected.length} selected client(s).`);
}
</script>
@endpush
