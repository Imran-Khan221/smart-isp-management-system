@extends('layouts.app')

@section('title', 'POP Management - Smart ISP')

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
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-pill-navy:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .btn-pill-outline-navy {
        background-color: #ffffff;
        color: #16324f;
        border: 1.5px solid #16324f;
        border-radius: 20px;
        padding: 5px 15px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        cursor: pointer;
    }
    .btn-pill-outline-navy:hover {
        background-color: #f1f5f9;
        color: #16324f;
    }
    .btn-modal-red {
        background-color: #ef4444;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 7px 24px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-modal-red:hover {
        background-color: #dc2626;
        color: #ffffff;
    }
    .btn-modal-blue {
        background-color: #1d9bf0;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 7px 24px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-modal-blue:hover {
        background-color: #0c85d0;
        color: #ffffff;
    }
    .table-pop-navy thead th {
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
    .table-pop-navy tbody td {
        font-size: 12px;
        text-align: center;
        vertical-align: middle;
        padding: 9px 8px;
    }
    .pop-card-blue {
        background: linear-gradient(135deg, #0088cc 0%, #26c6da 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .pop-card-teal {
        background: linear-gradient(135deg, #169c9c 0%, #28b899 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .pop-card-purple {
        background: linear-gradient(135deg, #7952b3 0%, #6495ed 100%);
        color: #fff;
        border-radius: 6px;
        overflow: hidden;
    }
    .pop-card-footer {
        background: rgba(0, 0, 0, 0.14);
        font-size: 10.5px;
        padding: 4px 8px;
        text-align: center;
    }
    .form-sec-title {
        font-size: 15px;
        font-weight: 500;
        color: #334155;
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 16px;
    }
    .lbl-upper {
        font-size: 10.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 5px;
        display: block;
    }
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
    }
    .cfg-tab-pill.active {
        background-color: #16324f;
        color: #ffffff;
        border-color: #16324f;
    }
</style>
@endpush

@section('content')
@php
    $isPopModule = in_array($activeTab, ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);

    $popHeaders = [
        'pop-package' => ['Package Configuration', 'Configure Packages', 'POP', 'Package', 'bi-diagram-3-fill'],
        'tariff-config' => ['POP Tariffs', 'POP Tariff Config', 'POP', 'Tariff Config', 'bi-box-fill'],
        'add-pop' => ['Add POPs', 'Adding POP', 'POP', 'Add POPs', 'bi-person-plus-fill'],
        'pop-list' => ['POPs', 'All POPs', 'POP', 'POP List', 'bi-people-fill'],
        'pop-funding' => ['MAC Reseller Funding', 'MAC Reseller Fund', 'Mac Reseller', 'Reseller Funding', 'bi-funnel-fill'],
        'pgw-payments' => ['Client PGW Payments', 'Online Gateway Payments', 'POP', 'Client PGW Payments', 'bi-credit-card-fill'],
        'pgw-settlement' => ['PGW Transaction Settlement', 'Settlement Ledger', 'POP', 'PGW Settlement', 'bi-bank2'],
        'pop-notice' => ['POP Notice', 'Announcements & Alerts', 'POP', 'POP Notice', 'bi-megaphone-fill'],
        'sub-zone' => ['Sub Zone Management', 'Manage Sub Zones', 'Configuration', 'Sub Zone', 'bi-geo-alt-fill'],
        'zone' => ['Zone Management', 'Manage Zones', 'Configuration', 'Zone', 'bi-geo-alt-fill'],
    ];
    $hMeta = $popHeaders[$activeTab] ?? $popHeaders['zone'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi {{ $hMeta[4] }} fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">{{ $hMeta[0] }}</h4>
        <span class="text-muted small">{{ $hMeta[1] }}</span>
    </div>
    <x-breadcrumbs :items="[$hMeta[2] => route('pops.index', ['tab' => 'pop-list']), $hMeta[3] => null]" />
</div>

@if(!$isPopModule)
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

{{-- =====================================================================
     1. POP -> PACKAGE (Independent POP Package Configuration + Add Package Modal)
     ===================================================================== --}}
@if($activeTab === 'pop-package')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddPopPackageModal()">
                <i class="bi bi-plus-circle-fill text-info"></i> Package
            </button>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 75px;"><option>100</option><option>50</option></select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" id="popPkgSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Search POP package...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="popPkgTable">
                <thead>
                    <tr>
                        <th style="width: 10%;">Serial No.</th>
                        <th style="width: 22%;">Package Name</th>
                        <th style="width: 18%;">Bandwidth_Allocation MB</th>
                        <th style="width: 40%;">Package Details</th>
                        <th style="width: 10%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $seedJson = json_encode($popPackages);
                        foreach ($popPackages as $pIdx => $pp) {
                            $pName = $pp['name'] ?? '';
                            $pBw = $pp['bandwidth_mb'] ?? 5;
                            $pDet = $pp['details'] ?? '';
                            echo '<tr>';
                            echo '<td>'.($pIdx + 1).'</td>';
                            echo '<td class="fw-medium">'.e($pName).'</td>';
                            echo '<td>'.e($pBw).'</td>';
                            echo '<td>'.e($pDet).'</td>';
                            echo '<td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-pop-pkg-btn" data-idx="'.$pIdx.'" data-name="'.e($pName).'" data-bw="'.e($pBw).'" data-details="'.e($pDet).'" title="Edit"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this POP package?\')">';
                            echo csrf_field();
                            echo '<input type="hidden" name="pop_action" value="delete_pop_package">';
                            echo '<input type="hidden" name="delete_pkg_index" value="'.$pIdx.'">';
                            echo '<input type="hidden" name="seed_pop_packages" value="'.e($seedJson).'">';
                            echo '<button type="submit" class="btn btn-link p-0 text-danger" title="Delete"><i class="bi bi-trash-fill"></i></button>';
                            echo '</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        if (empty($popPackages)) {
                            echo '<tr><td colspan="5" class="py-4 text-muted">No POP packages added yet. Click <strong>+ Package</strong> to add one.</td></tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3 small">
            <div class="text-muted">Showing 1 to {{ count($popPackages) }} of {{ count($popPackages) }} entries</div>
            <nav><ul class="pagination pagination-sm mb-0"><li class="page-item disabled"><span class="page-link">Previous</span></li><li class="page-item active"><span class="page-link">1</span></li><li class="page-item disabled"><span class="page-link">Next</span></li></ul></nav>
        </div>
    </div>

    {{-- Reference Screenshot: "Add Package" Modal inside POP -> Package --}}
    <div class="modal fade" id="popPackageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" id="popPackageForm" class="modal-content border-0 shadow-lg p-2">
                @csrf
                <input type="hidden" name="pop_action" value="save_pop_package">
                <input type="hidden" name="edit_pkg_index" id="editPkgIndexInput" value="">
                <input type="hidden" name="seed_pop_packages" value="{{ json_encode($popPackages) }}">

                <div class="modal-header border-0 pb-1">
                    <h4 class="modal-title fw-normal text-dark" id="popPkgModalTitle">Add Package</h4>
                    <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2 small">
                    <div class="mb-3">
                        <label class="lbl-upper">PACKAGE NAME <span class="text-danger">*</span></label>
                        <input type="text" name="pop_pkg_name" id="popPkgNameInput" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">BANDWITH ALLOCATION MB (ONLY FOR BTRC REPORT) <span class="text-danger">*</span></label>
                        <input type="number" name="pop_pkg_bw" id="popPkgBwInput" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">DETAILS(OPTIONAL)</label>
                        <textarea name="pop_pkg_details" id="popPkgDetailsInput" rows="2" class="form-control"></textarea>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <button type="button" onclick="clearPopPackageForm()" class="btn-modal-red w-100">Clear</button>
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

{{-- =====================================================================
     2. POP -> TARIFF CONFIG
     ===================================================================== --}}
@elseif($activeTab === 'tariff-config')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#tariffConfigModal">
                <i class="bi bi-plus-circle-fill text-info"></i> Add Tariff
            </button>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 75px;"><option>100</option><option>50</option></select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" class="form-control form-control-sm" style="width: 220px;">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Tariff Name</th>
                        <th>Assigned POPs</th>
                        <th style="min-width: 260px;">Packages</th>
                        <th>Servers</th>
                        <th style="min-width: 260px;">Profiles</th>
                        <th>CreatedOn</th>
                        <th>CreatedBy</th>
                        <th>DeletedPackageInfo</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        foreach ($tariffs as $tIdx => $t) {
                            echo '<tr>';
                            echo '<td>'.($tIdx + 1).'</td>';
                            echo '<td class="fw-bold">'.e($t['name'] ?? '').'</td>';
                            echo '<td>'.e($t['assigned_pops'] ?? '').'</td>';
                            echo '<td style="white-space: normal; font-size: 11.5px;">'.e($t['packages_summary'] ?? '').'</td>';
                            echo '<td>'.e($t['server_name'] ?? 'RE').'</td>';
                            echo '<td style="white-space: normal; font-size: 11.5px;">'.e($t['profiles_summary'] ?? '').'</td>';
                            echo '<td>'.e($t['created_on'] ?? '').'</td>';
                            echo '<td>'.e($t['created_by'] ?? 'admin').'</td>';
                            echo '<td></td>';
                            echo '<td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-primary me-1" data-bs-toggle="modal" data-bs-target="#tariffConfigModal" title="Sync"><i class="bi bi-arrow-repeat"></i></button>';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-1" data-bs-toggle="modal" data-bs-target="#tariffConfigModal" title="Edit Tariff"><i class="bi bi-pencil-square"></i></button>';
                            echo '<button type="button" class="btn btn-link p-0 text-info me-1" data-bs-toggle="modal" data-bs-target="#tariffConfigModal" title="View"><i class="bi bi-eye-fill"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this tariff?\')">';
                            echo csrf_field();
                            echo '<input type="hidden" name="pop_action" value="delete_tariff">';
                            echo '<input type="hidden" name="tariff_index" value="'.$tIdx.'">';
                            echo '<button type="submit" class="btn btn-link p-0 text-danger" title="Delete"><i class="bi bi-trash-fill"></i></button>';
                            echo '</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3 small">
            <div class="text-muted">Showing 1 to {{ count($tariffs) }} of {{ count($tariffs) }} entries</div>
            <nav><ul class="pagination pagination-sm mb-0"><li class="page-item disabled"><span class="page-link">Previous</span></li><li class="page-item active"><span class="page-link">1</span></li><li class="page-item disabled"><span class="page-link">Next</span></li></ul></nav>
        </div>
    </div>

    {{-- Edit / Configure Tariff Modal --}}
    <div class="modal fade" id="tariffConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg">
                @csrf
                <input type="hidden" name="pop_action" value="save_tariff">
                <div class="modal-header border-bottom">
                    <h4 class="modal-title fw-normal">Edit / Configure Tariff</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-3">
                        <label class="lbl-upper">TARIFF TYPE <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark"></i></label>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="radio" name="tariff_type" value="Custom" id="tTypeCustom" checked>
                            <label class="form-check-label" for="tTypeCustom"><i class="bi bi-arrow-right-circle-fill text-warning me-1"></i> Custom</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tariff_type" value="Date To Date" id="tTypeDate">
                            <label class="form-check-label" for="tTypeDate"><i class="bi bi-arrow-right-circle-fill text-warning me-1"></i> Date To Date</label>
                        </div>
                    </div>

                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-10">
                            <label class="lbl-upper">TARIFF NAME</label>
                            <input type="text" name="tariff_name" class="form-control" value="{{ $tariffs[0]['name'] ?? 'CHAHAT' }}" required>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-info text-white w-100 fw-semibold"><i class="bi bi-pencil-fill me-1"></i> Edit</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="lbl-upper">PACKAGE NAME</label>
                        <select id="modalPkgSelect" class="form-select">
                            <option value="">Select</option>
                            @php
                                foreach ($popPackages as $pp) {
                                    $pName = $pp['name'] ?? '';
                                    echo '<option value="'.e($pName).'" data-rate="200">'.e($pName).'</option>';
                                }
                            @endphp
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="lbl-upper">PACKAGE RATE</label>
                        <input type="number" id="modalPkgRate" class="form-control" placeholder="e.g. 200">
                    </div>

                    <div class="mb-3">
                        <label class="lbl-upper">PACKAGE VALIDITY DAYS</label>
                        <input type="number" id="modalPkgValidity" class="form-control" value="30">
                    </div>

                    <div class="mb-3">
                        <label class="lbl-upper">PACKAGE MINIMUM ACTIVATION DAYS</label>
                        <input type="number" id="modalPkgMinDays" class="form-control" value="1">
                    </div>

                    <div class="mb-3">
                        <label class="lbl-upper">SERVER NAME</label>
                        <select name="server_name" id="modalServerSelect" class="form-select">
                            <option value="RE">Select</option>
                            @php
                                foreach ($servers as $srv) {
                                    echo '<option value="'.e($srv->name).'">'.e($srv->name).'</option>';
                                }
                            @endphp
                        </select>
                    </div>

                    <div class="text-end mb-3">
                        <button type="button" onclick="addTariffPackageRow()" class="btn btn-success px-4 fw-semibold">Add Package</button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-pop-navy mb-0" id="tariffItemsTable">
                            <thead>
                                <tr>
                                    <th>Sr. No.</th>
                                    <th>Package</th>
                                    <th>Server</th>
                                    <th>Protocol</th>
                                    <th>Profile</th>
                                    <th>Rate</th>
                                    <th>Validity Days</th>
                                    <th>Minimum Activation Days</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="tariffItemsBody">
                                @php
                                    $sampleItems = $tariffs[0]['items'] ?? [];
                                    foreach ($sampleItems as $idx => $it) {
                                        echo '<tr>';
                                        echo '<td>'.($idx + 1).'</td>';
                                        echo '<td><input type="hidden" name="pkg_names[]" value="'.e($it['package']).'">'.e($it['package']).'</td>';
                                        echo '<td>'.e($it['server']).'</td>';
                                        echo '<td>'.e($it['protocol']).'</td>';
                                        echo '<td>'.e($it['profile']).'</td>';
                                        echo '<td><input type="hidden" name="pkg_rates[]" value="'.e($it['rate']).'">'.e($it['rate']).'</td>';
                                        echo '<td><input type="hidden" name="pkg_validities[]" value="'.e($it['validity']).'">'.e($it['validity']).'</td>';
                                        echo '<td><input type="hidden" name="pkg_min_days[]" value="'.e($it['min_days']).'">'.e($it['min_days']).'</td>';
                                        echo '<td><button type="button" class="btn btn-link p-0 text-danger" onclick="this.closest(\'tr\').remove()"><i class="bi bi-trash-fill"></i></button></td>';
                                        echo '</tr>';
                                    }
                                @endphp
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-danger px-5 rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-outline-dark px-5 rounded-pill fw-semibold"><i class="bi bi-check-circle text-warning me-1"></i> Update</button>
                </div>
            </form>
        </div>
    </div>

{{-- =====================================================================
     3. POP -> ADD POP
     ===================================================================== --}}
@elseif($activeTab === 'add-pop')
    <form action="{{ route('pops.store') }}" method="POST">
        @csrf

        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-person-circle fs-5"></i> Personal Information</div>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <label class="lbl-upper">CONTACT PERSON NAME <span class="text-danger">*</span></label>
                    <input type="text" name="contact_person" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">EMAIL ADDRESS <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MOBILE NO. <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">PHONE NO.</label>
                    <input type="text" class="form-control form-control-sm">
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">NATIONAL ID</label>
                    <input type="text" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">DISTRICT <span class="text-danger">*</span></label>
                    <select name="district" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @php
                            foreach ($districts as $dist) {
                                $dName = strtoupper($dist['name'] ?? 'DHAKA');
                                echo '<option value="'.e($dName).'">'.e($dName).'</option>';
                            }
                        @endphp
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">UPAZILA <span class="text-danger">*</span></label>
                    <select name="upazila" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @php
                            foreach ($upazilas as $upz) {
                                $uName = $upz['name'] ?? 'Mirpur';
                                echo '<option value="'.e($uName).'">'.e($uName).'</option>';
                            }
                        @endphp
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ZONE <span class="text-danger">*</span></label>
                    <select name="area" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <option value="Mirpur">Mirpur</option>
                        <option value="Uttara">Uttara</option>
                        <option value="Dhanmondi">Dhanmondi</option>
                        @php
                            foreach ($allPops as $p) {
                                echo '<option value="'.e($p->area).'">'.e($p->area).'</option>';
                            }
                        @endphp
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">POP CODE <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control form-control-sm bg-light fw-bold" value="{{ $nextPopCode }}" readonly required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP PREFIX <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <input type="text" name="pop_prefix" class="form-control form-control-sm" placeholder="Ex: AB1" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">SET PREFIX IN MIKROTIK USERNAME? <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select class="form-select form-select-sm">
                        <option value="no">No, I Don't</option>
                        <option value="yes">Yes, Add Prefix</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP TYPE <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select name="pop_type" class="form-select form-select-sm" required>
                        <option value="Prepaid" selected>Prepaid</option>
                        <option value="Postpaid">Postpaid</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">MINIMUM RECHARGEABLE AMOUNT <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <input type="number" name="min_recharge" class="form-control form-control-sm" value="5" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ADDRESS <span class="text-danger">*</span></label>
                    <textarea name="address" rows="1" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP LOGO</label>
                    <input type="file" class="form-control form-control-sm">
                </div>
            </div>
        </div>

        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-briefcase-fill fs-5"></i> Business &amp; Login Information</div>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <label class="lbl-upper">POP / BUSINESS NAME <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">TARIFF NAME <span class="text-danger">*</span></label>
                    <select name="tariff_name" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @php
                            foreach ($tariffs as $t) {
                                echo '<option value="'.e($t['name']).'">'.e($t['name']).'</option>';
                            }
                        @endphp
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">WANT TO DISABLED CLI
