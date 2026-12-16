@extends('layouts.app')

@section('title', 'Mikrotik Clients - Import From Mikrotik')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 15px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .btn-pill-red {
        background-color: #d93829;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-pill-sky {
        background-color: #5bc0de;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .table-mk-clients thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        border-color: #24466b;
        padding: 10px 8px;
    }
    .table-mk-clients tbody td {
        font-size: 12.5px;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        padding: 10px 8px;
    }
    .badge-unique {
        background-color: #f59e0b;
        color: #ffffff;
        font-weight: 600;
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 4px;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-card-list fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Mikrotik Clients</h4>
        <span class="text-muted small">Export Mikrotik Clients</span>
    </div>
    <x-breadcrumbs :items="['Mikrotik Server' => route('mikrotik.index'), 'Mikrotik Client List' => null]" />
</div>

<div class="saas-card p-3">
    {{-- Top Right Action Pill Buttons --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
        <button type="button" onclick="exportMkTableCsv()" class="btn-pill-navy">
            <i class="bi bi-file-earmark-excel"></i> Generate Excel
        </button>
        <button type="button" onclick="submitSelectedImport()" class="btn-pill-navy">
            <i class="bi bi-person-plus-fill"></i> Export To Client List
        </button>
        <button type="button" onclick="submitSelectedImport()" class="btn-pill-navy">
            <i class="bi bi-hdd-network"></i> Export To MACReseller
        </button>
    </div>

    {{-- 4 Filter Dropdowns --}}
    <form method="GET" action="{{ route('mikrotik.import') }}" id="mkImportFilterForm">
        <div class="row g-3 mb-2 small">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1" style="font-size: 11px;">SERVERS</label>
                <select name="server_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @forelse($servers as $srv)
                        <option value="{{ $srv->id }}" @selected($selectedServer?->id === $srv->id)>({{ $srv->name }})</option>
                    @empty
                        <option value="">No Enabled Server</option>
                    @endforelse
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1" style="font-size: 11px;">PROTOCOL</label>
                <select name="protocol" class="form-select form-select-sm">
                    <option value="PPPOE" selected>PPPOE</option>
                    <option value="HOTSPOT">HOTSPOT</option>
                    <option value="STATIC">STATIC IP</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1" style="font-size: 11px;">PROFILE</label>
                <select name="profile" id="profileFilterSelect" class="form-select form-select-sm">
                    <option value="">Select</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->name }}" @selected(request('profile') === $pkg->name)>{{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1" style="font-size: 11px;">USER TYPE</label>
                <select name="user_type" id="userTypeFilterSelect" class="form-select form-select-sm">
                    <option value="Unique" @selected(($userType ?? 'Unique') === 'Unique')>Unique (Not Imported)</option>
                    <option value="All" @selected(($userType ?? 'Unique') === 'All')>All Users</option>
                    <option value="Imported" @selected(($userType ?? 'Unique') === 'Imported')>Already Imported</option>
                </select>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-3">
            <a href="{{ route('mikrotik.import') }}" class="btn-pill-red text-decoration-none">
                <i class="bi bi-x-circle-fill"></i> Clear Filter
            </a>
            <button type="submit" class="btn-pill-sky">
                <i class="bi bi-search"></i> Apply Filter
            </button>
        </div>
    </form>

    {{-- Show Entries & Search Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select id="mkImportShowEntries" class="form-select form-select-sm" style="width: 85px;">
                <option value="100" selected>100</option>
                <option value="50">50</option>
                <option value="25">25</option>
                <option value="500">500</option>
                <option value="1000">1000</option>
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" id="liveMkClientSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Search username or profile...">
        </div>
    </div>

    {{-- Import Form Wrapping Table --}}
    <form action="{{ route('mikrotik.import.execute') }}" method="POST" id="executeMkImportForm">
        @csrf
        <input type="hidden" name="server_id" value="{{ $selectedServer?->id }}">
        <input type="hidden" name="package_id" value="{{ $packages->first()?->id }}">
        <input type="hidden" name="pop_id" value="{{ $activePop?->id ?? $selectedServer?->pop_id }}">

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-mk-clients mb-0" id="mkClientsTable">
                <thead>
                    <tr>
                        <th>Name <i class="bi bi-arrow-down-up small opacity-75"></i></th>
                        <th>Password</th>
                        <th>Service</th>
                        <th>Profile</th>
                        <th>Caller ID</th>
                        <th>Server Name</th>
                        <th>Logout Time</th>
                        <th>User Status</th>
                        <th>Branch</th>
                        <th>Action</th>
                        <th>Export</th>
                        <th class="text-center"><input type="checkbox" id="selectAllMkSecrets" class="form-check-input"></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $secrets = $preview['secrets'] ?? [];
                    @endphp
                    @forelse($secrets as $i => $sec)
                        @php
                            $uName = is_array($sec) ? ($sec['name'] ?? $sec['username'] ?? 'user_'.$i) : $sec;
                            $uPass = is_array($sec) ? ($sec['password'] ?? '123456') : '123456';
                            $uService = is_array($sec) ? ($sec['service'] ?? 'pppoe') : 'pppoe';
                            $uProfile = is_array($sec) ? ($sec['profile'] ?? ($packages->first()?->name ?? 'Default-500TK')) : ($packages->first()?->name ?? 'Default-500TK');
                            $uCaller = is_array($sec) ? ($sec['caller_id'] ?? 'N/A') : 'N/A';
                            $uLogout = is_array($sec) ? ($sec['last_logged_out'] ?? '01/01/1970 12:00 AM') : '01/01/1970 12:00 AM';
                        @endphp
                        <tr>
                            <td class="fw-medium">{{ $uName }}</td>
                            <td>
                                <span class="sec-dots fw-bold" id="sec-mask-{{ $i }}">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                <span class="sec-real d-none text-dark" id="sec-real-{{ $i }}">{{ $uPass }}</span>
                                <button type="button" class="btn btn-link p-0 ms-1 text-dark toggle-sec-pw" data-idx="{{ $i }}">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </td>
                            <td>{{ $uService }}</td>
                            <td>{{ $uProfile }}</td>
                            <td>{{ $uCaller }}</td>
                            <td>({{ $selectedServer?->name ?? 'Main-Server' }})</td>
                            <td>{{ $uLogout }}</td>
                            <td>
                                @if(!empty($sec['is_imported']))
                                    <span class="badge bg-success">Imported</span>
                                @else
                                    <span class="badge-unique">Unique</span>
                                @endif
                            </td>
                            <td>{{ $selectedServer?->pop?->name ?? 'N/A' }}</td>
                            <td>
                                <div class="form-check form-switch d-inline-block mb-0">
                                    <input class="form-check-input" type="checkbox">
                                </div>
                            </td>
                            <td>
                                <button type="button" class="btn btn-link p-0 text-success single-export-btn" data-username="{{ $uName }}" title="Export This Client">
                                    <i class="bi bi-person-plus-fill fs-5"></i>
                                </button>
                            </td>
                            <td>
                                <input type="checkbox" name="selected[]" value="{{ $uName }}" class="form-check-input mk-secret-cb">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="py-4 text-muted">No PPPoE secrets found on selected MikroTik server.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Eye toggle for secret passwords
    document.querySelectorAll('.toggle-sec-pw').forEach(btn => {
        btn.addEventListener('click', function () {
            const idx = this.dataset.idx;
            document.getElementById('sec-mask-' + idx)?.classList.toggle('d-none');
            document.getElementById('sec-real-' + idx)?.classList.toggle('d-none');
        });
    });

    // Select all checkboxes
    document.getElementById('selectAllMkSecrets')?.addEventListener('change', function () {
        document.querySelectorAll('.mk-secret-cb').forEach(cb => cb.checked = this.checked);
    });

    // Single green user icon export
    document.querySelectorAll('.single-export-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetUser = this.dataset.username;
            document.querySelectorAll('.mk-secret-cb').forEach(cb => {
                cb.checked = (cb.value === targetUser);
            });
            document.getElementById('executeMkImportForm').submit();
        });
    });

    // Live search filter
    const searchInput = document.getElementById('liveMkClientSearch');
    const rows = document.querySelectorAll('#mkClientsTable tbody tr');
    searchInput?.addEventListener('keyup', function () {
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});

function submitSelectedImport() {
    const checked = document.querySelectorAll('.mk-secret-cb:checked');
    if (checked.length === 0) {
        alert('Please select at least one client checkbox to export.');
        return;
    }
    document.getElementById('executeMkImportForm').submit();
}

function exportMkTableCsv() {
    const rows = Array.from(document.querySelectorAll('#mkClientsTable tr'));
    const csv = rows.map(r => Array.from(r.cells).slice(0, 9).map(c => `"${c.innerText.trim()}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'mikrotik-clients.csv';
    a.click();
}
</script>
@endpush
