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
    .table-pop-navy tbody td { font-size: 12px; text-align: center; vertical-align: middle; padding: 9px 8px; }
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
<?php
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
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi {{ $hMeta[4] }} fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">{{ $hMeta[0] }}</h4>
        <span class="text-muted small">{{ $hMeta[1] }}</span>
    </div>
    <x-breadcrumbs :items="[$hMeta[2] => ($isPopModule ? route('pops.index', ['tab' => 'pop-list']) : route('pops.index')), $hMeta[3] => null]" />
</div>

<?php if (!$isPopModule): ?>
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
<?php endif; ?>

<?php if ($activeTab === 'zone'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddZoneModal()"><i class="bi bi-plus-circle-fill text-info"></i> Zone</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="cfgZoneTable">
                <thead><tr><th style="width: 8%;">Serial</th><th style="width: 18%;">Zone Name</th><th style="width: 64%;">Details</th><th style="width: 10%;">Action</th></tr></thead>
                <tbody>
                    <?php
                        $seedZonesJson = json_encode($configZones);
                        foreach ($configZones as $zIdx => $zItem) {
                            $zName = $zItem['name'] ?? '';
                            $zDet = $zItem['details'] ?? '';
                            echo '<tr><td>'.($zIdx + 1).'</td><td class="fw-medium">'.e($zName).'</td><td style="white-space: normal;">'.e($zDet).'</td><td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-cfg-zone-btn" data-idx="'.$zIdx.'" data-name="'.e($zName).'" data-details="'.e($zDet).'"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete zone?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_cfg_zone"><input type="hidden" name="delete_zone_index" value="'.$zIdx.'"><input type="hidden" name="seed_zones" value="'.e($seedZonesJson).'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form></td></tr>';
                        }
                    ?>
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

<?php elseif ($activeTab === 'sub-zone'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddSubZoneModal()"><i class="bi bi-plus-circle-fill text-info"></i> Sub Zone</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="cfgSubZoneTable">
                <thead><tr><th style="width: 8%;">Serial</th><th style="width: 20%;">Parent Zone</th><th style="width: 24%;">Sub Zone Name</th><th style="width: 38%;">Details</th><th style="width: 10%;">Action</th></tr></thead>
                <tbody>
                    <?php
                        $seedSubZonesJson = json_encode($configSubZones);
                        foreach ($configSubZones as $szIdx => $szItem) {
                            $pZone = $szItem['zone'] ?? '';
                            $szName = $szItem['name'] ?? '';
                            $szDet = $szItem['details'] ?? '';
                            echo '<tr><td>'.($szIdx + 1).'</td><td><span class="badge bg-light text-dark border">'.e($pZone).'</span></td><td class="fw-medium">'.e($szName).'</td><td style="white-space: normal;">'.e($szDet).'</td><td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-cfg-subzone-btn" data-idx="'.$szIdx.'" data-zone="'.e($pZone).'" data-name="'.e($szName).'" data-details="'.e($szDet).'"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete sub zone?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_cfg_sub_zone"><input type="hidden" name="delete_sub_zone_index" value="'.$szIdx.'"><input type="hidden" name="seed_sub_zones" value="'.e($seedSubZonesJson).'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form></td></tr>';
                        }
                    ?>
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
                    <div class="mb-3"><label class="lbl-upper">SELECT ZONE <span class="text-danger">*</span></label><select name="parent_zone" id="cfgParentZoneSelect" class="form-select" required><option value="">Select Zone</option><?php foreach ($configZones as $cz) { echo '<option value="'.e($cz['name']).'">'.e($cz['name']).'</option>'; } ?></select></div>
                    <div class="mb-3"><label class="lbl-upper">SUB ZONE <span class="text-danger">*</span></label><input type="text" name="sub_zone_name" id="cfgSubZoneNameInput" class="form-control" required></div>
                    <div class="mb-3"><label class="lbl-upper">DETAILS(OPTIONAL)</label><textarea name="sub_zone_details" id="cfgSubZoneDetailsInput" rows="2" class="form-control"></textarea></div>
                    <div class="row g-2 mb-2"><div class="col-6"><button type="button" onclick="clearCfgSubZoneForm()" class="btn-modal-red w-100">Clear</button></div><div class="col-6"><button type="submit" class="btn-modal-blue w-100">Save</button></div></div>
                    <div class="text-end mt-2"><button type="button" class="btn-modal-red px-4" data-bs-dismiss="modal">Close</button></div>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($activeTab === 'pop-package'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3"><button type="button" class="btn-pill-navy" onclick="openAddPopPackageModal()"><i class="bi bi-plus-circle-fill text-info"></i> Package</button></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0" id="popPkgTable">
                <thead><tr><th>Serial No.</th><th>Package Name</th><th>Bandwidth_Allocation MB</th><th>Package Details</th><th>Action</th></tr></thead>
                <tbody>
                    <?php
                        foreach ($popPackages as $pIdx => $pp) {
                            echo '<tr><td>'.($pIdx + 1).'</td><td class="fw-medium">'.e($pp['name'] ?? '').'</td><td>'.e($pp['bandwidth_mb'] ?? 5).'</td><td>'.e($pp['details'] ?? '').'</td><td>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_pop_package"><input type="hidden" name="delete_pkg_index" value="'.$pIdx.'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form></td></tr>';
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="modal fade" id="popPackageModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg p-2">@csrf<input type="hidden" name="pop_action" value="save_pop_package"><input type="hidden" name="seed_pop_packages" value="{{ json_encode($popPackages) }}"><div class="modal-header border-0 pb-1"><h4 class="modal-title fw-normal">Add Package</h4><button type="button" class="btn-close text-danger" data-bs-dismiss="modal"></button></div><div class="modal-body pt-2 small"><div class="mb-3"><label class="lbl-upper">PACKAGE NAME *</label><input type="text" name="pop_pkg_name" class="form-control" required></div><div class="mb-3"><label class="lbl-upper">BANDWITH ALLOCATION MB *</label><input type="number" name="pop_pkg_bw" class="form-control" required></div><div class="mb-3"><label class="lbl-upper">DETAILS(OPTIONAL)</label><textarea name="pop_pkg_details" rows="2" class="form-control"></textarea></div><button type="submit" class="btn-modal-blue w-100">Save</button></div></form></div></div>

<?php elseif ($activeTab === 'tariff-config'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3"><button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#tariffConfigModal"><i class="bi bi-plus-circle-fill text-info"></i> Add Tariff</button></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead><tr><th>S/N</th><th>Tariff Name</th><th>Assigned POPs</th><th>Packages</th><th>Servers</th><th>Profiles</th><th>CreatedOn</th><th>CreatedBy</th><th>Action</th></tr></thead>
                <tbody>
                    <?php
                        foreach ($tariffs as $tIdx => $t) {
                            echo '<tr><td>'.($tIdx + 1).'</td><td class="fw-bold">'.e($t['name'] ?? '').'</td><td>'.e($t['assigned_pops'] ?? '').'</td><td>'.e($t['packages_summary'] ?? '').'</td><td>'.e($t['server_name'] ?? 'RE').'</td><td>'.e($t['profiles_summary'] ?? '').'</td><td>'.e($t['created_on'] ?? '').'</td><td>'.e($t['created_by'] ?? 'admin').'</td>';
                            echo '<td><form action="'.route('pops.store').'" method="POST" class="d-inline">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_tariff"><input type="hidden" name="tariff_index" value="'.$tIdx.'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form></td></tr>';
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="modal fade" id="tariffConfigModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form action="{{ route('pops.store') }}" method="POST" class="modal-content">@csrf<input type="hidden" name="pop_action" value="save_tariff"><div class="modal-header"><h5 class="modal-title">Configure Tariff</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 small"><div class="mb-3"><label class="lbl-upper">TARIFF NAME *</label><input type="text" name="tariff_name" class="form-control" required></div><button type="submit" class="btn btn-primary">Save Tariff</button></div></form></div></div>

<?php elseif ($activeTab === 'add-pop'): ?>
    {{-- =================================================================
         POP -> ADD POP (Matches Reference Screenshots 2 & 3 with ALL fields)
         ================================================================= --}}
    <form action="{{ route('pops.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        {{-- Card 1: Personal Information (4 Rows x 4 Columns) --}}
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
                    <input type="text" name="alt_phone" class="form-control form-control-sm">
                </div>

                <div class="col-md-3">
                    <label class="lbl-upper">NATIONAL ID</label>
                    <input type="text" name="nid" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">DISTRICT <span class="text-danger">*</span></label>
                    <select name="district" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($districts as $dist) { echo '<option value="'.e($dist['name']).'">'.e($dist['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">UPAZILA <span class="text-danger">*</span></label>
                    <select name="upazila" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($upazilas as $upz) { echo '<option value="'.e($upz['name']).'">'.e($upz['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">ZONE <span class="text-danger">*</span></label>
                    <select name="area" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($configZones as $cz) { echo '<option value="'.e($cz['name']).'">'.e($cz['name']).'</option>'; } ?>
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
                    <select name="set_mikrotik_prefix" class="form-select form-select-sm">
                        <option value="no" selected>No, I Don't</option>
                        <option value="yes">Yes, Set Prefix</option>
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
                    <input type="file" name="pop_logo" class="form-control form-control-sm">
                </div>
            </div>
        </div>

        {{-- Card 2: Business & Login Information (2 Rows) --}}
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
                        <?php foreach ($tariffs as $t) { echo '<option value="'.e($t['name']).'">'.e($t['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">WANT TO DISABLED CLIENTS? <i class="bi bi-info-circle-fill text-dark"></i></label>
                    <select name="disable_clients" class="form-select form-select-sm">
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
                    <input type="text" name="pop_username" class="form-control form-control-sm" autocomplete="off" required>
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

        {{-- Card 3: POP Menus (Vertical Single-Column Checkboxes matching Screenshot 3) --}}
        <div class="saas-card p-4 mb-4">
            <div class="form-sec-title"><i class="bi bi-list fs-5"></i> POP Menus</div>
            <div class="d-flex flex-column gap-3 small">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="selectAllPopMenus">
                    <label class="form-check-label fw-bold text-muted" for="selectAllPopMenus">SELECT ALL MENUS</label>
                </div>
                <?php
                    $menuList = [
                        'CONFIGURATION',
                        'MIKROTIK CLIENT',
                        'EMPLOYEE',
                        'CLIENT',
                        'BILLING',
                        'MONITORING',
                        'CLIENT SUPPORT',
                        'SMS SERVICE',
                        'REPORT',
                        'FUND HISTORY',
                        'TUTORIALS',
                        'VOICE CALL',
                    ];
                    foreach ($menuList as $idx => $mLabel) {
                        echo '<div class="form-check">';
                        echo '<input class="form-check-input pop-menu-cb" type="checkbox" name="pop_menus[]" value="'.e($mLabel).'" id="pm_'.$idx.'">';
                        echo '<label class="form-check-label fw-semibold text-muted" for="pm_'.$idx.'">'.e($mLabel).'</label>';
                        echo '</div>';
                    }
                ?>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn-pill-navy"><i class="bi bi-chevron-left"></i> Go To List</a>
            <button type="submit" class="btn-pill-navy px-4">Save <i class="bi bi-chevron-right"></i></button>
        </div>
    </form>

<?php elseif ($activeTab === 'pop-list'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3"><a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy"><i class="bi bi-plus-circle-fill text-info"></i> POP</a></div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="pop-card-blue"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-badge fs-1"></i><div><div class="small">Total POPs</div><div class="fs-5 fw-bold">{{ $popStats['total_pops'] }}</div></div></div><div class="pop-card-footer">Total POPs of admin</div></div></div>
            <div class="col-md-4"><div class="pop-card-teal"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-people-fill fs-1"></i><div><div class="small">Total POP Client</div><div class="fs-5 fw-bold">{{ $popStats['total_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total running client of POPs</div></div></div>
            <div class="col-md-4"><div class="pop-card-purple"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-check-fill fs-1"></i><div><div class="small">Online Clients</div><div class="fs-5 fw-bold">{{ $popStats['online_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total exported online client of POPs</div></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead><tr><th>Code</th><th>POP Name</th><th>POP Type</th><th>ContactPerson</th><th>Mobile</th><th>TarifName</th><th>Clients(Running)</th><th>RemainingFund</th><th>ClientEnabled</th><th>FundStart</th><th>IsLocked?</th><th>Action</th></tr></thead>
                <tbody>
                    <?php
                        foreach ($pops as $pop) {
                            $meta = json_decode((string) $pop->notes, true) ?: [];
                            echo '<tr><td class="fw-bold">'.e($pop->code).'</td><td class="fw-semibold">'.e($pop->name).'</td><td><span class="badge bg-info">'.e($meta['pop_type'] ?? 'Prepaid').'</span></td><td>'.e($pop->contact_person ?: '-').'</td><td>'.e($pop->phone ?: '-').'</td><td>'.e($meta['tariff_name'] ?? 'CHAHAT').'</td><td>'.$pop->clients_count.'</td><td>0.00</td>';
                            echo '<td><input class="form-check-input" type="checkbox" checked></td><td><input class="form-check-input" type="checkbox" checked></td><td><input class="form-check-input" type="checkbox"></td>';
                            echo '<td><form action="'.route('pops.destroy', $pop).'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete POP?\')">'.csrf_field().method_field('DELETE').'<button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash"></i></button></form></td></tr>';
                        }
                        if ($pops->isEmpty()) { echo '<tr><td colspan="12" class="py-4 text-muted">No POPs found.</td></tr>'; }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'pop-funding'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3"><button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#givePopFundModal"><i class="bi bi-plus-circle-fill text-info"></i> Give Fund</button></div>
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>ResellerName</th><th>InvoiceNumber</th><th>FundAmount</th><th>Payment</th><th>FundingDate</th><th>GivenBy</th></tr></thead>
            <tbody>
                <?php
                    foreach ($fundHistory as $fh) { echo '<tr><td>'.e($fh['reseller_name']).'</td><td>'.e($fh['invoice_no']).'</td><td class="fw-bold">'.e($fh['fund_amount']).'</td><td>'.e($fh['payment']).'</td><td>'.e($fh['funding_date']).'</td><td>'.e($fh['given_by']).'</td></tr>'; }
                    if (empty($fundHistory)) { echo '<tr><td colspan="6" class="py-4 text-muted">No funding records yet.</td></tr>'; }
                ?>
            </tbody>
        </table>
    </div>
    <div class="modal fade" id="givePopFundModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form action="{{ route('pops.store') }}" method="POST" class="modal-content">@csrf<input type="hidden" name="pop_action" value="give_fund"><div class="modal-header bg-dark text-white"><h6 class="modal-title">Give Fund</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 small"><div class="mb-3"><label class="lbl-upper">SELECT POP *</label><select name="pop_id" class="form-select" required><option value="">Select</option><?php foreach ($allPops as $p) { echo '<option value="'.$p->id.'">'.e($p->name).'</option>'; } ?></select></div><div class="mb-3"><label class="lbl-upper">AMOUNT *</label><input type="number" name="fund_amount" class="form-control" required></div></div><div class="modal-footer"><button type="submit" class="btn-pill-navy">Save</button></div></form></div></div>

<?php elseif ($activeTab === 'pgw-payments'): ?>
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Date</th><th>Receipt</th><th>Client</th><th>Method</th><th>Amount (৳)</th></tr></thead>
            <tbody><?php foreach ($pgwPayments as $pay) { echo '<tr><td>'.e($pay->payment_date).'</td><td>'.e($pay->receipt_number).'</td><td>'.e($pay->client?->name ?? '-').'</td><td>'.e($pay->payment_method).'</td><td class="fw-bold text-success">৳'.number_format((float)$pay->amount, 2).'</td></tr>'; } ?></tbody>
        </table>
    </div>

<?php elseif ($activeTab === 'pgw-settlement'): ?>
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Code</th><th>POP Name</th><th>Collection</th><th>Net Settlement</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($allPops as $p) { echo '<tr><td>'.e($p->code).'</td><td>'.e($p->name).'</td><td>৳0.00</td><td>৳0.00</td><td><span class="badge bg-primary">Settled</span></td></tr>'; } ?></tbody>
        </table>
    </div>

<?php else: ?>
    <div class="saas-card p-3">
        <div class="row g-3">
            <div class="col-md-4"><form action="{{ route('pops.store') }}" method="POST" class="small">@csrf<input type="hidden" name="pop_action" value="save_notice"><div class="mb-2"><label class="lbl-upper">TITLE *</label><input type="text" name="notice_title" class="form-control form-control-sm" required></div><div class="mb-2"><label class="lbl-upper">MESSAGE *</label><textarea name="notice_message" rows="3" class="form-control form-control-sm" required></textarea></div><button type="submit" class="btn-pill-navy w-100 justify-content-center">Publish Notice</button></form></div>
            <div class="col-md-8"><?php foreach ($popNotices as $n) { echo '<div class="border-bottom pb-2 mb-2"><strong>'.e($n['title']).'</strong> <small class="text-muted">('.e($n['date']).')</small><p class="mb-0 small text-muted">'.e($n['message']).'</p></div>'; } ?></div>
        </div>
    </div>
<?php endif; ?>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('selectAllPopMenus')?.addEventListener('change', function () {
        document.querySelectorAll('.pop-menu-cb').forEach(cb => cb.checked = this.checked);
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
