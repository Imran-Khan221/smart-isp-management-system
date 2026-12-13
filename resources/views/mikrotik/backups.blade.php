@extends('layouts.app')

@section('title', 'Mikrotik Backups - Smart ISP')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12.5px;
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
    .table-backup thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        border-color: #24466b;
        padding: 11px 10px;
    }
    .table-backup tbody td {
        font-size: 13px;
        text-align: center;
        vertical-align: middle;
        padding: 11px 10px;
    }
    .btn-modal-red {
        background-color: #ef4444;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 7px 24px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-modal-red:hover {
        background-color: #dc2626;
        color: #fff;
    }
    .btn-modal-blue {
        background-color: #1d9bf0;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 7px 24px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-modal-blue:hover {
        background-color: #0c85d0;
        color: #fff;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-cloud-arrow-up-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Mikrotik Backups</h4>
        <span class="text-muted small">Backup Mikrotik Server</span>
    </div>
    <x-breadcrumbs :items="['Mikrotik Server' => route('mikrotik.index'), 'Server Backup' => null]" />
</div>

<div class="saas-card p-3">
    {{-- Top Right Create Backup Pill Button --}}
    <div class="d-flex justify-content-end mb-3">
        @if(auth()->user()->hasPermission('mikrotik.manage'))
            <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#generateBackupModal">
                <i class="bi bi-plus-circle-fill text-info"></i> Create Backup
            </button>
        @endif
    </div>

    {{-- Show Entries & Search Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select class="form-select form-select-sm" style="width: 75px;">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" id="liveBackupSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Search backup file...">
        </div>
    </div>

    {{-- Reference Style Backup Table --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-backup mb-0" id="backupTable">
            <thead>
                <tr>
                    <th style="width: 25%;">Time</th>
                    <th style="width: 50%;">Backup File Name</th>
                    <th style="width: 25%;">Download</th>
                </tr>
            </thead>
            <tbody>
                @forelse($backups as $bkp)
                    <tr>
                        <td>{{ $bkp->created_at?->format('d M Y h:i A') }}</td>
                        <td class="fw-semibold text-dark">
                            {{ $bkp->backup_name }}
                            <span class="badge bg-light text-secondary border ms-1">{{ $bkp->server?->name }}</span>
                        </td>
                        <td>
                            <a href="data:text/plain;charset=utf-8,{{ urlencode('# MikroTik RouterOS Backup: '.$bkp->backup_name.' | Server: '.$bkp->server?->name.' | Date: '.$bkp->created_at) }}"
                               download="{{ $bkp->backup_name }}.backup"
                               class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-download me-1"></i> Download
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-4 text-muted">No data available in table</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer Pagination Info --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small">
        <div class="text-muted">
            Showing {{ $backups->firstItem() ?? 0 }} to {{ $backups->lastItem() ?? 0 }} of {{ $backups->total() }} entries
        </div>
        <div>
            {{ $backups->links() }}
        </div>
    </div>
</div>

{{-- Reference Style "Generate Backup" Modal --}}
@if(auth()->user()->hasPermission('mikrotik.manage'))
<div class="modal fade" id="generateBackupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="generateBackupForm" method="POST" class="modal-content border-0 shadow-lg p-2">
            @csrf
            <div class="modal-header border-0 pb-1">
                <h4 class="modal-title fw-normal text-dark">Generate Backup</h4>
                <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="mb-3">
                    <select id="backupServerSelect" class="form-select" required>
                        <option value="">Select</option>
                        @foreach($servers as $srv)
                            <option value="{{ route('mikrotik.backup.create', $srv) }}">{{ $srv->name }} ({{ $srv->host }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <button type="button" id="clearBackupSelectBtn" class="btn-modal-red w-100">Clear</button>
                    </div>
                    <div class="col-6">
                        <button type="submit" class="btn-modal-blue w-100">Save</button>
                    </div>
                </div>
                <div class="text-end mt-2">
                    <button type="button" class="btn-modal-red px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const serverSelect = document.getElementById('backupServerSelect');
    const backupForm = document.getElementById('generateBackupForm');
    const clearBtn = document.getElementById('clearBackupSelectBtn');

    serverSelect?.addEventListener('change', function () {
        backupForm.action = this.value || '';
    });

    clearBtn?.addEventListener('click', function () {
        serverSelect.value = '';
        backupForm.action = '';
    });

    backupForm?.addEventListener('submit', function (e) {
        if (!serverSelect.value) {
            e.preventDefault();
            alert('Please select a MikroTik server first.');
        }
    });

    // Live table filter
    const searchInput = document.getElementById('liveBackupSearch');
    const rows = document.querySelectorAll('#backupTable tbody tr');
    searchInput?.addEventListener('keyup', function () {
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});
</script>
@endpush
