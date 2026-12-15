@extends('layouts.app')

@section('title', 'Package - Configure Package')

@push('styles')
<style>
    .btn-pill-navy {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .table-cfg-pkg thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        padding: 10px 8px;
    }
    .table-cfg-pkg tbody td {
        font-size: 12.5px;
        text-align: center;
        vertical-align: middle;
        padding: 10px 8px;
    }
    .badge-pkg-personal {
        background-color: #f59e0b;
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 14px;
        border-radius: 14px;
        display: inline-block;
    }
    .lbl-modal-upper {
        font-size: 10.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 5px;
        display: block;
    }
    .vas-radio-box {
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 6px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
    }
    .btn-modal-clear {
        background-color: #ef4444;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 8px 20px;
        font-size: 13px;
        font-weight: 600;
        width: 100%;
    }
    .btn-modal-clear:hover {
        background-color: #dc2626;
    }
    .btn-modal-save {
        background-color: #1d9bf0;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 8px 20px;
        font-size: 13px;
        font-weight: 600;
        width: 100%;
    }
    .btn-modal-save:hover {
        background-color: #0c85d0;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-diagram-3-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Package</h4>
        <span class="text-muted small">
            @if(!empty($activePop))
                POP Tariff Packages ({{ $activePop->tariff_name ?: 'Default' }})
            @else
                Configure Package
            @endif
        </span>
    </div>
    <x-breadcrumbs :items="['Configuration' => route('pops.index'), 'Package' => null]" />
</div>

<div class="saas-card p-3">
    @if(!empty($activePop))
        <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-tags-fill me-1"></i>
            Showing packages &amp; billing rates configured by Tariff <strong>{{ $activePop->tariff_name ?: 'Default' }}</strong>
            for <strong>{{ $activePop->name }}</strong>.
        </div>
    @else
        {{-- Top Right "+ Package" Pill Button --}}
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddCfgPackageModal()">
                <i class="bi bi-plus-circle-fill text-info"></i> Package
            </button>
        </div>
    @endif

    {{-- Show Entries & Search Bar --}}
    <form method="GET" action="{{ route('packages.index') }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted fw-semibold">SHOW</span>
            <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                <?php
                    foreach ([10, 25, 50, 100] as $sz) {
                        $sel = ((int) request('per_page', 10) === $sz) ? 'selected' : '';
                        echo '<option value="'.$sz.'" '.$sel.'>'.$sz.'</option>';
                    }
                ?>
            </select>
            <span class="text-muted fw-semibold">ENTRIES</span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" name="search" id="cfgPkgLiveSearch" class="form-control form-control-sm" style="width: 220px;" value="{{ request('search') }}">
        </div>
    </form>

    {{-- Packages Table (POP Screenshot Layout vs Admin Layout) --}}
    <div class="table-responsive">
        @if(!empty($activePop))
            <table class="table table-bordered table-hover table-cfg-pkg mb-0" id="cfgPackagesTable">
                <thead>
                    <tr>
                        <th>PackageName</th>
                        <th>ServerName</th>
                        <th>Protocol</th>
                        <th>Profile</th>
                        <th>BuyingRate</th>
                        <th>SellingRate</th>
                        <th>ValidityDays</th>
                        <th>Min R.Days</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $pkg)
                        @php
                            $bRate = (float) ($pkg->buying_rate ?? $pkg->tariff_price ?? $pkg->monthly_price);
                            $sRate = (float) ($pkg->selling_rate ?? $pkg->monthly_price);
                            $srvName = $pkg->tariff_server ?? ($activePop->server?->name ?? 'RE');
                            $proto = strtoupper((string) ($pkg->tariff_protocol ?? 'PPPOE'));
                            $prof = $pkg->tariff_profile ?? ($pkg->mikrotik_profile ?: $pkg->name);
                            $vDays = (int) ($pkg->tariff_validity ?? $pkg->validity_days ?? 30);
                            $mDays = (int) ($pkg->tariff_min_days ?? 1);
                        @endphp
                        <tr>
                            <td class="fw-medium">{{ $pkg->name }}</td>
                            <td>{{ $srvName }}</td>
                            <td>{{ $proto }}</td>
                            <td>{{ $prof }}</td>
                            <td class="fw-semibold">{{ number_format($bRate, 0, '.', '') }}</td>
                            <td class="fw-bold text-primary">{{ number_format($sRate, 0, '.', '') }}</td>
                            <td>{{ $vDays }}</td>
                            <td>{{ $mDays }}</td>
                            <td>
                                <button type="button"
                                        class="btn btn-link p-0 text-success edit-pop-selling-btn"
                                        data-url="{{ route('packages.sellingRate', $pkg) }}"
                                        data-name="{{ $pkg->name }}"
                                        data-server="{{ $srvName }}"
                                        data-protocol="{{ $proto }}"
                                        data-profile="{{ $prof }}"
                                        data-buying="{{ number_format($bRate, 0, '.', '') }}"
                                        data-selling="{{ number_format($sRate, 0, '.', '') }}"
                                        title="Edit Selling Rate">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-4 text-muted">No packages configured under your assigned Tariff ({{ $activePop->tariff_name ?: 'Default' }}).</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- POP User Edit Package Selling Rate Modal (matches screenshot) --}}
            <div class="modal fade" id="popEditSellingModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="" method="POST" id="popEditSellingForm" class="modal-content border-0 shadow-lg">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-bottom">
                            <h5 class="modal-title fw-bold">Edit Package</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 small">
                            <div class="mb-3">
                                <label class="field-lbl">PACKAGE NAME</label>
                                <input type="text" id="pesName" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="field-lbl">SERVER NAME</label>
                                <input type="text" id="pesServer" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="field-lbl">PROTOCOL</label>
                                <input type="text" id="pesProtocol" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="field-lbl">PROFILE</label>
                                <input type="text" id="pesProfile" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="field-lbl">BUYING RATE</label>
                                <input type="text" id="pesBuying" class="form-control form-control-sm bg-light fw-semibold" readonly>
                            </div>
                            <div class="mb-2">
                                <label class="field-lbl">SELLING RATE <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="selling_rate" id="pesSelling" class="form-control form-control-sm fw-bold" required>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-danger btn-sm px-5" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-outline-secondary btn-sm px-5 fw-semibold text-dark">
                                <i class="bi bi-check-circle-fill text-success me-1"></i> Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <table class="table table-bordered table-hover table-cfg-pkg mb-0" id="cfgPackagesTable">
                <thead>
                    <tr>
                        <th style="width: 7%;">Serial</th>
                        <th style="width: 16%;">Package Name</th>
                        <th style="width: 13%;">Package Type</th>
                        <th style="width: 12%;">B. Allocated MB</th>
                        <th style="width: 8%;">Price</th>
                        <th style="width: 7%;">VAS</th>
                        <th style="width: 29%;">Description</th>
                        <th style="width: 8%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $serialStart = ($packages->firstItem() ?? 1);
                        foreach ($packages as $idx => $pkg) {
                            $m = $packageMeta[$pkg->id] ?? [];
                            $pType = $m['client_type'] ?? 'Personal';
                            $pVas = $m['vas'] ?? '';
                            $pShow = !empty($m['show_on_profile']) ? '1' : '0';
                            $pAssign = $m['vas_assign'] ?? 'auto';
                            $updateUrl = route('packages.update', $pkg);
                            $delUrl = route('packages.destroy', $pkg);

                            echo '<tr>';
                            echo '<td>'.($serialStart + $idx).'</td>';
                            echo '<td class="fw-medium">'.e($pkg->name).'</td>';
                            echo '<td><span class="badge-pkg-personal" title="This Package is only available in admin & employee panel.">'.e($pType).'</span></td>';
                            echo '<td>'.(int) $pkg->download_speed_mbps.'</td>';
                            echo '<td>৳'.number_format((float) $pkg->monthly_price, 0).'</td>';
                            echo '<td>'.e($pVas).'</td>';
                            echo '<td style="white-space: normal;">'.e($pkg->description ?: '').'</td>';
                            echo '<td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-cfg-pkg-btn" '
                                .'data-url="'.e($updateUrl).'" '
                                .'data-name="'.e($pkg->name).'" '
                                .'data-price="'.number_format((float) $pkg->monthly_price, 0, '.', '').'" '
                                .'data-bw="'.(int) $pkg->download_speed_mbps.'" '
                                .'data-type="'.e($pType).'" '
                                .'data-vas="'.e($pVas).'" '
                                .'data-assign="'.e($pAssign).'" '
                                .'data-show="'.$pShow.'" '
                                .'data-desc="'.e($pkg->description ?: '').'" '
                                .'title="Edit Package"><i class="bi bi-pencil-square"></i></button>';

                            echo '<form action="'.e($delUrl).'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete package '.e($pkg->name).'?\')">'
                                .csrf_field().method_field('DELETE')
                                .'<button type="submit" class="btn btn-link p-0 text-danger" title="Delete Package"><i class="bi bi-trash-fill"></i></button>'
                                .'</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        if ($packages->isEmpty()) {
                            echo '<tr><td colspan="8" class="py-4 text-muted">No packages found. Click <strong>+ Package</strong> to create one.</td></tr>';
                        }
                    ?>
                </tbody>
            </table>
        @endif
    </div>

    {{-- Pagination Footer --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small">
        <div class="text-muted">
            Showing {{ $packages->firstItem() ?? 0 }} to {{ $packages->lastItem() ?? 0 }} of {{ $packages->total() }} entries
        </div>
        <div>
            {{ $packages->links() }}
        </div>
    </div>
</div>

{{-- Reference Screenshot 1: "Add Package" Modal --}}
<div class="modal fade" id="cfgPackageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('packages.store') }}" method="POST" id="cfgPackageForm" class="modal-content border-0 shadow-lg p-2">
            @csrf
            <input type="hidden" name="_method" id="cfgPkgMethodInput" value="POST">

            <div class="modal-header border-0 pb-1">
                <h4 class="modal-title fw-normal text-dark" id="cfgPkgModalTitle">Add Package</h4>
                <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body pt-2 small">
                {{-- CLIENT TYPE Dropdown (Select, Home, Corporate, VIP, OFFICE STAFF, personal) --}}
                <div class="mb-3">
                    <label class="lbl-modal-upper">CLIENT TYPE</label>
                    <select name="client_type" id="cfgClientTypeSelect" class="form-select">
                        <option value="Personal">Select</option>
                        <option value="Home">Home</option>
                        <option value="Corporate">Corporate</option>
                        <option value="VIP">VIP</option>
                        <option value="OFFICE STAFF">OFFICE STAFF</option>
                        <option value="Personal">personal</option>
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-8">
                        <label class="lbl-modal-upper">PACKAGE NAME <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="cfgPkgNameInput" class="form-control" placeholder="e.g. Starter P1 (500)" required>
                    </div>
                    <div class="col-md-4">
                        <label class="lbl-modal-upper">PRICE (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="monthly_price" id="cfgPkgPriceInput" class="form-control" placeholder="500" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="lbl-modal-upper">BANDWIDTH_ALLOCATION MB (ONLY FOR BTRC REPORT) <span class="text-danger">*</span></label>
                    <input type="number" name="download_speed_mbps" id="cfgPkgBwInput" class="form-control" placeholder="e.g. 5" required>
                </div>

                <div class="mb-3">
                    <label class="lbl-modal-upper">ADD VAS (VALUE ADDED SERVICE)</label>
                    <select name="vas_name" id="cfgVasSelect" class="form-select">
                        <option value="">Select Vas</option>
                        <option value="Real IP">Real IP</option>
                        <option value="BDIX Boost">BDIX Boost</option>
                        <option value="IPTV / OTT">IPTV / OTT</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="lbl-modal-upper">VAS USER ASSIGN OPTION</label>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="vas-radio-box">
                            <input type="radio" name="vas_assign" value="auto" id="vasAssignAuto" checked> ADD AUTOMATICALLY
                        </label>
                        <label class="vas-radio-box">
                            <input type="radio" name="vas_assign" value="manual" id="vasAssignManual"> ADD MANUALLY
                        </label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="lbl-modal-upper">DESCRIPTION</label>
                    <textarea name="description" id="cfgPkgDescInput" rows="2" class="form-control" placeholder="2AM-8PM- 5Mbps Internet 10Mbps Facebook 50Mbps YouTube BDIX-50Mbps"></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <label class="lbl-modal-upper mb-0">DO YOU WANT THIS TO BE DISPLAYED ON YOUR CLIENT PROFILE? <i class="bi bi-question-circle-fill text-dark"></i></label>
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-muted" style="font-size: 11px;">NO</span>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="show_on_profile" value="1" id="cfgShowProfileSwitch" style="width: 2.4em; height: 1.2em;">
                        </div>
                        <span class="fw-bold text-muted" style="font-size: 11px;">YES</span>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <button type="button" onclick="clearCfgPackageForm()" class="btn-modal-clear">Clear</button>
                    </div>
                    <div class="col-6">
                        <button type="submit" class="btn-modal-save">Save</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-extract price if typed inside parentheses like "Gold P4 (800)"
    const nameInput = document.getElementById('cfgPkgNameInput');
    const priceInput = document.getElementById('cfgPkgPriceInput');
    nameInput?.addEventListener('input', function () {
        const match = this.value.match(/\((\d+(?:\.\d+)?)\)/);
        if (match && (!priceInput.value || priceInput.dataset.auto === '1')) {
            priceInput.value = match[1];
            priceInput.dataset.auto = '1';
        }
    });
    priceInput?.addEventListener('input', function () {
        this.dataset.auto = '0';
    });

    // Edit button inside Configuration -> Package table
    document.querySelectorAll('.edit-cfg-pkg-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('cfgPkgModalTitle').textContent = 'Edit Package';
            document.getElementById('cfgPackageForm').action = this.dataset.url;
            document.getElementById('cfgPkgMethodInput').value = 'PUT';

            document.getElementById('cfgPkgNameInput').value = this.dataset.name;
            document.getElementById('cfgPkgPriceInput').value = this.dataset.price;
            document.getElementById('cfgPkgBwInput').value = this.dataset.bw;
            document.getElementById('cfgClientTypeSelect').value = this.dataset.type || 'Personal';
            document.getElementById('cfgVasSelect').value = this.dataset.vas || '';
            document.getElementById('cfgPkgDescInput').value = this.dataset.desc || '';
            document.getElementById('cfgShowProfileSwitch').checked = (this.dataset.show === '1');

            if (this.dataset.assign === 'manual') {
                document.getElementById('vasAssignManual').checked = true;
            } else {
                document.getElementById('vasAssignAuto').checked = true;
            }

            new bootstrap.Modal(document.getElementById('cfgPackageModal')).show();
        });
    });

    document.querySelectorAll('.edit-pop-selling-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = document.getElementById('popEditSellingForm');
            if (!form) return;
            form.action = this.dataset.url;
            document.getElementById('pesName').value = this.dataset.name || '';
            document.getElementById('pesServer').value = this.dataset.server || '';
            document.getElementById('pesProtocol').value = this.dataset.protocol || 'PPPOE';
            document.getElementById('pesProfile').value = this.dataset.profile || '';
            document.getElementById('pesBuying').value = this.dataset.buying || '0';
            document.getElementById('pesSelling').value = this.dataset.selling || '0';
            new bootstrap.Modal(document.getElementById('popEditSellingModal')).show();
        });
    });

    // Live table filter on search
    document.getElementById('cfgPkgLiveSearch')?.addEventListener('keyup', function () {
        const term = this.value.toLowerCase().trim();
        document.querySelectorAll('#cfgPackagesTable tbody tr').forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});

function openAddCfgPackageModal() {
    document.getElementById('cfgPkgModalTitle').textContent = 'Add Package';
    document.getElementById('cfgPackageForm').action = '{{ route('packages.store') }}';
    document.getElementById('cfgPkgMethodInput').value = 'POST';
    clearCfgPackageForm();
    new bootstrap.Modal(document.getElementById('cfgPackageModal')).show();
}

function clearCfgPackageForm() {
    document.getElementById('cfgClientTypeSelect').value = 'Personal';
    document.getElementById('cfgPkgNameInput').value = '';
    document.getElementById('cfgPkgPriceInput').value = '';
    document.getElementById('cfgPkgPriceInput').dataset.auto = '1';
    document.getElementById('cfgPkgBwInput').value = '';
    document.getElementById('cfgVasSelect').value = '';
    document.getElementById('vasAssignAuto').checked = true;
    document.getElementById('cfgPkgDescInput').value = '';
    document.getElementById('cfgShowProfileSwitch').checked = false;
}
</script>
@endpush
