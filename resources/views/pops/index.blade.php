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
                <div class="text-muted small">Configure tariff rate cards per package. POP users and clients assigned a tariff will inherit these rates, profiles, and validity rules.</div>
                <button type="button" class="btn-pill-navy" onclick="openAddTariffModal()"><i class="bi bi-plus-circle-fill text-info"></i> Add Tariff</button>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead><tr><th>S/N</th><th>Tariff Name</th><th>Assigned POPs</th><th>Packages &amp; Rates</th><th>Server</th><th>Profiles</th><th>CreatedOn</th><th>CreatedBy</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($tariffs as $tIdx => $t)
                        <tr>
                            <td>{{ $tIdx + 1 }}</td>
                            <td class="fw-bold">{{ $t['name'] ?? '' }}</td>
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
                        <tr><td colspan="9" class="py-4 text-muted">No tariffs configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="tariffConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="pop_action" value="save_tariff">
                <input type="hidden" name="edit_tariff_index" id="editTariffIndexInput" value="">
                <div class="modal-header bg-navy text-white" style="background-color: #16324f;">
                    <h5 class="modal-title fw-bold" id="tariffModalTitle">Configure Tariff</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="lbl-upper">TARIFF NAME <span class="text-danger">*</span></label>
                            <input type="text" name="tariff_name" id="tariffNameInput" class="form-control form-control-sm" placeholder="e.g. CHAHAT" required>
                        </div>
                        <div class="col-md-4">
                            <label class="lbl-upper">SERVER</label>
                            <select name="server_name" id="tariffServerInput" class="form-select form-select-sm">
                                @foreach($servers as $srv)
                                    <option value="{{ $srv->name }}">{{ $srv->name }}</option>
                                @endforeach
                                <option value="Main-Core">Main-Core</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="lbl-upper">TARIFF TYPE</label>
                            <select name="tariff_type" id="tariffTypeInput" class="form-select form-select-sm">
                                <option value="Custom">Custom Rate</option>
                                <option value="Percentage">Percentage Based</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 6%;">Include</th>
                                    <th>Package</th>
                                    <th style="width: 15%;">Base Price</th>
                                    <th style="width: 16%;">Tariff Rate (৳)</th>
                                    <th style="width: 18%;">MikroTik Profile</th>
                                    <th style="width: 14%;">Protocol</th>
                                    <th style="width: 12%;">Validity (Days)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($packages as $pIdx => $pkg)
                                    <tr class="tariff-pkg-row" data-pkg-id="{{ $pkg->id }}" data-base-price="{{ $pkg->monthly_price }}" data-base-profile="{{ $pkg->mikrotik_profile ?: Str::slug($pkg->name) }}" data-base-validity="{{ $pkg->validity_days ?: 30 }}">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input tariff-pkg-check" name="pkg_enabled[]" value="{{ $pkg->id }}" checked>
                                            <input type="hidden" name="pkg_ids[{{ $pIdx }}]" value="{{ $pkg->id }}">
                                            <input type="hidden" name="pkg_names[{{ $pIdx }}]" value="{{ $pkg->name }}">
                                        </td>
                                        <td class="fw-semibold">{{ $pkg->name }} <span class="text-muted">({{ $pkg->download_speed_mbps }}M)</span></td>
                                        <td>৳{{ number_format((float) $pkg->monthly_price, 0) }}</td>
                                        <td><input type="number" step="0.01" min="0" name="pkg_rates[{{ $pIdx }}]" class="form-control form-control-sm tariff-rate-input" value="{{ $pkg->monthly_price }}"></td>
                                        <td><input type="text" name="pkg_profiles[{{ $pIdx }}]" class="form-control form-control-sm tariff-profile-input" value="{{ $pkg->mikrotik_profile ?: Str::slug($pkg->name) }}"></td>
                                        <td>
                                            <select name="pkg_protocols[{{ $pIdx }}]" class="form-select form-select-sm tariff-protocol-input">
                                                <option value="PPPoE">PPPoE</option>
                                                <option value="Static IP">Static IP</option>
                                                <option value="Hotspot">Hotspot</option>
                                            </select>
                                        </td>
                                        <td><input type="number" min="1" name="pkg_validities[{{ $pIdx }}]" class="form-control form-control-sm tariff-validity-input" value="{{ $pkg->validity_days ?: 30 }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Tariff</button>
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
                    <label class="lbl-upper">COMPANY NAME</label>
                    <input type="text" name="company_name" class="form-control form-control-sm" value="{{ old('company_name') }}" placeholder="e.g. Chahat Network">
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">DISTRICT <span class="text-danger">*</span></label>
                    <select name="district" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist['name'] }}">{{ $dist['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">UPAZILA <span class="text-danger">*</span></label>
                    <select name="upazila" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($upazilas as $upz)
                            <option value="{{ $upz['name'] }}">{{ $upz['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ZONE <span class="text-danger">*</span></label>
                    <select name="area" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($configZones as $cz)
                            <option value="{{ $cz['name'] }}">{{ $cz['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MIKROTIK SERVER</label>
                    <select name="server_id" class="form-select form-select-sm">
                        <option value="">Select Server</option>
                        @foreach($servers as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">POP CODE <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control form-control-sm bg-light fw-bold" value="{{ old('code', $nextPopCode) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP PREFIX <span class="text-danger">*</span></label>
                    <input type="text" name="pop_prefix" class="form-control form-control-sm" placeholder="Ex: AB1" value="{{ old('pop_prefix') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">POP TYPE <span class="text-danger">*</span></label>
                    <select name="pop_type" class="form-select form-select-sm" required>
                        <option value="Prepaid" selected>Prepaid</option>
                        <option value="Postpaid">Postpaid</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">MINIMUM RECHARGEABLE AMOUNT <span class="text-danger">*</span></label>
                    <input type="number" name="min_recharge" class="form-control form-control-sm" value="5" required>
                </div>

                <div class="col-md-12">
                    <label class="lbl-upper">ADDRESS <span class="text-danger">*</span></label>
                    <textarea name="address" rows="1" class="form-control form-control-sm" required>{{ old('address') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Card 2: Business, User Percentage & Login Information --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-briefcase-fill fs-5"></i> Business, Percentage &amp; Login Information</div>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <label class="lbl-upper">POP / BUSINESS NAME <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">TARIFF NAME <span class="text-danger">*</span></label>
                    <select name="tariff_name" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($tariffs as $t)
                            <option value="{{ $t['name'] }}" @selected(old('tariff_name') === $t['name'])>{{ $t['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">USER PERCENTAGE (%) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" max="100" name="commission_percent" class="form-control form-control-sm fw-bold" value="{{ old('commission_percent', 20) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">INITIAL FUND (৳)</label>
                    <input type="number" step="0.01" min="0" name="wallet_balance" class="form-control form-control-sm" value="{{ old('wallet_balance', 0) }}">
                </div>

                <div class="col-md-4">
                    <label class="lbl-upper">USER NAME <span class="text-danger">*</span></label>
                    <input type="text" name="pop_username" class="form-control form-control-sm" value="{{ old('pop_username') }}" autocomplete="off" required>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">PASSWORD <span class="text-danger">*</span></label>
                    <input type="password" name="pop_password" class="form-control form-control-sm" autocomplete="new-password" required>
                </div>
                <div class="col-md-4">
                    <label class="lbl-upper">CONFIRM PASSWORD <span class="text-danger">*</span></label>
                    <input type="password" name="pop_password_confirmation" class="form-control form-control-sm" autocomplete="new-password" required>
                </div>
            </div>
        </div>

        {{-- Card 3: POP Menus & Full Permission --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-shield-lock-fill fs-5 text-primary"></i> POP User Permissions &amp; Menus</div>
            <div class="d-flex flex-column gap-3 small">
                <div class="p-2 rounded bg-primary-subtle border border-primary-subtle">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="full_permission" value="1" id="fullPermissionCheck">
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
                    @foreach(\App\Models\Pop::MENU_LIST as $idx => $mLabel)
                        <div class="col-md-4 col-6">
                            <div class="form-check">
                                <input class="form-check-input pop-menu-cb" type="checkbox" name="pop_menus[]" value="{{ $mLabel }}" id="pm_{{ $idx }}">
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
                        <th>User %</th>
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
                            <td><span class="badge bg-primary-subtle text-primary fw-bold">{{ number_format((float) $pop->commission_percent, 0) }}%</span></td>
                            <td>
                                <span class="fw-semibold">{{ $tName }}</span>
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
                                                title="Edit POP, Permissions & User Percentage"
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
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="{{ route('pops.destroy', $pop) }}" method="POST" onsubmit="return confirm('Delete POP {{ $pop->name }}?')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete POP</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-primary py-0">My Clients</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="18" class="py-4 text-muted">No POPs found.</td></tr>
                    @endforelse
                </tbody>
                @if($pops->count() > 0)
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="9" class="text-end">Total</td>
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

    {{-- Edit POP, User Percentage & Permissions Modal --}}
    @if(!$isPopUser)
    <div class="modal fade" id="editPopPermModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="" method="POST" id="editPopPermForm" class="modal-content">
                @csrf @method('PUT')
                <input type="hidden" name="permissions_form" value="1">
                <div class="modal-header text-white" style="background-color: #16324f;">
                    <h5 class="modal-title fw-bold">Edit POP, User Percentage &amp; Permissions</h5>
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

                        <div class="col-md-3">
                            <label class="lbl-upper">POP TYPE</label>
                            <select name="pop_type" id="epType" class="form-select form-select-sm">
                                <option value="Prepaid">Prepaid</option>
                                <option value="Postpaid">Postpaid</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="lbl-upper">TARIFF NAME</label>
                            <select name="tariff_name" id="epTariff" class="form-select form-select-sm">
                                @foreach($tariffs as $t)
                                    <option value="{{ $t['name'] }}">{{ $t['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="lbl-upper">USER PERCENTAGE (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="commission_percent" id="epPercent" class="form-control form-control-sm fw-bold">
                        </div>
                        <div class="col-md-3">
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
            <thead><tr><th>Code</th><th>POP Name</th><th>Tariff</th><th>Total Collection</th><th>User %</th><th>POP Share</th><th>Admin Share</th><th>RemainingFund</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($allPops as $p)
                    @php $set = $popSettlements[$p->id] ?? ['collected' => 0, 'commission_percent' => 20, 'pop_share' => 0, 'admin_share' => 0, 'wallet_balance' => 0]; @endphp
                    <tr>
                        <td class="fw-bold">{{ $p->code }}</td>
                        <td class="fw-semibold">{{ $p->name }}</td>
                        <td>{{ $p->tariff_name ?: 'Default' }}</td>
                        <td class="fw-semibold">৳{{ number_format($set['collected'], 2) }}</td>
                        <td><span class="badge bg-info text-dark">{{ number_format($set['commission_percent'], 1) }}%</span></td>
                        <td class="fw-bold text-success">৳{{ number_format($set['pop_share'], 2) }}</td>
                        <td class="fw-bold text-primary">৳{{ number_format($set['admin_share'], 2) }}</td>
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
            document.getElementById('epPercent').value = pop.commission_percent ?? 20;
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

    document.querySelectorAll('.edit-tariff-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const t = JSON.parse(this.dataset.tariff || '{}');
            document.getElementById('tariffModalTitle').textContent = 'Edit Tariff: ' + (t.name || '');
            document.getElementById('editTariffIndexInput').value = this.dataset.idx;
            document.getElementById('tariffNameInput').value = t.name || '';
            document.getElementById('tariffServerInput').value = t.server_name || 'Main-Core';
            document.getElementById('tariffTypeInput').value = t.tariff_type || 'Custom';

            const items = Array.isArray(t.items) ? t.items : [];
            document.querySelectorAll('.tariff-pkg-row').forEach(row => {
                const pkgId = parseInt(row.dataset.pkgId, 10);
                const match = items.find(i => parseInt(i.package_id, 10) === pkgId);
                const check = row.querySelector('.tariff-pkg-check');
                if (match) {
                    check.checked = true;
                    row.querySelector('.tariff-rate-input').value = match.rate ?? row.dataset.basePrice;
                    row.querySelector('.tariff-profile-input').value = match.profile ?? row.dataset.baseProfile;
                    row.querySelector('.tariff-protocol-input').value = match.protocol ?? 'PPPoE';
                    row.querySelector('.tariff-validity-input').value = match.validity ?? row.dataset.baseValidity;
                } else {
                    check.checked = items.length === 0;
                    row.querySelector('.tariff-rate-input').value = row.dataset.basePrice;
                    row.querySelector('.tariff-profile-input').value = row.dataset.baseProfile;
                    row.querySelector('.tariff-protocol-input').value = 'PPPoE';
                    row.querySelector('.tariff-validity-input').value = row.dataset.baseValidity;
                }
            });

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
    document.getElementById('tariffModalTitle').textContent = 'Configure New Tariff';
    document.getElementById('editTariffIndexInput').value = '';
    document.getElementById('tariffNameInput').value = '';
    document.querySelectorAll('.tariff-pkg-row').forEach(row => {
        row.querySelector('.tariff-pkg-check').checked = true;
        row.querySelector('.tariff-rate-input').value = row.dataset.basePrice;
        row.querySelector('.tariff-profile-input').value = row.dataset.baseProfile;
        row.querySelector('.tariff-protocol-input').value = 'PPPoE';
        row.querySelector('.tariff-validity-input').value = row.dataset.baseValidity;
    });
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
