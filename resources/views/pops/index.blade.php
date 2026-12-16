@extends('layouts.app')

@section('title', 'Configuration & POP - Smart ISP')

@push('styles')
<style>
    .btn-pill-navy { background-color: #16324f; color: #fff; border-radius: 20px; padding: 6px 15px; font-size: 12px; font-weight: 600; border: none; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; cursor: pointer; }
    .btn-pill-navy:hover { background-color: #0d2136; color: #fff; }
    .btn-pill-outline-navy { background-color: #fff; color: #16324f; border: 1.5px solid #16324f; border-radius: 20px; padding: 5px 15px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
    .btn-modal-red { background-color: #ef4444; color: #fff; border: none; border-radius: 4px; padding: 7px 24px; font-size: 13px; font-weight: 600; }
    .btn-modal-blue { background-color: #1d9bf0; color: #fff; border: none; border-radius: 4px; padding: 7px 24px; font-size: 13px; font-weight: 600; }
    .table-pop-navy thead th { background-color: #16324f !important; color: #fff !important; font-size: 11.5px; font-weight: 600; text-align: center; vertical-align: middle; white-space: nowrap; padding: 10px 8px; }
    .table-pop-navy tbody td, .table-pop-navy tfoot td { font-size: 12px; text-align: center; vertical-align: middle; padding: 9px 8px; }
    .pop-card-blue { background: linear-gradient(135deg, #0088cc 0%, #26c6da 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .pop-card-teal { background: linear-gradient(135deg, #169c9c 0%, #28b899 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .pop-card-purple { background: linear-gradient(135deg, #7952b3 0%, #6495ed 100%); color: #fff; border-radius: 6px; overflow: hidden; }
    .pop-card-footer { background: rgba(0, 0, 0, 0.14); font-size: 10.5px; padding: 4px 8px; text-align: center; }
    .form-sec-title { font-size: 15px; font-weight: 500; color: #334155; display: flex; align-items: center; gap: 8px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; margin-bottom: 16px; }
    .lbl-upper { font-size: 10.5px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 5px; display: block; }
    .cfg-tab-bar { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
    .cfg-tab-pill { background-color: #f1f5f9; color: #16324f; border: 1px solid #cbd5e1; border-radius: 20px; padding: 5px 14px; font-size: 12px; font-weight: 600; text-decoration: none; }
    .cfg-tab-pill.active { background-color: #16324f; color: #fff; border-color: #16324f; }
</style>
@endpush

@section('content')
@php
    $isPopModule = in_array($activeTab, ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);
    $popHeaders = [
        'pop-package' => ['Package Configuration', 'Configure Packages', 'POP', 'Package', 'bi-diagram-3-fill'],
        'tariff-config' => ['POP Tariffs', 'POP Tariff Config', 'POP', 'Tariff Config', 'bi-box-fill'],
        'add-pop' => ['Add POPs', 'Adding POP', 'POP', 'Add POPs', 'bi-people-fill'],
        'pop-list' => ['POPs', 'All POPs', 'POP', 'POP List', 'bi-people-fill'],
        'pop-funding' => ['MAC Reseller Funding', 'MAC Reseller Fund', 'Mac Reseller', 'Reseller Funding', 'bi-funnel-fill'],
        'pgw-payments' => ['Client PGW Payments', 'Online Gateway Payments', 'POP', 'Client PGW Payments', 'bi-credit-card-fill'],
        'pgw-settlement' => ['PGW Transaction Settlement', 'Settlement Ledger', 'POP', 'PGW Settlement', 'bi-bank2'],
        'pop-notice' => ['POP Notice', 'Announcements & Alerts', 'POP', 'POP Notice', 'bi-megaphone-fill'],
        'sub-zone' => ['Sub Zone', 'Configure sub zone', 'Configuration', 'Sub Zone', 'bi-geo-alt-fill'],
        'zone' => ['Zone', 'Configure zone', 'Configuration', 'Zone', 'bi-geo-alt-fill'],
    ];
    $hMeta = $popHeaders[$activeTab] ?? $popHeaders['zone'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi {{ $hMeta[4] }} fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">{{ $hMeta[0] }}</h4>
        <span class="text-muted small">{{ $hMeta[1] }}</span>
    </div>
    <x-breadcrumbs :items="[$hMeta[2] => ($isPopModule ? route('pops.index', ['tab' => 'pop-list']) : route('pops.index')), $hMeta[3] => null]" />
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

@if($activeTab === 'zone')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddZoneModal()"><i class="bi bi-plus-circle-fill text-info"></i> Zone</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="cfgZoneTable">
                <thead><tr><th style="width: 8%;">Serial</th><th style="width: 18%;">Zone Name</th><th style="width: 64%;">Details</th><th style="width: 10%;">Action</th></tr></thead>
                <tbody>
                    @php $seedZonesJson = json_encode($configZones); @endphp
                    @foreach($configZones as $zIdx => $zItem)
                        @php
                            $zName = $zItem['name'] ?? '';
                            $zDet = $zItem['details'] ?? '';
                        @endphp
                        <tr>
                            <td>{{ $zIdx + 1 }}</td>
                            <td class="fw-medium">{{ $zName }}</td>
                            <td style="white-space: normal;">{{ $zDet }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-link p-0 text-success me-2 edit-cfg-zone-btn" data-idx="{{ $zIdx }}" data-name="{{ $zName }}" data-details="{{ $zDet }}"><i class="bi bi-pencil-square"></i></button>
                                <form action="{{ route('pops.store') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete zone?')">
                                    @csrf
                                    <input type="hidden" name="pop_action" value="delete_cfg_zone">
                                    <input type="hidden" name="delete_zone_index" value="{{ $zIdx }}">
                                    <input type="hidden" name="seed_zones" value="{{ $seedZonesJson }}">
                                    <button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="cfgZoneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg p-2">
                @csrf
                <input type="hidden" name="pop_action" value="save_cfg_zone">
                <input type="hidden" name="edit_zone_index" id="editZoneIndexInput" value="">
                <input type="hidden" name="seed_zones" value="{{ json_encode($configZones) }}">
                <div class="modal-header border-0 pb-1"><h4 class="modal-title fw-normal text-dark" id="cfgZoneModalTitle">Add Zone</h4><button type="button" class="btn-close text-danger" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-2 small">
                    <div class="mb-3"><label class="lbl-upper">ZONE <span class="text-danger">*</span></label><input type="text" name="zone_name" id="cfgZoneNameInput" class="form-control" required></div>
                    <div class="mb-3"><label class="lbl-upper">DETAILS(OPTIONAL)</label><textarea name="zone_details" id="cfgZoneDetailsInput" rows="2" class="form-control"></textarea></div>
                    <div class="row g-2 mb-2"><div class="col-6"><button type="button" onclick="clearCfgZoneForm()" class="btn-modal-red w-100">Clear</button></div><div class="col-6"><button type="submit" class="btn-modal-blue w-100">Save</button></div></div>
                    <div class="text-end mt-2"><button type="button" class="btn-modal-red px-4" data-bs-dismiss="modal">Close</button></div>
                </div>
            </form>
        </div>
    </div>

@elseif($activeTab === 'sub-zone')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddSubZoneModal()"><i class="bi bi-plus-circle-fill text-info"></i> Sub Zone</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="cfgSubZoneTable">
                <thead><tr><th style="width: 8%;">Serial</th><th style="width: 20%;">Parent Zone</th><th style="width: 24%;">Sub Zone Name</th><th style="width: 38%;">Details</th><th style="width: 10%;">Action</th></tr></thead>
                <tbody>
                    @php $seedSubZonesJson = json_encode($configSubZones); @endphp
                    @foreach($configSubZones as $szIdx => $szItem)
                        @php
                            $pZone = $szItem['zone'] ?? '';
                            $szName = $szItem['name'] ?? '';
                            $szDet = $szItem['details'] ?? '';
                        @endphp
                        <tr>
                            <td>{{ $szIdx + 1 }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $pZone }}</span></td>
                            <td class="fw-medium">{{ $szName }}</td>
                            <td style="white-space: normal;">{{ $szDet }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-link p-0 text-success me-2 edit-cfg-subzone-btn" data-idx="{{ $szIdx }}" data-zone="{{ $pZone }}" data-name="{{ $szName }}" data-details="{{ $szDet }}"><i class="bi bi-pencil-square"></i></button>
                                <form action="{{ route('pops.store') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete sub zone?')">
                                    @csrf
                                    <input type="hidden" name="pop_action" value="delete_cfg_sub_zone">
                                    <input type="hidden" name="delete_sub_zone_index" value="{{ $szIdx }}">
                                    <input type="hidden" name="seed_sub_zones" value="{{ $seedSubZonesJson }}">
                                    <button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="cfgSubZoneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg p-2">
                @csrf
                <input type="hidden" name="pop_action" value="save_cfg_sub_zone">
                <input type="hidden" name="edit_sub_zone_index" id="editSubZoneIndexInput" value="">
                <input type="hidden" name="seed_sub_zones" value="{{ json_encode($configSubZones) }}">
                <div class="modal-header border-0 pb-1"><h4 class="modal-title fw-normal text-dark" id="cfgSubZoneModalTitle">Add Sub Zone</h4><button type="button" class="btn-close text-danger" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-2 small">
                    <div class="mb-3"><label class="lbl-upper">SELECT ZONE <span class="text-danger">*</span></label><select name="parent_zone" id="cfgParentZoneSelect" class="form-select" required><option value="">Select Zone</option>@foreach($configZones as $cz)<option value="{{ $cz['name'] }}">{{ $cz['name'] }}</option>@endforeach</select></div>
                    <div class="mb-3"><label class="lbl-upper">SUB ZONE <span class="text-danger">*</span></label><input type="text" name="sub_zone_name" id="cfgSubZoneNameInput" class="form-control" required></div>
                    <div class="mb-3"><label class="lbl-upper">DETAILS(OPTIONAL)</label><textarea name="sub_zone_details" id="cfgSubZoneDetailsInput" rows="2" class="form-control"></textarea></div>
                    <div class="row g-2 mb-2"><div class="col-6"><button type="button" onclick="clearCfgSubZoneForm()" class="btn-modal-red w-100">Clear</button></div><div class="col-6"><button type="submit" class="btn-modal-blue w-100">Save</button></div></div>
                    <div class="text-end mt-2"><button type="button" class="btn-modal-red px-4" data-bs-dismiss="modal">Close</button></div>
                </div>
            </form>
        </div>
    </div>

@elseif($activeTab === 'pop-package')
    <div class="saas-card p-3">
        @if(!$isPopUser)
            <div class="d-flex justify-content-end mb-3"><button type="button" class="btn-pill-navy" onclick="openAddPopPackageModal()"><i class="bi bi-plus-circle-fill text-info"></i> Package</button></div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="popPkgTable">
                <thead><tr><th>Serial No.</th><th>Package Name</th><th>Bandwidth_Allocation MB</th><th>Package Details</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($popPackages as $pIdx => $pp)
                        <tr>
                            <td>{{ $pIdx + 1 }}</td>
                            <td class="fw-medium">{{ $pp['name'] ?? '' }}</td>
                            <td>{{ $pp['bandwidth_mb'] ?? 5 }}</td>
                            <td>{{ $pp['details'] ?? '' }}</td>
                            <td>
                                @if(!$isPopUser)
                                    <form action="{{ route('pops.store') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                                        @csrf
                                        <input type="hidden" name="pop_action" value="delete_pop_package">
                                        <input type="hidden" name="delete_pkg_index" value="{{ $pIdx }}">
                                        <button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="modal fade" id="popPackageModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg p-2">@csrf<input type="hidden" name="pop_action" value="save_pop_package"><input type="hidden" name="seed_pop_packages" value="{{ json_encode($popPackages) }}"><div class="modal-header border-0 pb-1"><h4 class="modal-title fw-normal">Add Package</h4><button type="button" class="btn-close text-danger" data-bs-dismiss="modal"></button></div><div class="modal-body pt-2 small"><div class="mb-3"><label class="lbl-upper">PACKAGE NAME *</label><input type="text" name="pop_pkg_name" class="form-control" required></div><div class="mb-3"><label class="lbl-upper">BANDWITH ALLOCATION MB *</label><input type="number" name="pop_pkg_bw" class="form-control" required></div><div class="mb-3"><label class="lbl-upper">DETAILS(OPTIONAL)</label><textarea name="pop_pkg_details" rows="2" class="form-control"></textarea></div><button type="submit" class="btn-modal-blue w-100">Save</button></div></form></div></div>

@elseif($activeTab === 'tariff-config')
    <div class="saas-card p-3">
        @if(!$isPopUser)
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="text-muted small">Configure tariff rate cards per package. POP users assigned a tariff will be billed strictly by these tariff rates, validity days, and activation rules.</div>
                <button type="button" class="btn-pill-navy" onclick="openAddTariffModal()"><i class="bi bi-plus-circle-fill text-info"></i> Add Tariff</button>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead><tr><th>S/N</th><th>Tariff Name</th><th>Type</th><th>Assigned POPs</th><th>Packages &amp; Rates</th><th>Server</th><th>Profiles</th><th>CreatedOn</th><th>CreatedBy</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($tariffs as $tIdx => $t)
                        <tr>
                            <td>{{ $tIdx + 1 }}</td>
                            <td class="fw-bold">{{ $t['name'] ?? '' }}</td>
                            <td><span class="badge bg-info-subtle text-info-emphasis">{{ $t['tariff_type'] ?? 'Custom' }}</span></td>
                            <td>{{ $t['assigned_pops'] ?? '' }}</td>
                            <td style="white-space: normal;">{{ $t['packages_summary'] ?? '' }}</td>
                            <td>{{ $t['server_name'] ?? 'Main-Core' }}</td>
                            <td style="white-space: normal;">{{ $t['profiles_summary'] ?? '' }}</td>
                            <td>{{ $t['created_on'] ?? '' }}</td>
                            <td>{{ $t['created_by'] ?? 'admin' }}</td>
                            <td class="text-nowrap">
                                @if(!$isPopUser)
                                    <button type="button"
                                            class="btn btn-link p-0 text-success me-2 edit-tariff-btn"
                                            data-idx="{{ $tIdx }}"
                                            data-tariff='@json($t)'
                                            title="Edit Tariff">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form action="{{ route('pops.store') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete tariff {{ $t['name'] ?? '' }}?')">
                                        @csrf
                                        <input type="hidden" name="pop_action" value="delete_tariff">
                                        <input type="hidden" name="tariff_index" value="{{ $tIdx }}">
                                        <button type="submit" class="btn btn-link p-0 text-danger" title="Delete Tariff"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-4 text-muted">No tariffs configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="tariffConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content" id="tariffConfigForm">
                @csrf
                <input type="hidden" name="pop_action" value="save_tariff">
                <input type="hidden" name="edit_tariff_index" id="editTariffIndexInput" value="">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="tariffModalTitle">Edit Tariff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-3">
                        <label class="lbl-upper d-block mb-1">
                            TARIFF TYPE <span class="text-danger">*</span>
                            <i class="bi bi-info-circle-fill text-dark ms-1" title="Custom charges fixed rate per validity period; Date To Date prorates billing based on active days and minimum activation days."></i>
                        </label>
                        <div class="d-flex flex-column gap-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tariff_type" id="tariffTypeCustom" value="Custom" checked>
                                <label class="form-check-label fw-semibold" for="tariffTypeCustom"><i class="bi bi-arrow-right-circle-fill text-warning me-1"></i> Custom</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tariff_type" id="tariffTypeDateToDate" value="Date To Date">
                                <label class="form-check-label fw-semibold" for="tariffTypeDateToDate"><i class="bi bi-arrow-right-circle-fill text-warning me-1"></i> Date To Date</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-9">
                            <label class="lbl-upper">TARIFF NAME <span class="text-danger">*</span></label>
                            <input type="text" name="tariff_name" id="tariffNameInput" class="form-control form-control-sm" placeholder="e.g. CHAHAT" required>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-info text-white btn-sm w-100 fw-semibold" onclick="document.getElementById('tariffNameInput').focus()">
                                <i class="bi bi-pencil-fill me-1"></i> Edit
                            </button>
                        </div>
                    </div>

                    <div class="border rounded p-3 bg-light-subtle mb-3">
                        <input type="hidden" id="tbEditRowIndex" value="">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="lbl-upper">PACKAGE NAME</label>
                                <select id="tbPackageSelect" class="form-select form-select-sm">
                                    <option value="">Select</option>
                                    @foreach($packages as $pkg)
                                        <option value="{{ $pkg->id }}"
                                                data-name="{{ $pkg->name }}"
                                                data-rate="{{ $pkg->monthly_price }}"
                                                data-validity="{{ $pkg->validity_days ?: 30 }}"
                                                data-profile="{{ $pkg->mikrotik_profile ?: Str::slug($pkg->name) }}">
                                            {{ $pkg->name }} (৳{{ number_format((float) $pkg->monthly_price, 0) }} / {{ $pkg->download_speed_mbps }}M)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="lbl-upper">PACKAGE RATE</label>
                                <input type="number" step="0.01" min="0" id="tbRateInput" class="form-control form-control-sm" placeholder="Enter POP tariff rate">
                            </div>
                            <div class="col-md-4">
                                <label class="lbl-upper">PACKAGE VALIDITY DAYS</label>
                                <input type="number" min="1" id="tbValidityInput" class="form-control form-control-sm" value="30">
                            </div>
                            <div class="col-md-4">
                                <label class="lbl-upper">PACKAGE MINIMUM ACTIVATION DAYS</label>
                                <input type="number" min="0" id="tbMinDaysInput" class="form-control form-control-sm" value="1">
                            </div>
                            <div class="col-md-4">
                                <label class="lbl-upper">SERVER NAME</label>
                                <select id="tbServerSelect" name="server_name" class="form-select form-select-sm">
                                    <option value="">Select</option>
                                    @foreach($servers as $srv)
                                        <option value="{{ $srv->name }}">{{ $srv->name }}</option>
                                    @endforeach
                                    <option value="Main-Core">Main-Core</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="lbl-upper">PROTOCOL</label>
                                <select id="tbProtocolSelect" class="form-select form-select-sm">
                                    <option value="PPPOE">PPPOE</option>
                                    <option value="HOTSPOT">HOTSPOT</option>
                                    <option value="STATIC IP">STATIC IP</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="lbl-upper">MIKROTIK PROFILE</label>
                                <input type="text" id="tbProfileInput" class="form-control form-control-sm" placeholder="e.g. Chahat-500tk">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" id="tbAddPackageBtn" class="btn btn-success btn-sm w-100 fw-semibold">Add Package</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-pop-navy mb-0" id="tariffItemsTable">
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
                            <tbody id="tariffItemsTbody"></tbody>
                        </table>
                    </div>
                    <div id="tariffHiddenInputs"></div>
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

@elseif($activeTab === 'add-pop')
    <form action="{{ route('pops.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        {{-- Card 1: Personal Information --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-person-circle fs-5"></i> Personal Information</div>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <label class="lbl-upper">CONTACT PERSON NAME <span class="text-danger">*</span></label>
                    <input type="text" name="contact_person" class="form-control form-control-sm" value="{{ old('contact_person') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">EMAIL ADDRESS <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MOBILE NO. <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">PHONE NO.</label>
                    <input type="text" name="phone_secondary" class="form-control form-control-sm" value="{{ old('phone_secondary') }}">
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">NATIONAL ID</label>
                    <input type="text" name="nid_number" class="form-control form-control-sm" value="{{ old('nid_number') }}">
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">DISTRICT <span class="text-danger">*</span></label>
                    <select name="district" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist['name'] }}" @selected(old('district') === $dist['name'])>{{ $dist['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">UPAZILA <span class="text-danger">*</span></label>
                    <select name="upazila" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($upazilas as $upz)
                            <option value="{{ $upz['name'] }}" @selected(old('upazila') === $upz['name'])>{{ $upz['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ZONE <span class="text-danger">*</span></label>
                    <select name="area" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($configZones as $cz)
                            <option value="{{ $cz['name'] }}" @selected(old('area') === $cz['name'])>{{ $cz['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">POP CODE <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control form-control-sm bg-light fw-bold" value="{{ old('code', $nextPopCode) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP PREFIX <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark" title="Short prefix code for this POP (e.g. AB1)"></i></label>
                    <input type="text" name="pop_prefix" class="form-control form-control-sm" placeholder="Ex: AB1" value="{{ old('pop_prefix') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">SET PREFIX IN MIKROTIK USERNAME? <i class="bi bi-info-circle-fill text-dark" title="If Yes, new PPPoE usernames for this POP are prefixed automatically."></i></label>
                    <select name="set_prefix_in_username" class="form-select form-select-sm">
                        <option value="0" @selected((string) old('set_prefix_in_username', '0') === '0')>No, I Don't</option>
                        <option value="1" @selected((string) old('set_prefix_in_username') === '1')>Yes, I Do</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP TYPE <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark" title="Prepaid deducts Tariff bill from POP fund; Postpaid invoices monthly."></i></label>
                    <select name="pop_type" class="form-select form-select-sm" required>
                        <option value="Prepaid" @selected(old('pop_type', 'Prepaid') === 'Prepaid')>Prepaid</option>
                        <option value="Postpaid" @selected(old('pop_type') === 'Postpaid')>Postpaid</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">MINIMUM RECHARGEABLE AMOUNT <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark" title="Minimum recharge allowed for POP fund."></i></label>
                    <input type="number" name="min_recharge" class="form-control form-control-sm" value="{{ old('min_recharge', 5) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ADDRESS <span class="text-danger">*</span></label>
                    <textarea name="address" rows="1" class="form-control form-control-sm" required>{{ old('address') }}</textarea>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP LOGO</label>
                    <input type="file" name="pop_logo" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MIKROTIK SERVER</label>
                    <select name="server_id" class="form-select form-select-sm">
                        <option value="">Select Server</option>
                        @foreach($servers as $srv)
                            <option value="{{ $srv->id }}" @selected((string) old('server_id') === (string) $srv->id)>{{ $srv->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Card 2: Business & Login Information --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-briefcase-fill fs-5"></i> Business &amp; Login Information</div>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <label class="lbl-upper">POP / BUSINESS NAME <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">TARIFF NAME <span class="text-danger">*</span></label>
                    <select name="tariff_name" id="addPopTariffSelect" class="form-select form-select-sm fw-bold" required>
                        <option value="">Select</option>
                        @foreach($tariffs as $t)
                            <option value="{{ $t['name'] }}"
                                    data-summary="{{ $t['packages_summary'] ?? 'Configured packages' }}"
                                    data-type="{{ $t['tariff_type'] ?? 'Custom' }}"
                                    @selected(old('tariff_name') === $t['name'])>
                                {{ $t['name'] }} ({{ $t['tariff_type'] ?? 'Custom' }})
                            </option>
                        @endforeach
                    </select>
                    <div id="addPopTariffPreview" class="text-primary mt-1" style="font-size: 11px;"></div>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">WANT TO DISABLED CLIENTS? <i class="bi bi-info-circle-fill text-dark" title="Allow POP operator to disable clients"></i></label>
                    <select name="can_disable_clients" class="form-select form-select-sm">
                        <option value="1" @selected((string) old('can_disable_clients', '1') === '1')>Yes, I Want</option>
                        <option value="0" @selected((string) old('can_disable_clients') === '0')>No, I Don't</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MINIMUM BALANCE</label>
                    <input type="number" step="0.01" min="0" name="min_balance" class="form-control form-control-sm bg-light" value="{{ old('min_balance', 0) }}">
                </div>

                <div class="col-md-4">
                    <label class="lbl-upper">USER NAME <span class="text-danger">*</span></label>
                    <input type="text" name="pop_username" class="form-control form-control-sm" value="{{ old('pop_username') }}" autocomplete="off" required>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">PASSWORD <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm">
                        <input type="password" name="pop_password" id="addPopPw" class="form-control" minlength="6" autocomplete="new-password" placeholder="Min 6 characters" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="const i=document.getElementById('addPopPw'); i.type=i.type==='password'?'text':'password';" title="Show/Hide Password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">CONFIRM PASSWORD <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm">
                        <input type="password" name="pop_password_confirmation" id="addPopPwConfirm" class="form-control" minlength="6" autocomplete="new-password" placeholder="Repeat password" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="const i=document.getElementById('addPopPwConfirm'); i.type=i.type==='password'?'text':'password';" title="Show/Hide Password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: POP Menus & Full Permission --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-shield-lock-fill fs-5 text-primary"></i> POP User Permissions &amp; Menus</div>
            <div class="d-flex flex-column gap-3 small">
                <div class="p-2 rounded bg-primary-subtle border border-primary-subtle">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="full_permission" value="1" id="fullPermissionCheck" @checked(old('full_permission'))>
                        <label class="form-check-label fw-bold text-primary-emphasis" for="fullPermissionCheck">
                            FULL PERMISSION (Give access to ALL operational modules &amp; pages for this POP)
                        </label>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="selectAllPopMenus">
                    <label class="form-check-label fw-bold text-muted" for="selectAllPopMenus">SELECT ALL MENUS</label>
                </div>
                <div class="row g-2">
                    @php $oldMenus = (array) old('pop_menus', []); @endphp
                    @foreach(\App\Models\Pop::MENU_LIST as $idx => $mLabel)
                        <div class="col-md-4 col-6">
                            <div class="form-check">
                                <input class="form-check-input pop-menu-cb" type="checkbox" name="pop_menus[]" value="{{ $mLabel }}" id="pm_{{ $idx }}" @checked(in_array($mLabel, $oldMenus, true))>
                                <label class="form-check-label fw-semibold text-muted" for="pm_{{ $idx }}">{{ $mLabel }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn-pill-navy"><i class="bi bi-chevron-left"></i> Go To List</a>
            <button type="submit" class="btn-pill-navy px-4">Save <i class="bi bi-chevron-right"></i></button>
        </div>
    </form>

@elseif($activeTab === 'pop-list')
    <div class="saas-card p-3">
        @if(!$isPopUser)
            <div class="d-flex justify-content-end gap-2 mb-3">
                <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy"><i class="bi bi-plus-circle-fill text-info"></i> POP</a>
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="pop-card-blue"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-badge fs-1"></i><div><div class="small">Total POPs</div><div class="fs-5 fw-bold">{{ $popStats['total_pops'] }}</div></div></div><div class="pop-card-footer">Total POPs of admin</div></div></div>
            <div class="col-md-4"><div class="pop-card-teal"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-people-fill fs-1"></i><div><div class="small">Total POP Client</div><div class="fs-5 fw-bold">{{ $popStats['total_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total running client of POPs</div></div></div>
            <div class="col-md-4"><div class="pop-card-purple"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-check-fill fs-1"></i><div><div class="small">Online Clients</div><div class="fs-5 fw-bold">{{ $popStats['online_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total exported online client of POPs</div></div></div>
        </div>

        @if(!$isPopUser)
            <form method="GET" action="{{ route('pops.index') }}" class="row g-2 mb-3 small">
                <input type="hidden" name="tab" value="pop-list">
                <div class="col-md-2">
                    <label class="lbl-upper">POP TYPE</label>
                    <select name="pop_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        <option value="Prepaid" @selected(request('pop_type') === 'Prepaid')>Prepaid</option>
                        <option value="Postpaid" @selected(request('pop_type') === 'Postpaid')>Postpaid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="lbl-upper">LOGIN STATUS</label>
                    <select name="login_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        <option value="unlocked" @selected(request('login_status') === 'unlocked')>Unlocked</option>
                        <option value="locked" @selected(request('login_status') === 'locked')>Locked</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="lbl-upper">CLIENT ENABLED</label>
                    <select name="client_enabled" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        <option value="1" @selected(request('client_enabled') === '1')>Enabled</option>
                        <option value="0" @selected(request('client_enabled') === '0')>Disabled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="lbl-upper">POP STATUS</label>
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="maintenance" @selected(request('status') === 'maintenance')>Maintenance</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="lbl-upper">SEARCH</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Code, POP, Mobile..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-1">
                    <button type="submit" class="btn btn-navy btn-sm flex-grow-1">Filter</button>
                    <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn btn-light btn-sm border">Reset</a>
                </div>
            </form>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>POP Name</th>
                        <th>POP Type</th>
                        <th>ContactPerson</th>
                        <th>Server Name</th>
                        <th>Mobile</th>
                        <th>Company Name</th>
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
                        $sumRunning = 0;
                        $sumEnabled = 0;
                        $sumDisabled = 0;
                        $sumLeft = 0;
                    @endphp
                    @forelse($pops as $pop)
                        @php
                            $meta = json_decode((string) $pop->notes, true) ?: [];
                            $pType = $pop->pop_type ?: ($meta['pop_type'] ?? 'Prepaid');
                            $tName = $pop->tariff_name ?: ($meta['tariff_name'] ?? 'CHAHAT');
                            $running = (int) ($pop->running_clients_count ?? 0);
                            $enabled = (int) ($pop->enabled_clients_count ?? 0);
                            $disabled = (int) ($pop->disabled_clients_count ?? 0);
                            $left = (int) ($pop->left_clients_count ?? 0);
                            $sumRunning += $running;
                            $sumEnabled += $enabled;
                            $sumDisabled += $disabled;
                            $sumLeft += $left;
                            $popMenus = is_array($pop->pop_menus) ? $pop->pop_menus : [];
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $pop->code }}</td>
                            <td class="fw-semibold">
                                {{ $pop->name }}
                                @if($pop->user)
                                    <div class="text-muted" style="font-size: 10.5px;"><code>{{ $pop->user->username }}</code></div>
                                @endif
                            </td>
                            <td><span class="badge bg-info text-dark">{{ $pType }}</span></td>
                            <td>{{ $pop->contact_person ?: '-' }}</td>
                            <td>{{ $pop->server?->name ?? 'Main' }}</td>
                            <td>{{ $pop->phone ?: '-' }}</td>
                            <td>{{ $pop->company_name ?: $pop->name }}</td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary fw-bold">{{ $tName }}</span>
                                @if($pop->full_permission)
                                    <div><span class="badge bg-success" style="font-size: 9.5px;">Full Perm</span></div>
                                @else
                                    <div><span class="badge bg-secondary" style="font-size: 9.5px;">{{ count($popMenus) }} Menus</span></div>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $running }}</td>
                            <td class="text-success fw-semibold">{{ $enabled }}</td>
                            <td class="text-warning fw-semibold">{{ $disabled }}</td>
                            <td class="text-danger fw-semibold">{{ $left }}</td>
                            <td class="fw-bold">{{ number_format((float) $pop->wallet_balance, 2) }}</td>
                            <td>
                                @if(!$isPopUser)
                                    <form action="{{ route('pops.toggleFlag', $pop) }}" method="POST" class="d-inline">
                                        @csrf <input type="hidden" name="flag" value="client_enabled">
                                        <input class="form-check-input" type="checkbox" onchange="this.form.submit()" {{ $pop->client_enabled ? 'checked' : '' }}>
                                    </form>
                                @else
                                    <span class="badge {{ $pop->client_enabled ? 'bg-success' : 'bg-secondary' }}">{{ $pop->client_enabled ? 'Yes' : 'No' }}</span>
                                @endif
                            </td>
                            <td>
                                @if(!$isPopUser)
                                    <form action="{{ route('pops.toggleFlag', $pop) }}" method="POST" class="d-inline">
                                        @csrf <input type="hidden" name="flag" value="fund_start">
                                        <input class="form-check-input" type="checkbox" onchange="this.form.submit()" {{ $pop->fund_start ? 'checked' : '' }}>
                                    </form>
                                @else
                                    <span class="badge {{ $pop->fund_start ? 'bg-success' : 'bg-secondary' }}">{{ $pop->fund_start ? 'Yes' : 'No' }}</span>
                                @endif
                            </td>
                            <td>
                                @if(!$isPopUser)
                                    <form action="{{ route('pops.toggleFlag', $pop) }}" method="POST" class="d-inline">
                                        @csrf <input type="hidden" name="flag" value="is_locked">
                                        <input class="form-check-input" type="checkbox" onchange="this.form.submit()" {{ $pop->is_locked ? 'checked' : '' }}>
                                    </form>
                                @else
                                    <span class="badge {{ $pop->is_locked ? 'bg-danger' : 'bg-success' }}">{{ $pop->is_locked ? 'Locked' : 'Active' }}</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if(!$isPopUser)
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <form action="{{ route('pops.loginAs', $pop) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-1" title="Login as this POP User">
                                                <i class="bi bi-key-fill"></i>
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-success py-0 px-1 edit-pop-perm-btn"
                                                title="Edit POP, Tariff & Permissions"
                                                data-url="{{ route('pops.update', $pop) }}"
                                                data-pop='@json($pop)'
                                                data-username="{{ $pop->user?->username ?? '' }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <div class="dropdown d-inline">
                                            <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end small">
                                                <li>
                                                    <form action="{{ route('pops.loginAs', $pop) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-primary fw-semibold">
                                                            <i class="bi bi-key-fill me-2"></i>Login as POP User
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('clients.index', ['pop_id' => $pop->id]) }}">
                                                        <i class="bi bi-eye me-2"></i>View POP Clients
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('pops.index', ['tab' => 'pop-funding']) }}">
                                                        <i class="bi bi-wallet2 me-2"></i>Give Fund
                                                    </a>
                                                </li>
                                                @if(auth()->user()->canPerformAction('pops.manage', 'full'))
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form action="{{ route('pops.destroy', $pop) }}" method="POST" onsubmit="return confirm('Delete POP {{ $pop->name }}?')">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete POP</button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-primary py-0">My Clients</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="17" class="py-4 text-muted">No POPs found.</td></tr>
                    @endforelse
                </tbody>
                @if($pops->count() > 0)
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="8" class="text-end">Total</td>
                            <td>{{ $sumRunning }}</td>
                            <td class="text-success">{{ $sumEnabled }}</td>
                            <td class="text-warning">{{ $sumDisabled }}</td>
                            <td class="text-danger">{{ $sumLeft }}</td>
                            <td>{{ number_format((float) $pops->sum('wallet_balance'), 2) }}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="mt-3"><x-pagination :paginator="$pops" /></div>
    </div>

    {{-- Edit POP, Tariff & Permissions Modal --}}
    @if(!$isPopUser)
    <div class="modal fade" id="editPopPermModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="" method="POST" id="editPopPermForm" class="modal-content">
                @csrf @method('PUT')
                <input type="hidden" name="permissions_form" value="1">
                <div class="modal-header text-white" style="background-color: #16324f;">
                    <h5 class="modal-title fw-bold">Edit POP, Tariff &amp; Permissions</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="lbl-upper">POP CODE *</label>
                            <input type="text" name="code" id="epCode" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-5">
                            <label class="lbl-upper">POP NAME *</label>
                            <input type="text" name="name" id="epName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">COMPANY NAME</label>
                            <input type="text" name="company_name" id="epCompany" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">AREA / ZONE *</label>
                            <input type="text" name="area" id="epArea" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">CONTACT PERSON</label>
                            <input type="text" name="contact_person" id="epContact" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">MOBILE</label>
                            <input type="text" name="phone" id="epPhone" class="form-control form-control-sm">
                        </div>

                        <div class="col-md-4">
                            <label class="lbl-upper">POP TYPE</label>
                            <select name="pop_type" id="epType" class="form-select form-select-sm">
                                <option value="Prepaid">Prepaid</option>
                                <option value="Postpaid">Postpaid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">TARIFF NAME</label>
                            <select name="tariff_name" id="epTariff" class="form-select form-select-sm">
                                @foreach($tariffs as $t)
                                    <option value="{{ $t['name'] }}">{{ $t['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">STATUS</label>
                            <select name="status" id="epStatus" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="lbl-upper">SERVER</label>
                            <select name="server_id" id="epServer" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach($servers as $srv)
                                    <option value="{{ $srv->id }}">{{ $srv->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">POP LOGIN USERNAME</label>
                            <input type="text" name="pop_username" id="epUsername" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">NEW PASSWORD (OPTIONAL)</label>
                            <input type="password" name="pop_password" class="form-control form-control-sm" placeholder="Leave blank to keep">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-4 mb-3 p-2 bg-light rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="client_enabled" value="1" id="epClientEnabled">
                            <label class="form-check-label fw-semibold" for="epClientEnabled">Client Enabled</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="fund_start" value="1" id="epFundStart">
                            <label class="form-check-label fw-semibold" for="epFundStart">Fund Start</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_locked" value="1" id="epIsLocked">
                            <label class="form-check-label fw-semibold text-danger" for="epIsLocked">Lock POP Login</label>
                        </div>
                    </div>

                    <div class="border rounded p-3">
                        <div class="form-check mb-2 p-2 rounded bg-primary-subtle">
                            <input class="form-check-input" type="checkbox" name="full_permission" value="1" id="epFullPerm">
                            <label class="form-check-label fw-bold text-primary-emphasis" for="epFullPerm">
                                FULL PERMISSION (Grant ALL Modules &amp; Pages)
                            </label>
                        </div>
                        <div class="row g-2">
                            @foreach(\App\Models\Pop::MENU_LIST as $idx => $mLabel)
                                <div class="col-md-4 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input ep-menu-cb" type="checkbox" name="pop_menus[]" value="{{ $mLabel }}" id="epm_{{ $idx }}">
                                        <label class="form-check-label" for="epm_{{ $idx }}">{{ $mLabel }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Save POP &amp; Permissions</button>
                </div>
            </form>
        </div>
    </div>
    @endif

@elseif($activeTab === 'pop-funding')
    <div class="saas-card p-3">
        @if(!$isPopUser)
            <div class="d-flex justify-content-end mb-3"><button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#givePopFundModal"><i class="bi bi-plus-circle-fill text-info"></i> Give Fund</button></div>
        @endif
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>ResellerName</th><th>InvoiceNumber</th><th>FundAmount</th><th>Payment</th><th>FundingDate</th><th>GivenBy</th><th>Notes / Method</th></tr></thead>
            <tbody>
                @forelse($fundHistory as $fh)
                    <tr>
                        <td>{{ $fh['reseller_name'] ?? '-' }}</td>
                        <td>{{ $fh['invoice_no'] ?? '-' }}</td>
                        <td class="fw-bold {{ ((float) ($fh['fund_amount'] ?? 0)) < 0 ? 'text-danger' : 'text-success' }}">৳{{ number_format((float) ($fh['fund_amount'] ?? 0), 2) }}</td>
                        <td>৳{{ number_format((float) ($fh['payment'] ?? 0), 2) }}</td>
                        <td>{{ $fh['funding_date'] ?? '-' }}</td>
                        <td>{{ $fh['given_by'] ?? '-' }}</td>
                        <td>{{ $fh['received_by'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-muted">No funding records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(!$isPopUser)
        <div class="modal fade" id="givePopFundModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form action="{{ route('pops.store') }}" method="POST" class="modal-content">@csrf<input type="hidden" name="pop_action" value="give_fund"><div class="modal-header bg-dark text-white"><h6 class="modal-title">Give Fund</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 small"><div class="mb-3"><label class="lbl-upper">SELECT POP *</label><select name="pop_id" class="form-select" required><option value="">Select</option>@foreach($allPops as $p)<option value="{{ $p->id }}">{{ $p->name }} (Bal: ৳{{ number_format((float) $p->wallet_balance, 2) }})</option>@endforeach</select></div><div class="mb-3"><label class="lbl-upper">AMOUNT (৳) *</label><input type="number" step="0.01" min="1" name="fund_amount" class="form-control" required></div><div class="mb-2"><label class="lbl-upper">PAYMENT METHOD</label><input type="text" name="payment_by" class="form-control" value="Cash"></div></div><div class="modal-footer"><button type="submit" class="btn-pill-navy">Save</button></div></form></div></div>
    @endif

@elseif($activeTab === 'pgw-payments')
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Date</th><th>Receipt</th><th>POP</th><th>Client</th><th>Method</th><th>Amount (৳)</th></tr></thead>
            <tbody>
                @forelse($pgwPayments as $pay)
                    <tr>
                        <td>{{ $pay->payment_date?->format('d M Y, h:i A') ?? '-' }}</td>
                        <td>{{ $pay->receipt_number }}</td>
                        <td>{{ $pay->client?->pop?->name ?? '-' }}</td>
                        <td>{{ $pay->client?->name ?? '-' }}</td>
                        <td class="text-uppercase">{{ $pay->payment_method }}</td>
                        <td class="fw-bold text-success">৳{{ number_format((float)$pay->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-muted">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

@elseif($activeTab === 'pgw-settlement')
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Code</th><th>POP Name</th><th>Tariff Name</th><th>Client Collection</th><th>Tariff Billed</th><th>POP Net Margin</th><th>RemainingFund</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($allPops as $p)
                    @php $set = $popSettlements[$p->id] ?? ['collected' => 0, 'tariff_name' => $p->tariff_name ?: 'Default', 'tariff_billed' => 0, 'pop_share' => 0, 'admin_share' => 0, 'wallet_balance' => 0]; @endphp
                    <tr>
                        <td class="fw-bold">{{ $p->code }}</td>
                        <td class="fw-semibold">{{ $p->name }}</td>
                        <td><span class="badge bg-info text-dark">{{ $set['tariff_name'] ?? ($p->tariff_name ?: 'Default') }}</span></td>
                        <td class="fw-semibold">৳{{ number_format($set['collected'], 2) }}</td>
                        <td class="fw-bold text-primary">৳{{ number_format($set['admin_share'], 2) }}</td>
                        <td class="fw-bold text-success">৳{{ number_format($set['pop_share'], 2) }}</td>
                        <td class="fw-bold">৳{{ number_format($set['wallet_balance'], 2) }}</td>
                        <td><span class="badge {{ $p->is_locked ? 'bg-danger' : 'bg-success' }}">{{ $p->is_locked ? 'Locked' : 'Active' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@else
    <div class="saas-card p-3">
        <div class="row g-3">
            @if(!$isPopUser)
                <div class="col-md-4"><form action="{{ route('pops.store') }}" method="POST" class="small">@csrf<input type="hidden" name="pop_action" value="save_notice"><div class="mb-2"><label class="lbl-upper">TITLE *</label><input type="text" name="notice_title" class="form-control form-control-sm" required></div><div class="mb-2"><label class="lbl-upper">MESSAGE *</label><textarea name="notice_message" rows="3" class="form-control form-control-sm" required></textarea></div><button type="submit" class="btn-pill-navy w-100 justify-content-center">Publish Notice</button></form></div>
            @endif
            <div class="{{ $isPopUser ? 'col-12' : 'col-md-8' }}">
                @foreach($popNotices as $n)
                    <div class="border-bottom pb-2 mb-2"><strong>{{ $n['title'] }}</strong> <small class="text-muted">({{ $n['date'] }})</small><p class="mb-0 small text-muted">{{ $n['message'] }}</p></div>
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fullPermCb = document.getElementById('fullPermissionCheck');
    const selectAllMenus = document.getElementById('selectAllPopMenus');
    const menuCbs = document.querySelectorAll('.pop-menu-cb');

    selectAllMenus?.addEventListener('change', function () {
        menuCbs.forEach(cb => cb.checked = this.checked);
    });
    fullPermCb?.addEventListener('change', function () {
        if (this.checked) {
            if (selectAllMenus) selectAllMenus.checked = true;
            menuCbs.forEach(cb => cb.checked = true);
        }
    });

    const epFullPerm = document.getElementById('epFullPerm');
    epFullPerm?.addEventListener('change', function () {
        if (this.checked) {
            document.querySelectorAll('.ep-menu-cb').forEach(cb => cb.checked = true);
        }
    });

    document.querySelectorAll('.edit-pop-perm-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const pop = JSON.parse(this.dataset.pop || '{}');
            document.getElementById('editPopPermForm').action = this.dataset.url;
            document.getElementById('epCode').value = pop.code || '';
            document.getElementById('epName').value = pop.name || '';
            document.getElementById('epCompany').value = pop.company_name || pop.name || '';
            document.getElementById('epArea').value = pop.area || '';
            document.getElementById('epContact').value = pop.contact_person || '';
            document.getElementById('epPhone').value = pop.phone || '';
            document.getElementById('epType').value = pop.pop_type || 'Prepaid';
            document.getElementById('epTariff').value = pop.tariff_name || 'CHAHAT';
            document.getElementById('epStatus').value = pop.status || 'active';
            document.getElementById('epServer').value = pop.server_id || '';
            document.getElementById('epUsername').value = this.dataset.username || '';
            document.getElementById('epClientEnabled').checked = !!pop.client_enabled;
            document.getElementById('epFundStart').checked = !!pop.fund_start;
            document.getElementById('epIsLocked').checked = !!pop.is_locked;
            document.getElementById('epFullPerm').checked = !!pop.full_permission;

            const menus = Array.isArray(pop.pop_menus) ? pop.pop_menus : [];
            document.querySelectorAll('.ep-menu-cb').forEach(cb => {
                cb.checked = !!pop.full_permission || menus.includes(cb.value);
            });

            new bootstrap.Modal(document.getElementById('editPopPermModal')).show();
        });
    });

    const addPopTariffSelect = document.getElementById('addPopTariffSelect');
    const addPopTariffPreview = document.getElementById('addPopTariffPreview');
    function updateAddPopTariffPreview() {
        if (!addPopTariffSelect || !addPopTariffPreview) return;
        const opt = addPopTariffSelect.options[addPopTariffSelect.selectedIndex];
        addPopTariffPreview.textContent = (opt && opt.value) ? ((opt.dataset.type || 'Custom') + ': ' + (opt.dataset.summary || '')) : '';
    }
    addPopTariffSelect?.addEventListener('change', updateAddPopTariffPreview);
    updateAddPopTariffPreview();

    window.currentTariffItems = [];
    const escHtml = (str) => String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));

    window.renderTariffItemsTable = function () {
        const tbody = document.getElementById('tariffItemsTbody');
        const hiddenBox = document.getElementById('tariffHiddenInputs');
        if (!tbody || !hiddenBox) return;

        if (window.currentTariffItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-3">No packages added yet. Select a package above and click Add Package.</td></tr>';
            hiddenBox.innerHTML = '';
            return;
        }

        tbody.innerHTML = window.currentTariffItems.map((item, idx) => `
            <tr>
                <td>${idx + 1}</td>
                <td class="fw-semibold">${escHtml(item.package)}</td>
                <td>${escHtml(item.server || 'Main-Core')}</td>
                <td>${escHtml(item.protocol || 'PPPOE')}</td>
                <td>${escHtml(item.profile || 'default')}</td>
                <td class="fw-bold">${Number(item.rate ?? 0)}</td>
                <td>${Number(item.validity ?? 30)}</td>
                <td>${Number(item.min_days ?? 1)}</td>
                <td class="text-nowrap">
                    <button type="button" class="btn btn-link p-0 text-primary me-2" onclick="editTariffItemRow(${idx})" title="Edit Package"><i class="bi bi-pencil-square"></i></button>
                    <button type="button" class="btn btn-link p-0 text-danger" onclick="removeTariffItemRow(${idx})" title="Delete Package"><i class="bi bi-trash-fill"></i></button>
                </td>
            </tr>
        `).join('');

        hiddenBox.innerHTML = window.currentTariffItems.map((item, idx) => `
            <input type="hidden" name="pkg_ids[${idx}]" value="${escHtml(item.package_id ?? '')}">
            <input type="hidden" name="pkg_names[${idx}]" value="${escHtml(item.package ?? '')}">
            <input type="hidden" name="pkg_servers[${idx}]" value="${escHtml(item.server ?? 'Main-Core')}">
            <input type="hidden" name="pkg_protocols[${idx}]" value="${escHtml(item.protocol ?? 'PPPOE')}">
            <input type="hidden" name="pkg_profiles[${idx}]" value="${escHtml(item.profile ?? '')}">
            <input type="hidden" name="pkg_rates[${idx}]" value="${escHtml(item.rate ?? 0)}">
            <input type="hidden" name="pkg_validities[${idx}]" value="${escHtml(item.validity ?? 30)}">
            <input type="hidden" name="pkg_min_days[${idx}]" value="${escHtml(item.min_days ?? 1)}">
        `).join('');
    };

    window.editTariffItemRow = function (idx) {
        const item = window.currentTariffItems[idx];
        if (!item) return;
        document.getElementById('tbEditRowIndex').value = idx;
        const pkgSel = document.getElementById('tbPackageSelect');
        if (pkgSel) {
            pkgSel.value = item.package_id ? String(item.package_id) : '';
            if (!pkgSel.value && item.package) {
                const opt = Array.from(pkgSel.options).find(o => (o.dataset.name || '').toLowerCase() === item.package.toLowerCase());
                if (opt) pkgSel.value = opt.value;
            }
        }
        document.getElementById('tbRateInput').value = item.rate ?? 0;
        document.getElementById('tbValidityInput').value = item.validity ?? 30;
        document.getElementById('tbMinDaysInput').value = item.min_days ?? 1;
        document.getElementById('tbServerSelect').value = item.server || '';
        document.getElementById('tbProtocolSelect').value = String(item.protocol || 'PPPOE').toUpperCase();
        document.getElementById('tbProfileInput').value = item.profile || '';
        document.getElementById('tbAddPackageBtn').textContent = 'Update Package';
    };

    window.removeTariffItemRow = function (idx) {
        window.currentTariffItems.splice(idx, 1);
        document.getElementById('tbEditRowIndex').value = '';
        document.getElementById('tbAddPackageBtn').textContent = 'Add Package';
        window.renderTariffItemsTable();
    };

    document.getElementById('tbPackageSelect')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;
        if (!document.getElementById('tbRateInput').value) {
            document.getElementById('tbRateInput').value = opt.dataset.rate || 0;
        }
        document.getElementById('tbValidityInput').value = opt.dataset.validity || 30;
        const tName = (document.getElementById('tariffNameInput').value || '').trim();
        const rate = document.getElementById('tbRateInput').value || opt.dataset.rate || 0;
        if (!document.getElementById('tbProfileInput').value) {
            document.getElementById('tbProfileInput').value = tName ? (tName + '-' + parseInt(rate, 10) + 'tk') : (opt.dataset.profile || '');
        }
    });

    document.getElementById('tbAddPackageBtn')?.addEventListener('click', function () {
        const pkgSel = document.getElementById('tbPackageSelect');
        const opt = pkgSel?.options[pkgSel.selectedIndex];
        const pkgName = opt && opt.value ? (opt.dataset.name || opt.textContent.trim()) : '';
        if (!pkgName) {
            alert('Please select a package first.');
            return;
        }
        const rateVal = document.getElementById('tbRateInput').value;
        const rate = rateVal !== '' ? parseFloat(rateVal) : parseFloat(opt.dataset.rate || 0);
        const validity = parseInt(document.getElementById('tbValidityInput').value || '30', 10);
        const minDays = parseInt(document.getElementById('tbMinDaysInput').value || '1', 10);
        const server = document.getElementById('tbServerSelect').value || 'Main-Core';
        const protocol = document.getElementById('tbProtocolSelect').value || 'PPPOE';
        const profile = document.getElementById('tbProfileInput').value.trim() || (opt.dataset.profile || pkgName);

        const rowObj = {
            package_id: parseInt(opt.value, 10) || null,
            package: pkgName,
            server: server,
            protocol: protocol,
            profile: profile,
            rate: isNaN(rate) ? 0 : rate,
            validity: isNaN(validity) ? 30 : validity,
            min_days: isNaN(minDays) ? 1 : minDays,
        };

        const editIdx = document.getElementById('tbEditRowIndex').value;
        if (editIdx !== '' && window.currentTariffItems[parseInt(editIdx, 10)]) {
            window.currentTariffItems[parseInt(editIdx, 10)] = rowObj;
        } else {
            const existingIdx = window.currentTariffItems.findIndex(i => Number(i.package_id) === Number(rowObj.package_id));
            if (existingIdx >= 0) {
                window.currentTariffItems[existingIdx] = rowObj;
            } else {
                window.currentTariffItems.push(rowObj);
            }
        }

        document.getElementById('tbEditRowIndex').value = '';
        this.textContent = 'Add Package';
        pkgSel.value = '';
        document.getElementById('tbRateInput').value = '';
        document.getElementById('tbValidityInput').value = '30';
        document.getElementById('tbMinDaysInput').value = '1';
        document.getElementById('tbProfileInput').value = '';
        window.renderTariffItemsTable();
    });

    document.querySelectorAll('.edit-tariff-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const t = JSON.parse(this.dataset.tariff || '{}');
            document.getElementById('tariffModalTitle').textContent = 'Edit Tariff';
            document.getElementById('editTariffIndexInput').value = this.dataset.idx;
            document.getElementById('tariffNameInput').value = t.name || '';

            const isDateToDate = String(t.tariff_type || '').toLowerCase() === 'date to date';
            document.getElementById('tariffTypeCustom').checked = !isDateToDate;
            document.getElementById('tariffTypeDateToDate').checked = isDateToDate;

            document.getElementById('tbEditRowIndex').value = '';
            document.getElementById('tbAddPackageBtn').textContent = 'Add Package';
            window.currentTariffItems = Array.isArray(t.items) ? t.items.map(i => ({ ...i })) : [];
            window.renderTariffItemsTable();

            new bootstrap.Modal(document.getElementById('tariffConfigModal')).show();
        });
    });

    document.querySelectorAll('.edit-cfg-zone-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('cfgZoneModalTitle').textContent = 'Edit Zone';
            document.getElementById('editZoneIndexInput').value = this.dataset.idx;
            document.getElementById('cfgZoneNameInput').value = this.dataset.name;
            document.getElementById('cfgZoneDetailsInput').value = this.dataset.details;
            new bootstrap.Modal(document.getElementById('cfgZoneModal')).show();
        });
    });

    document.querySelectorAll('.edit-cfg-subzone-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('cfgSubZoneModalTitle').textContent = 'Edit Sub Zone';
            document.getElementById('editSubZoneIndexInput').value = this.dataset.idx;
            document.getElementById('cfgParentZoneSelect').value = this.dataset.zone;
            document.getElementById('cfgSubZoneNameInput').value = this.dataset.name;
            document.getElementById('cfgSubZoneDetailsInput').value = this.dataset.details;
            new bootstrap.Modal(document.getElementById('cfgSubZoneModal')).show();
        });
    });
});

function openAddTariffModal() {
    document.getElementById('tariffModalTitle').textContent = 'Add Tariff';
    document.getElementById('editTariffIndexInput').value = '';
    document.getElementById('tariffNameInput').value = '';
    document.getElementById('tariffTypeCustom').checked = true;
    document.getElementById('tariffTypeDateToDate').checked = false;
    document.getElementById('tbEditRowIndex').value = '';
    document.getElementById('tbAddPackageBtn').textContent = 'Add Package';
    window.currentTariffItems = [];
    if (typeof window.renderTariffItemsTable === 'function') {
        window.renderTariffItemsTable();
    }
    new bootstrap.Modal(document.getElementById('tariffConfigModal')).show();
}

function openAddZoneModal() {
    document.getElementById('cfgZoneModalTitle').textContent = 'Add Zone';
    document.getElementById('editZoneIndexInput').value = '';
    clearCfgZoneForm();
    new bootstrap.Modal(document.getElementById('cfgZoneModal')).show();
}
function clearCfgZoneForm() {
    document.getElementById('cfgZoneNameInput').value = '';
    document.getElementById('cfgZoneDetailsInput').value = '';
}
function openAddSubZoneModal() {
    document.getElementById('cfgSubZoneModalTitle').textContent = 'Add Sub Zone';
    document.getElementById('editSubZoneIndexInput').value = '';
    clearCfgSubZoneForm();
    new bootstrap.Modal(document.getElementById('cfgSubZoneModal')).show();
}
function clearCfgSubZoneForm() {
    document.getElementById('cfgParentZoneSelect').value = '';
    document.getElementById('cfgSubZoneNameInput').value = '';
    document.getElementById('cfgSubZoneDetailsInput').value = '';
}
function openAddPopPackageModal() {
    new bootstrap.Modal(document.getElementById('popPackageModal')).show();
}
</script>
@endpush
