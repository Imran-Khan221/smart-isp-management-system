@extends('layouts.app')

@section('title', 'Bulk Clients Import - Smart ISP')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 7px 16px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .table-bulk-import thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        border-color: #24466b;
        padding: 10px 8px;
    }
    .table-bulk-import tbody td {
        font-size: 12px;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        padding: 8px;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-people-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Bulk Clients Import</h4>
        <span class="text-danger fst-italic small fw-semibold">(Your Uploaded Data Will No Longer Available After 24 Hours!!!)</span>
    </div>
    <x-breadcrumbs :items="['Client' => route('clients.index'), 'Bulk Import' => null]" />
</div>

<div class="saas-card p-3">
    {{-- Learn How to Import Toggle --}}
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="fw-bold small text-dark">Learn How to Import Clients...</span>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="toggleImportGuide" style="cursor: pointer;">
        </div>
    </div>

    <div class="alert alert-light border small d-none mb-3" id="importGuideBox">
        <strong>CSV / Excel Format Instructions:</strong> Download the sample file using <em>Download Sample Excel</em>, fill in your client columns (<code>Name, Mobile, Area, UserName, Address</code>), then click <em>Upload Importable Clients(Excel)</em> to preview and save all clients directly into the system.
    </div>

    {{-- 4 Pill Action Buttons --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="downloadSampleCsv()" class="btn-pill-navy">
                <i class="bi bi-file-earmark-arrow-down-fill"></i> Download Sample Excel
            </button>
            <button type="button" onclick="clearBulkTable()" class="btn-pill-navy">
                <i class="bi bi-brush-fill"></i> Clear All Clients
            </button>
        </div>

        <div>
            <button type="button" onclick="document.getElementById('bulkCsvFileInput').click()" class="btn-pill-navy">
                <i class="bi bi-file-earmark-arrow-up-fill"></i> Upload Importable Clients(Excel)
            </button>
        </div>

        <div>
            <button type="button" onclick="submitBulkImportForm()" class="btn-pill-navy">
                <i class="bi bi-file-earmark-excel-fill"></i> Download Edited Data
            </button>
        </div>
    </div>

    {{-- Hidden Form for Actual Database Import --}}
    <form action="{{ route('mikrotik.bulkImport.execute') }}" method="POST" enctype="multipart/form-data" id="bulkImportSubmitForm" class="row g-2 mb-3 p-2 bg-light rounded border small align-items-end">
        @csrf
        <input type="file" name="csv_file" id="bulkCsvFileInput" accept=".csv,.txt" class="d-none">
        <div class="col-md-3">
            <label class="form-label fw-bold mb-1">DEFAULT PACKAGE *</label>
            <select name="package_id" class="form-select form-select-sm" required>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg->id }}">{{ $pkg->name }} (৳{{ number_format((float) $pkg->monthly_price, 0) }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold mb-1">DEFAULT ZONE / POP</label>
            <select name="pop_id" class="form-select form-select-sm">
                <option value="">Select Zone</option>
                @foreach($pops as $pop)
                    <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold mb-1">MIKROTIK SERVER</label>
            <select name="server_id" class="form-select form-select-sm">
                <option value="">Select Server</option>
                @foreach($servers as $srv)
                    <option value="{{ $srv->id }}">{{ $srv->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">
                <i class="bi bi-cloud-upload me-1"></i> Save &amp; Import All Clients
            </button>
        </div>
    </form>

    {{-- Show Entries & Search Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select class="form-select form-select-sm" style="width: 75px;">
                <option value="all" selected>All</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" id="liveBulkSearch" class="form-control form-control-sm" style="width: 220px;">
        </div>
    </div>

    {{-- Full 22-Column Horizontal Scroll Table --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-bulk-import mb-0" id="bulkPreviewTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>NationalID</th>
                    <th>Address</th>
                    <th>Zone</th>
                    <th>Conn.Type</th>
                    <th>Server</th>
                    <th>Prot.Type</th>
                    <th>Profile</th>
                    <th>UserName</th>
                    <th>Password</th>
                    <th>R.Address</th>
                    <th>C.Type</th>
                    <th>Package</th>
                    <th>B.Status</th>
                    <th>M.Bill</th>
                    <th>Bill.Month</th>
                    <th>Join.Date</th>
                    <th>Exp.Date</th>
                    <th>Assign2Emp.</th>
                    <th>DateOfBirth(Opt.)</th>
                    <th>FatherName(Opt.)</th>
                    <th>MotherName(Opt.)</th>
                </tr>
            </thead>
            <tbody id="bulkPreviewBody">
                <tr>
                    <td colspan="24" class="py-4 text-muted">No data available in table</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small">
        <div class="text-muted" id="bulkTableCountInfo">Showing 0 to 0 of 0 entries</div>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item disabled"><span class="page-link">Previous</span></li>
                <li class="page-item active"><span class="page-link">1</span></li>
                <li class="page-item disabled"><span class="page-link">Next</span></li>
            </ul>
        </nav>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('toggleImportGuide')?.addEventListener('change', function () {
        document.getElementById('importGuideBox')?.classList.toggle('d-none', !this.checked);
    });

    // Preview CSV rows inside table when file selected
    document.getElementById('bulkCsvFileInput')?.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (evt) {
            const lines = evt.target.result.split(/\r?\n/).filter(l => l.trim() !== '');
            const tbody = document.getElementById('bulkPreviewBody');
            tbody.innerHTML = '';
            let count = 0;
            lines.forEach((line, idx) => {
                if (idx === 0 && line.toLowerCase().startsWith('name,')) return;
                const cols = line.split(',');
                count++;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${cols[0] || ''}</td>
                    <td>${cols[1] || ''}</td>
                    <td>${cols[2] || '-'}</td>
                    <td>-</td>
                    <td>${cols[4] || cols[2] || 'Dhaka'}</td>
                    <td>${cols[2] || 'Default'}</td>
                    <td>Optical Fiber</td>
                    <td>Main</td>
                    <td>PPPoE</td>
                    <td>Default</td>
                    <td>${cols[3] || ''}</td>
                    <td>******</td>
                    <td>-</td>
                    <td>Home</td>
                    <td>Standard</td>
                    <td>Active</td>
                    <td>500</td>
                    <td>{{ now()->format('M-Y') }}</td>
                    <td>{{ now()->format('d-m-Y') }}</td>
                    <td>10</td>
                    <td>Admin</td>
                    <td>-</td>
                    <td>-</td>
                    <td>-</td>
                `;
                tbody.appendChild(tr);
            });
            document.getElementById('bulkTableCountInfo').textContent = `Showing 1 to ${count} of ${count} entries`;
        };
        reader.readAsText(file);
    });

    // Live search
    document.getElementById('liveBulkSearch')?.addEventListener('keyup', function () {
        const term = this.value.toLowerCase().trim();
        document.querySelectorAll('#bulkPreviewBody tr').forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});

function downloadSampleCsv() {
    const sample = "Name,Mobile,Area,UserName,Address\nTahmid Jung,01715195511,Mirpur-1,tahmid-jung1500,House 12 Mirpur Dhaka\nMustagh Ahmed,01715024629,Uttara,mustagh-600,Sector 7 Uttara";
    const blob = new Blob([sample], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'sample-bulk-clients.csv';
    a.click();
}

function clearBulkTable() {
    document.getElementById('bulkCsvFileInput').value = '';
    document.getElementById('bulkPreviewBody').innerHTML = '<tr><td colspan="24" class="py-4 text-muted">No data available in table</td></tr>';
    document.getElementById('bulkTableCountInfo').textContent = 'Showing 0 to 0 of 0 entries';
}

function submitBulkImportForm() {
    const fileInput = document.getElementById('bulkCsvFileInput');
    if (!fileInput.files.length) {
        alert('Please upload a CSV/Excel file first using "Upload Importable Clients(Excel)".');
        return;
    }
    document.getElementById('bulkImportSubmitForm').submit();
}
</script>
@endpush
