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
     1. POP -> PACKAGE (Screenshot 6: Package Configuration)
     ===================================================================== --}}
@if($activeTab === 'pop-package')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('packages.index') }}" class="btn-pill-navy">
                <i class="bi bi-plus-circle-fill text-info"></i> Package
            </a>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 75px;"><option>100</option><option>50</option></select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" id="popPkgSearch" class="form-control form-control-sm" style="width: 220px;">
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
                        $sn = 1;
                        foreach ($packages as $pkg) {
                            $mb = (int) ($pkg->download_mbps ?? 10);
                            $details = "2AM-8PM- {$mb}Mbps Internet ".($mb + 5)."Mbps Facebook 50Mbps YouTube BDIX-50Mbps";
                            echo '<tr>';
                            echo '<td>'.$sn++.'</td>';
                            echo '<td class="fw-medium">'.e($pkg->name).' ('.number_format((float) $pkg->monthly_price, 0).')</td>';
                            echo '<td>'.$mb.'</td>';
                            echo '<td>'.e($details).'</td>';
                            echo '<td>';
                            echo '<a href="'.route('packages.index').'" class="text-success me-2" title="Edit"><i class="bi bi-pencil-square"></i></a>';
                            echo '<a href="'.route('packages.index').'" class="text-danger" title="Delete"><i class="bi bi-trash-fill"></i></a>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        if ($packages->isEmpty()) {
                            echo '<tr><td colspan="5" class="py-4 text-muted">No packages configured yet. Click + Package to add one.</td></tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3 small">
            <div class="text-muted">Showing 1 to {{ $packages->count() }} of {{ $packages->count() }} entries</div>
            <nav><ul class="pagination pagination-sm mb-0"><li class="page-item disabled"><span class="page-link">Previous</span></li><li class="page-item active"><span class="page-link">1</span></li><li class="page-item disabled"><span class="page-link">Next</span></li></ul></nav>
        </div>
    </div>

{{-- =====================================================================
     2. POP -> TARIFF CONFIG (Screenshots 1, 7, 8: POP Tariffs + Add/Edit Modal)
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

    {{-- Screenshots 7 & 8: Add / Edit Tariff Modal --}}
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
                                foreach ($packages as $pkg) {
                                    echo '<option value="'.e($pkg->name).' ('.number_format((float) $pkg->monthly_price, 0).')" data-rate="'.round((float) $pkg->monthly_price * 0.4).'">'.e($pkg->name).' ('.number_format((float) $pkg->monthly_price, 0).')</option>';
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
     3. POP -> ADD POP (Screenshots 2 & 3: Personal Info, Business & Login, POP Menus)
     ===================================================================== --}}
@elseif($activeTab === 'add-pop')
    <form action="{{ route('pops.store') }}" method="POST">
        @csrf

        {{-- Card 1: Personal Information --}}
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

        {{-- Card 2: Business & Login Information --}}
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
                    <label class="lbl-upper">WANT TO DISABLED CLIENTS? <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select class="form-select form-select-sm">
                        <option value="yes" selected>Yes, I Want</option>
                        <option value="no">No</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MINIMUM BALANCE</label>
                    <input type="number" name="min_balance" class="form-control form-control-sm bg-light" value="0" readonly>
                </div>

                <div class="col-md-4">
                    <label class="lbl-upper">USER NAME <span class="text-danger">*</span></label>
                    <input type="text" name="pop_username" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">PASSWORD <span class="text-danger">*</span></label>
                    <input type="password" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">CONFIRM PASSWORD <span class="text-danger">*</span></label>
                    <input type="password" class="form-control form-control-sm" required>
                </div>
            </div>
        </div>

        {{-- Card 3: POP Menus Permissions (Screenshot 3) --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-list fs-5"></i> POP Menus</div>
            <div class="d-flex flex-column gap-3 small">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="selectAllPopMenus">
                    <label class="form-check-label fw-bold text-muted" for="selectAllPopMenus">SELECT ALL MENUS</label>
                </div>
                @php
                    $popMenuItems = [
                        'CONFIGURATION', 'MIKROTIK CLIENT', 'EMPLOYEE', 'CLIENT',
                        'BILLING', 'MONITORING', 'CLIENT SUPPORT', 'SMS SERVICE',
                        'REPORT', 'FUND HISTORY', 'TUTORIALS', 'VOICE CALL',
                    ];
                    foreach ($popMenuItems as $mIdx => $mLabel) {
                        echo '<div class="form-check">';
                        echo '<input class="form-check-input pop-menu-cb" type="checkbox" name="pop_menus[]" value="'.e($mLabel).'" id="pmenu_'.$mIdx.'">';
                        echo '<label class="form-check-label fw-semibold text-muted" for="pmenu_'.$mIdx.'">'.e($mLabel).'</label>';
                        echo '</div>';
                    }
                @endphp
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn-pill-navy">
                <i class="bi bi-chevron-left"></i> Go To List
            </a>
            <button type="submit" class="btn-pill-navy px-4">
                Save <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </form>

{{-- =====================================================================
     4. POP -> POP LIST (Screenshot 4: POPs with 3 Cards, 7 Filters & 16-Col Table)
     ===================================================================== --}}
@elseif($activeTab === 'pop-list')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy">
                <i class="bi bi-plus-circle-fill text-info"></i> POP
            </a>
        </div>

        {{-- 3 Summary Gradient Cards --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="pop-card-blue shadow-sm">
                    <div class="p-3 d-flex align-items-center gap-3">
                        <i class="bi bi-person-badge fs-1 opacity-75"></i>
                        <div>
                            <div class="small">Total POPs</div>
                            <div class="fs-5 fw-bold">{{ $popStats['total_pops'] }}</div>
                        </div>
                    </div>
                    <div class="pop-card-footer">Total POPs of admin</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pop-card-teal shadow-sm">
                    <div class="p-3 d-flex align-items-center gap-3">
                        <i class="bi bi-people-fill fs-1 opacity-75"></i>
                        <div>
                            <div class="small">Total POP Client</div>
                            <div class="fs-5 fw-bold">{{ $popStats['total_pop_clients'] }}</div>
                        </div>
                    </div>
                    <div class="pop-card-footer">Total running client of POPs</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pop-card-purple shadow-sm">
                    <div class="p-3 d-flex align-items-center gap-3">
                        <i class="bi bi-person-check-fill fs-1 opacity-75"></i>
                        <div>
                            <div class="small">Online Clients</div>
                            <div class="fs-5 fw-bold">{{ $popStats['online_pop_clients'] }}</div>
                        </div>
                    </div>
                    <div class="pop-card-footer">Total exported online client of POPs</div>
                </div>
            </div>
        </div>

        {{-- 7 Filter Inputs --}}
        <div class="row g-2 mb-3 small">
            <div class="col-md-3">
                <label class="lbl-upper">FUND START</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Enabled</option><option>Disabled</option></select>
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">POP TYPE</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Prepaid</option><option>Postpaid</option></select>
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">LOGIN STATUS</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Active</option><option>Locked</option></select>
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">CLIENT ENABLED</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Yes</option><option>No</option></select>
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">POP STATUS</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Active</option><option>Inactive</option></select>
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">CREATION FROM</label>
                <input type="text" onfocus="(this.type='date')" class="form-control form-control-sm" placeholder="DD-MM-YYYY">
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">CREATION TO</label>
                <input type="text" onfocus="(this.type='date')" class="form-control form-control-sm" placeholder="DD-MM-YYYY">
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 75px;"><option>100</option><option>50</option></select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" id="popListSearch" class="form-control form-control-sm" style="width: 220px;">
            </div>
        </div>

        {{-- 16-Column POP Table with Total Row --}}
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="popListTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>POP Name</th>
                        <th>POP Type</th>
                        <th>ContactPerson</th>
                        <th>Server Name</th>
                        <th>Mobile</th>
                        <th>Company Name</th>
                        <th>Level</th>
                        <th>TarifName</th>
                        <th>Clients(Running)</th>
                        <th>Clients(Enabled)</th>
                        <th>Clients(Disabled)</th>
                        <th>Clients(Left)</th>
                        <th>RemainingFund</th>
                        <th>ClientEnabled</th>
                        <th>FundStart</th>
                        <th>IsLocked?</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sumRun = 0;
                        foreach ($pops as $pop) {
                            $meta = json_decode((string) $pop->notes, true) ?: [];
                            $pType = $meta['pop_type'] ?? 'Prepaid';
                            $tName = $meta['tariff_name'] ?? 'CHAHAT';
                            $runCnt = (int) $pop->clients_count;
                            $sumRun += $runCnt;

                            echo '<tr>';
                            echo '<td class="fw-bold">'.e($pop->code).'</td>';
                            echo '<td class="fw-semibold">'.e($pop->name).'</td>';
                            echo '<td><span class="badge rounded-pill bg-info text-white px-2">'.e($pType).'</span></td>';
                            echo '<td>'.e($pop->contact_person ?: '-').'</td>';
                            echo '<td>'.e($servers->first()?->name ?? 'RE').'</td>';
                            echo '<td>'.e($pop->phone ?: '-').'</td>';
                            echo '<td>'.e($pop->name).'</td>';
                            echo '<td>Level 1</td>';
                            echo '<td>'.e($tName).'</td>';
                            echo '<td>'.$runCnt.'</td>';
                            echo '<td>'.$runCnt.'</td>';
                            echo '<td>0</td>';
                            echo '<td>0</td>';
                            echo '<td class="fw-semibold">0.00</td>';
                            echo '<td><div class="form-check form-switch d-inline-block mb-0"><input class="form-check-input" type="checkbox" checked></div></td>';
                            echo '<td><div class="form-check form-switch d-inline-block mb-0"><input class="form-check-input" type="checkbox" checked></div></td>';
                            echo '<td><div class="form-check form-switch d-inline-block mb-0"><input class="form-check-input" type="checkbox"></div></td>';
                            echo '<td>';
                            echo '<form action="'.route('pops.destroy', $pop).'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete POP?\')">';
                            echo csrf_field().method_field('DELETE');
                            echo '<button type="submit" class="btn btn-link p-0 text-danger" title="Delete"><i class="bi bi-trash"></i></button>';
                            echo '</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        if ($pops->isEmpty()) {
                            echo '<tr><td colspan="18" class="py-4 text-muted">No POPs registered yet. Click <strong>+ POP</strong> to create one.</td></tr>';
                        }
                    @endphp
                </tbody>
                @if($pops->isNotEmpty())
                    <tfoot>
                        <tr class="fw-bold text-center bg-light">
                            <td colspan="9" class="text-end">Total</td>
                            <td>{{ $sumRun }}</td>
                            <td>{{ $sumRun }}</td>
                            <td>0</td>
                            <td>0</td>
                            <td colspan="5"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="mt-3"><x-pagination :paginator="$pops" /></div>
    </div>

{{-- =====================================================================
     5. POP -> POP FUNDING (Screenshot 5: MAC Reseller Funding / POP Fund)
     ===================================================================== --}}
@elseif($activeTab === 'pop-funding')
    <div class="saas-card p-3">
        {{-- Top Left & Right Pill Buttons --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn-pill-navy"><i class="bi bi-list-ul"></i> MACReseller Fund</button>
                <button type="button" class="btn-pill-outline-navy"><i class="bi bi-clock-history"></i> MACReseller Fund History</button>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="btn-pill-navy"><i class="bi bi-file-earmark-pdf-fill"></i> Download PDF</button>
                <button type="button" onclick="exportFundCsv()" class="btn-pill-navy"><i class="bi bi-file-earmark-excel-fill"></i> Download Excel</button>
                <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#givePopFundModal">
                    <i class="bi bi-plus-circle-fill text-info"></i> Give Fund
                </button>
            </div>
        </div>

        <div class="mb-3">
            <button type="button" class="btn-pill-navy"><i class="bi bi-slash-circle"></i> BulkOnlineFundRechargeRestriction(Block/Unblock)</button>
        </div>

        {{-- 7 Filter Dropdowns --}}
        <div class="row g-2 mb-3 small">
            <div class="col-md-3">
                <label class="lbl-upper">MAC RESELLERS / POP</label>
                <select class="form-select form-select-sm">
                    <option value="">Select MACReseller</option>
                    @php
                        foreach ($allPops as $p) {
                            echo '<option value="'.$p->id.'">'.e($p->name).'</option>';
                        }
                    @endphp
                </select>
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">TRANSACTION STATUS</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Paid</option><option>Due</option></select>
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">FROM DATE</label>
                <input type="text" onfocus="(this.type='date')" class="form-control form-control-sm bg-light" placeholder="DD/MM/YYYY">
            </div>
            <div class="col-md-3">
                <label class="lbl-upper">TO DATE</label>
                <input type="text" onfocus="(this.type='date')" class="form-control form-control-sm bg-light" placeholder="DD/MM/YYYY">
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">PAYMENT BY</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>SSLCommerz</option><option>bKash</option><option>Cash</option></select>
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">RECEIVED BY</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Admin</option></select>
            </div>
            <div class="col-md-4">
                <label class="lbl-upper">RESTRICT STATUS</label>
                <select class="form-select form-select-sm"><option value="">Select</option><option>Allowed</option><option>Blocked</option></select>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 75px;"><option>25</option><option>50</option><option>100</option></select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" class="form-control form-control-sm" style="width: 220px;">
            </div>
        </div>

        {{-- 16-Column Funding Ledger Table --}}
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="popFundTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" class="form-check-input"></th>
                        <th>ResellerName</th>
                        <th>InvoiceNumber</th>
                        <th>FundAmount</th>
                        <th>Payment</th>
                        <th>P.Processing Fee</th>
                        <th>Vat</th>
                        <th>Discount</th>
                        <th>DueAmount</th>
                        <th>FundingDate</th>
                        <th>FundGivenBy</th>
                        <th>ReceivedDate(Last)</th>
                        <th>ReceivedBy(Last)</th>
                        <th>Remarks</th>
                        <th>Trans.Status</th>
                        <th>RestrictOnlinePayment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        foreach ($fundHistory as $fh) {
                            echo '<tr>';
                            echo '<td><input type="checkbox" class="form-check-input"></td>';
                            echo '<td class="fw-semibold">'.e($fh['reseller_name']).'</td>';
                            echo '<td>'.e($fh['invoice_no']).'</td>';
                            echo '<td class="fw-bold">'.e($fh['fund_amount']).'</td>';
                            echo '<td>'.e($fh['payment']).'</td>';
                            echo '<td>'.e($fh['fee']).'</td>';
                            echo '<td></td><td></td>';
                            echo '<td>'.e($fh['due']).'</td>';
                            echo '<td>'.e($fh['funding_date']).'</td>';
                            echo '<td>'.e($fh['given_by']).'</td>';
                            echo '<td>'.e($fh['received_date']).'</td>';
                            echo '<td>'.e($fh['received_by']).'</td>';
                            echo '<td>'.e($fh['remarks']).'</td>';
                            echo '<td><span class="badge bg-success">Paid</span></td>';
                            echo '<td><i class="bi bi-check-lg text-success fw-bold"></i></td>';
                            echo '<td class="text-nowrap"><i class="bi bi-receipt text-primary me-1"></i><i class="bi bi-eye-fill text-info me-1"></i><i class="bi bi-trash-fill text-danger"></i></td>';
                            echo '</tr>';
                        }
                        if (empty($fundHistory)) {
                            echo '<tr><td colspan="17" class="py-4 text-muted">No POP funding records yet. Click <strong>+ Give Fund</strong> to credit a POP balance.</td></tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
    </div>

    {{-- Give Fund Modal --}}
    <div class="modal fade" id="givePopFundModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg">
                @csrf
                <input type="hidden" name="pop_action" value="give_fund">
                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold">Give Fund to POP / Reseller</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-3">
                        <label class="lbl-upper">SELECT POP / RESELLER *</label>
                        <select name="pop_id" class="form-select" required>
                            <option value="">Select</option>
                            @php
                                foreach ($allPops as $p) {
                                    echo '<option value="'.$p->id.'">'.e($p->name).' ('.e($p->code).')</option>';
                                }
                            @endphp
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">FUND AMOUNT (৳) *</label>
                        <input type="number" step="0.01" name="fund_amount" class="form-control" placeholder="e.g. 1500" required>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">PAYMENT METHOD</label>
                        <select name="payment_by" class="form-select">
                            <option value="SSLCommerz">SSLCommerz</option>
                            <option value="bKash">bKash</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="lbl-upper">REMARKS</label>
                        <input type="text" name="remarks" class="form-control" placeholder="Optional note">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-pill-navy">Credit Fund</button>
                </div>
            </form>
        </div>
    </div>

{{-- =====================================================================
     6. CLIENT PGW PAYMENTS TAB
     ===================================================================== --}}
@elseif($activeTab === 'pgw-payments')
    <div class="saas-card p-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No</th>
                        <th>Client Name</th>
                        <th>POP Name</th>
                        <th>Payment Gateway</th>
                        <th>Amount (৳)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        foreach ($pgwPayments as $pay) {
                            echo '<tr>';
                            echo '<td>'.e($pay->payment_date).'</td>';
                            echo '<td class="fw-bold">'.e($pay->receipt_number).'</td>';
                            echo '<td>'.e($pay->client?->name ?? '-').'</td>';
                            echo '<td>'.e($pay->client?->pop?->name ?? 'Main POP').'</td>';
                            echo '<td><span class="badge bg-info text-dark text-uppercase">'.e($pay->payment_method).'</span></td>';
                            echo '<td class="fw-bold text-success">৳'.number_format((float) $pay->amount, 2).'</td>';
                            echo '<td><span class="badge bg-success">Paid</span></td>';
                            echo '</tr>';
                        }
                        if ($pgwPayments->isEmpty()) {
                            echo '<tr><td colspan="7" class="py-4 text-muted">No PGW payments found.</td></tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
    </div>

{{-- =====================================================================
     7. PGW TRANSACTION SETTLEMENT TAB
     ===================================================================== --}}
@elseif($activeTab === 'pgw-settlement')
    <div class="saas-card p-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>POP Name</th>
                        <th>PGW Collection (৳)</th>
                        <th>Gateway Charge</th>
                        <th>Net Settlement (৳)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        foreach ($allPops as $p) {
                            echo '<tr>';
                            echo '<td class="fw-bold">'.e($p->code).'</td>';
                            echo '<td>'.e($p->name).'</td>';
                            echo '<td>৳0.00</td><td>৳0.00</td>';
                            echo '<td class="fw-bold text-success">৳0.00</td>';
                            echo '<td><span class="badge bg-primary">Settled</span></td>';
                            echo '</tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
    </div>

{{-- =====================================================================
     8. POP NOTICE TAB
     ===================================================================== --}}
@elseif($activeTab === 'pop-notice')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="saas-card p-3">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Publish POP Notice</h6>
                <form action="{{ route('pops.store') }}" method="POST" class="small">
                    @csrf
                    <input type="hidden" name="pop_action" value="save_notice">
                    <div class="mb-3">
                        <label class="lbl-upper">TARGET POP</label>
                        <select name="target_pop" class="form-select form-select-sm">
                            <option value="All POPs">All POPs</option>
                            @php
                                foreach ($allPops as $p) {
                                    echo '<option value="'.e($p->name).'">'.e($p->name).'</option>';
                                }
                            @endphp
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">NOTICE TITLE *</label>
                        <input type="text" name="notice_title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="lbl-upper">MESSAGE *</label>
                        <textarea name="notice_message" rows="3" class="form-control form-control-sm" required></textarea>
                    </div>
                    <button type="submit" class="btn-pill-navy w-100 justify-content-center">Publish Notice</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="saas-card p-3">
                <h6 class="fw-bold mb-3">Published POP Notices</h6>
                <div class="list-group small">
                    @php
                        foreach ($popNotices as $n) {
                            echo '<div class="list-group-item">';
                            echo '<div class="d-flex justify-content-between"><strong class="text-primary">'.e($n['title']).' ('.e($n['target']).')</strong><span class="text-muted">'.e($n['date']).'</span></div>';
                            echo '<p class="mb-0 mt-1 text-muted">'.e($n['message']).'</p>';
                            echo '</div>';
                        }
                    @endphp
                </div>
            </div>
        </div>
    </div>

{{-- =====================================================================
     DEFAULT CONFIGURATION ZONE / SUB-ZONE TABLE
     ===================================================================== --}}
@else
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">{{ $activeTab === 'sub-zone' ? 'Sub Zone List' : 'Zone List' }}</h6>
            <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy">+ Add New</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Area</th>
                        <th>Capacity</th>
                        <th>Clients</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        foreach ($pops as $pop) {
                            echo '<tr>';
                            echo '<td class="fw-bold">'.e($pop->code).'</td>';
                            echo '<td>'.e($pop->name).'</td>';
                            echo '<td>'.e($pop->area).'</td>';
                            echo '<td>'.$pop->capacity_gbps.' Gbps</td>';
                            echo '<td>'.$pop->clients_count.'</td>';
                            echo '<td><span class="badge bg-success">'.ucfirst($pop->status).'</span></td>';
                            echo '<td><form action="'.route('pops.destroy', $pop).'" method="POST" class="d-inline">'.csrf_field().method_field('DELETE').'<button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash"></i></button></form></td>';
                            echo '</tr>';
                        }
                    @endphp
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Select All POP Menus
    document.getElementById('selectAllPopMenus')?.addEventListener('change', function () {
        document.querySelectorAll('.pop-menu-cb').forEach(cb => cb.checked = this.checked);
    });

    // Auto fill rate on Tariff modal package change
    document.getElementById('modalPkgSelect')?.addEventListener('change', function () {
        const rate = this.options[this.selectedIndex]?.dataset?.rate || '';
        const rateInput = document.getElementById('modalPkgRate');
        if (rateInput) rateInput.value = rate;
    });
});

function addTariffPackageRow() {
    const pkgSel = document.getElementById('modalPkgSelect');
    const rateVal = document.getElementById('modalPkgRate')?.value || '0';
    const valDays = document.getElementById('modalPkgValidity')?.value || '30';
    const minDays = document.getElementById('modalPkgMinDays')?.value || '1';
    const srvVal = document.getElementById('modalServerSelect')?.value || 'RE';
    const tbody = document.getElementById('tariffItemsBody');

    if (!pkgSel || !pkgSel.value || !tbody) {
        alert('Please select a Package Name first.');
        return;
    }
    const rowNum = tbody.rows.length + 1;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>${rowNum}</td>
        <td><input type="hidden" name="pkg_names[]" value="${pkgSel.value}">${pkgSel.value}</td>
        <td>${srvVal}</td>
        <td>PPPOE</td>
        <td>${pkgSel.value.split(' ')[0]}-${rateVal}tk</td>
        <td><input type="hidden" name="pkg_rates[]" value="${rateVal}">${rateVal}</td>
        <td><input type="hidden" name="pkg_validities[]" value="${valDays}">${valDays}</td>
        <td><input type="hidden" name="pkg_min_days[]" value="${minDays}">${minDays}</td>
        <td><button type="button" class="btn btn-link p-0 text-danger" onclick="this.closest('tr').remove()"><i class="bi bi-trash-fill"></i></button></td>
    `;
    tbody.appendChild(tr);
}

function exportFundCsv() {
    const rows = Array.from(document.querySelectorAll('#popFundTable tr'));
    const csv = rows.map(r => Array.from(r.cells).slice(1, 15).map(c => `"${c.innerText.trim()}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'pop-funding-history.csv';
    a.click();
}
</script>
@endpush
