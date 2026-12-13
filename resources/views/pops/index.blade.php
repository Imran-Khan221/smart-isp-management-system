@extends('layouts.app')

@section('title', 'POP Management - Smart ISP')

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
    .form-sec-title { font-size: 15px; font-weight: 600; color: #334155; display: flex; align-items: center; gap: 8px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0; margin-bottom: 16px; }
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
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi {{ $hMeta[4] }} fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">{{ $hMeta[0] }}</h4>
        <span class="text-muted small">{{ $hMeta[1] }}</span>
    </div>
    <x-breadcrumbs :items="[$hMeta[2] => route('pops.index', ['tab' => 'pop-list']), $hMeta[3] => null]" />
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

<?php if ($activeTab === 'pop-package'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" onclick="openAddPopPackageModal()"><i class="bi bi-plus-circle-fill text-info"></i> Package</button>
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
                    <?php
                        $seedJson = json_encode($popPackages);
                        foreach ($popPackages as $pIdx => $pp) {
                            $pName = $pp['name'] ?? '';
                            $pBw = $pp['bandwidth_mb'] ?? 5;
                            $pDet = $pp['details'] ?? '';
                            echo '<tr><td>'.($pIdx + 1).'</td><td class="fw-medium">'.e($pName).'</td><td>'.e($pBw).'</td><td>'.e($pDet).'</td><td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-pop-pkg-btn" data-idx="'.$pIdx.'" data-name="'.e($pName).'" data-bw="'.e($pBw).'" data-details="'.e($pDet).'"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this package?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_pop_package"><input type="hidden" name="delete_pkg_index" value="'.$pIdx.'"><input type="hidden" name="seed_pop_packages" value="'.e($seedJson).'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form>';
                            echo '</td></tr>';
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="popPackageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content border-0 shadow-lg p-2">
                @csrf
                <input type="hidden" name="pop_action" value="save_pop_package">
                <input type="hidden" name="edit_pkg_index" id="editPkgIndexInput" value="">
                <input type="hidden" name="seed_pop_packages" value="{{ json_encode($popPackages) }}">
                <div class="modal-header border-0 pb-1">
                    <h4 class="modal-title fw-normal text-dark" id="popPkgModalTitle">Add Package</h4>
                    <button type="button" class="btn-close text-danger" data-bs-dismiss="modal"></button>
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
                        <div class="col-6"><button type="button" onclick="clearPopPackageForm()" class="btn-modal-red w-100">Clear</button></div>
                        <div class="col-6"><button type="submit" class="btn-modal-blue w-100">Save</button></div>
                    </div>
                    <div class="text-end mt-2"><button type="button" class="btn-modal-red px-4" data-bs-dismiss="modal">Close</button></div>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($activeTab === 'tariff-config'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#tariffConfigModal"><i class="bi bi-plus-circle-fill text-info"></i> Add Tariff</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr>
                        <th>S/N</th><th>Tariff Name</th><th>Assigned POPs</th><th style="min-width: 240px;">Packages</th><th>Servers</th><th style="min-width: 240px;">Profiles</th><th>CreatedOn</th><th>CreatedBy</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        foreach ($tariffs as $tIdx => $t) {
                            echo '<tr><td>'.($tIdx + 1).'</td><td class="fw-bold">'.e($t['name'] ?? '').'</td><td>'.e($t['assigned_pops'] ?? '').'</td>';
                            echo '<td style="white-space: normal; font-size: 11px;">'.e($t['packages_summary'] ?? '').'</td><td>'.e($t['server_name'] ?? 'RE').'</td>';
                            echo '<td style="white-space: normal; font-size: 11px;">'.e($t['profiles_summary'] ?? '').'</td><td>'.e($t['created_on'] ?? '').'</td><td>'.e($t['created_by'] ?? 'admin').'</td>';
                            echo '<td class="text-nowrap"><button type="button" class="btn btn-link p-0 text-success me-2" data-bs-toggle="modal" data-bs-target="#tariffConfigModal"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete tariff?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_tariff"><input type="hidden" name="tariff_index" value="'.$tIdx.'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form></td></tr>';
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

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
                        <label class="lbl-upper">TARIFF TYPE <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="tariff_type" value="Custom" checked><label class="form-check-label">Custom</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="tariff_type" value="Date To Date"><label class="form-check-label">Date To Date</label></div>
                    </div>
                    <div class="mb-3"><label class="lbl-upper">TARIFF NAME *</label><input type="text" name="tariff_name" class="form-control" value="{{ $tariffs[0]['name'] ?? 'CHAHAT' }}" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="lbl-upper">PACKAGE NAME</label>
                            <select id="modalPkgSelect" class="form-select">
                                <option value="">Select</option>
                                <?php foreach ($popPackages as $pp) { echo '<option value="'.e($pp['name']).'" data-rate="200">'.e($pp['name']).'</option>'; } ?>
                            </select>
                        </div>
                        <div class="col-md-2"><label class="lbl-upper">RATE</label><input type="number" id="modalPkgRate" class="form-control" placeholder="200"></div>
                        <div class="col-md-2"><label class="lbl-upper">VALIDITY</label><input type="number" id="modalPkgValidity" class="form-control" value="30"></div>
                        <div class="col-md-2"><label class="lbl-upper">MIN DAYS</label><input type="number" id="modalPkgMinDays" class="form-control" value="1"></div>
                        <div class="col-md-2 d-flex align-items-end"><button type="button" onclick="addTariffPackageRow()" class="btn btn-success w-100">Add Package</button></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-pop-navy mb-0">
                            <thead><tr><th>Sr.</th><th>Package</th><th>Server</th><th>Protocol</th><th>Profile</th><th>Rate</th><th>Validity</th><th>Min Days</th><th>Action</th></tr></thead>
                            <tbody id="tariffItemsBody">
                                <?php
                                    foreach ($tariffs[0]['items'] ?? [] as $idx => $it) {
                                        echo '<tr><td>'.($idx + 1).'</td><td><input type="hidden" name="pkg_names[]" value="'.e($it['package']).'">'.e($it['package']).'</td><td>RE</td><td>PPPOE</td><td>'.e($it['profile']).'</td><td><input type="hidden" name="pkg_rates[]" value="'.e($it['rate']).'">'.e($it['rate']).'</td><td><input type="hidden" name="pkg_validities[]" value="30">30</td><td><input type="hidden" name="pkg_min_days[]" value="1">1</td><td><button type="button" class="btn btn-link p-0 text-danger" onclick="this.closest(\'tr\').remove()"><i class="bi bi-trash-fill"></i></button></td></tr>';
                                    }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-danger px-4 rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-5 rounded-pill">Update</button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($activeTab === 'add-pop'): ?>
    <form action="{{ route('pops.store') }}" method="POST">
        @csrf
        <div class="saas-card p-4 mb-3">
            <div class="form-sec-title"><i class="bi bi-person-circle"></i> Personal Information</div>
            <div class="row g-3 small">
                <div class="col-md-3"><label class="lbl-upper">CONTACT PERSON NAME *</label><input type="text" name="contact_person" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="lbl-upper">EMAIL ADDRESS *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="lbl-upper">MOBILE NO. *</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="lbl-upper">PHONE NO.</label><input type="text" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="lbl-upper">NATIONAL ID</label><input type="text" class="form-control form-control-sm"></div>
                <div class="col-md-3">
                    <label class="lbl-upper">DISTRICT *</label>
                    <select name="district" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($districts as $dist) { echo '<option value="'.e($dist['name']).'">'.e($dist['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="lbl-upper">UPAZILA *</label>
                    <select name="upazila" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($upazilas as $upz) { echo '<option value="'.e($upz['name']).'">'.e($upz['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="lbl-upper">ZONE *</label><input type="text" name="area" class="form-control form-control-sm" value="Mirpur" required></div>
                <div class="col-md-3"><label class="lbl-upper">POP CODE *</label><input type="text" name="code" class="form-control form-control-sm bg-light fw-bold" value="{{ $nextPopCode }}" readonly required></div>
                <div class="col-md-3"><label class="lbl-upper">POP PREFIX *</label><input type="text" name="pop_prefix" class="form-control form-control-sm" placeholder="Ex: AB1" required></div>
                <div class="col-md-3"><label class="lbl-upper">SET PREFIX IN MIKROTIK?</label><select class="form-select form-select-sm"><option>No, I Don't</option><option>Yes</option></select></div>
                <div class="col-md-3"><label class="lbl-upper">POP TYPE *</label><select name="pop_type" class="form-select form-select-sm"><option value="Prepaid">Prepaid</option><option value="Postpaid">Postpaid</option></select></div>
                <div class="col-md-3"><label class="lbl-upper">MIN RECHARGEABLE AMOUNT *</label><input type="number" name="min_recharge" class="form-control form-control-sm" value="5" required></div>
                <div class="col-md-6"><label class="lbl-upper">ADDRESS *</label><input type="text" name="address" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="lbl-upper">POP LOGO</label><input type="file" class="form-control form-control-sm"></div>
            </div>
        </div>

        <div class="saas-card p-4 mb-3">
            <div class="form-sec-title"><i class="bi bi-briefcase-fill"></i> Business &amp; Login Information</div>
            <div class="row g-3 small">
                <div class="col-md-3"><label class="lbl-upper">POP / BUSINESS NAME *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-3">
                    <label class="lbl-upper">TARIFF NAME *</label>
                    <select name="tariff_name" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        <?php foreach ($tariffs as $t) { echo '<option value="'.e($t['name']).'">'.e($t['name']).'</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="lbl-upper">WANT TO DISABLED CLIENTS?</label><select class="form-select form-select-sm"><option>Yes, I Want</option><option>No</option></select></div>
                <div class="col-md-3"><label class="lbl-upper">MINIMUM BALANCE</label><input type="number" name="min_balance" class="form-control form-control-sm bg-light" value="0" readonly></div>
                <div class="col-md-4"><label class="lbl-upper">USER NAME *</label><input type="text" name="pop_username" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="lbl-upper">PASSWORD *</label><input type="password" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="lbl-upper">CONFIRM PASSWORD *</label><input type="password" class="form-control form-control-sm" required></div>
            </div>
        </div>

        <div class="saas-card p-4 mb-3">
            <div class="form-sec-title"><i class="bi bi-list"></i> POP Menus</div>
            <div class="row g-2 small">
                <div class="col-12 mb-2"><div class="form-check"><input class="form-check-input" type="checkbox" id="selectAllPopMenus"><label class="form-check-label fw-bold" for="selectAllPopMenus">SELECT ALL MENUS</label></div></div>
                <?php
                    foreach (['CONFIGURATION','MIKROTIK CLIENT','EMPLOYEE','CLIENT','BILLING','MONITORING','CLIENT SUPPORT','SMS SERVICE','REPORT','FUND HISTORY','TUTORIALS','VOICE CALL'] as $idx => $m) {
                        echo '<div class="col-md-3"><div class="form-check"><input class="form-check-input pop-menu-cb" type="checkbox" name="pop_menus[]" value="'.$m.'" id="pm_'.$idx.'"><label class="form-check-label" for="pm_'.$idx.'">'.$m.'</label></div></div>';
                    }
                ?>
            </div>
        </div>

        <div class="d-flex justify-content-between mb-4">
            <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="btn-pill-navy"><i class="bi bi-chevron-left"></i> Go To List</a>
            <button type="submit" class="btn-pill-navy px-4">Save <i class="bi bi-chevron-right"></i></button>
        </div>
    </form>

<?php elseif ($activeTab === 'pop-list'): ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy"><i class="bi bi-plus-circle-fill text-info"></i> POP</a>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="pop-card-blue"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-badge fs-1"></i><div><div class="small">Total POPs</div><div class="fs-5 fw-bold">{{ $popStats['total_pops'] }}</div></div></div><div class="pop-card-footer">Total POPs of admin</div></div></div>
            <div class="col-md-4"><div class="pop-card-teal"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-people-fill fs-1"></i><div><div class="small">Total POP Client</div><div class="fs-5 fw-bold">{{ $popStats['total_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total running client of POPs</div></div></div>
            <div class="col-md-4"><div class="pop-card-purple"><div class="p-3 d-flex align-items-center gap-3"><i class="bi bi-person-check-fill fs-1"></i><div><div class="small">Online Clients</div><div class="fs-5 fw-bold">{{ $popStats['online_pop_clients'] }}</div></div></div><div class="pop-card-footer">Total exported online client of POPs</div></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr><th>Code</th><th>POP Name</th><th>POP Type</th><th>ContactPerson</th><th>Mobile</th><th>TarifName</th><th>Clients(Running)</th><th>RemainingFund</th><th>ClientEnabled</th><th>FundStart</th><th>IsLocked?</th><th>Action</th></tr>
                </thead>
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
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div class="d-flex gap-2">
                <button type="button" class="btn-pill-navy">MACReseller Fund</button>
                <button type="button" class="btn-pill-outline-navy">MACReseller Fund History</button>
            </div>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn-pill-navy">Download PDF</button>
                <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#givePopFundModal"><i class="bi bi-plus-circle-fill text-info"></i> Give Fund</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-pop-navy mb-0">
                <thead>
                    <tr><th>ResellerName</th><th>InvoiceNumber</th><th>FundAmount</th><th>Payment</th><th>DueAmount</th><th>FundingDate</th><th>FundGivenBy</th><th>ReceivedBy</th><th>Trans.Status</th></tr>
                </thead>
                <tbody>
                    <?php
                        foreach ($fundHistory as $fh) {
                            echo '<tr><td class="fw-semibold">'.e($fh['reseller_name']).'</td><td>'.e($fh['invoice_no']).'</td><td class="fw-bold">'.e($fh['fund_amount']).'</td><td>'.e($fh['payment']).'</td><td>0</td><td>'.e($fh['funding_date']).'</td><td>'.e($fh['given_by']).'</td><td>'.e($fh['received_by']).'</td><td><span class="badge bg-success">Paid</span></td></tr>';
                        }
                        if (empty($fundHistory)) { echo '<tr><td colspan="9" class="py-4 text-muted">No funding records yet. Click <strong>+ Give Fund</strong>.</td></tr>'; }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="givePopFundModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('pops.store') }}" method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="pop_action" value="give_fund">
                <div class="modal-header bg-dark text-white"><h6 class="modal-title fw-bold">Give Fund to POP</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <div class="modal-body p-4 small">
                    <div class="mb-3"><label class="lbl-upper">SELECT POP *</label><select name="pop_id" class="form-select" required><option value="">Select</option><?php foreach ($allPops as $p) { echo '<option value="'.$p->id.'">'.e($p->name).'</option>'; } ?></select></div>
                    <div class="mb-3"><label class="lbl-upper">FUND AMOUNT (৳) *</label><input type="number" step="0.01" name="fund_amount" class="form-control" required></div>
                    <div class="mb-2"><label class="lbl-upper">PAYMENT METHOD</label><select name="payment_by" class="form-select"><option>SSLCommerz</option><option>bKash</option><option>Cash</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-pill-navy">Credit Fund</button></div>
            </form>
        </div>
    </div>

<?php elseif ($activeTab === 'pgw-payments'): ?>
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Date</th><th>Receipt</th><th>Client</th><th>Method</th><th>Amount (৳)</th></tr></thead>
            <tbody>
                <?php
                    foreach ($pgwPayments as $pay) { echo '<tr><td>'.e($pay->payment_date).'</td><td>'.e($pay->receipt_number).'</td><td>'.e($pay->client?->name ?? '-').'</td><td>'.e($pay->payment_method).'</td><td class="fw-bold text-success">৳'.number_format((float)$pay->amount, 2).'</td></tr>'; }
                    if ($pgwPayments->isEmpty()) { echo '<tr><td colspan="5" class="py-4 text-muted">No PGW payments found.</td></tr>'; }
                ?>
            </tbody>
        </table>
    </div>

<?php elseif ($activeTab === 'pgw-settlement'): ?>
    <div class="saas-card p-3">
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Code</th><th>POP Name</th><th>Collection</th><th>Net Settlement</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($allPops as $p) { echo '<tr><td>'.e($p->code).'</td><td>'.e($p->name).'</td><td>৳0.00</td><td>৳0.00</td><td><span class="badge bg-primary">Settled</span></td></tr>'; } ?>
            </tbody>
        </table>
    </div>

<?php elseif ($activeTab === 'pop-notice'): ?>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="saas-card p-3">
                <form action="{{ route('pops.store') }}" method="POST" class="small">
                    @csrf
                    <input type="hidden" name="pop_action" value="save_notice">
                    <div class="mb-2"><label class="lbl-upper">TITLE *</label><input type="text" name="notice_title" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="lbl-upper">MESSAGE *</label><textarea name="notice_message" rows="3" class="form-control form-control-sm" required></textarea></div>
                    <button type="submit" class="btn-pill-navy w-100 justify-content-center">Publish Notice</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="saas-card p-3">
                <?php foreach ($popNotices as $n) { echo '<div class="border-bottom pb-2 mb-2"><strong>'.e($n['title']).'</strong> <small class="text-muted">('.e($n['date']).')</small><p class="mb-0 small text-muted">'.e($n['message']).'</p></div>'; } ?>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between mb-3"><h6 class="fw-bold mb-0">{{ $activeTab === 'sub-zone' ? 'Sub Zone List' : 'Zone List' }}</h6><a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="btn-pill-navy">+ Add New</a></div>
        <table class="table table-bordered table-pop-navy mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Area</th><th>Capacity</th><th>Clients</th><th>Action</th></tr></thead>
            <tbody>
                <?php
                    foreach ($pops as $pop) {
                        echo '<tr><td>'.e($pop->code).'</td><td>'.e($pop->name).'</td><td>'.e($pop->area).'</td><td>'.$pop->capacity_gbps.' Gbps</td><td>'.$pop->clients_count.'</td>';
                        echo '<td><form action="'.route('pops.destroy', $pop).'" method="POST" class="d-inline">'.csrf_field().method_field('DELETE').'<button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash"></i></button></form></td></tr>';
                    }
                ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('selectAllPopMenus')?.addEventListener('change', function () {
        document.querySelectorAll('.pop-menu-cb').forEach(cb => cb.checked = this.checked);
    });
    document.querySelectorAll('.edit-pop-pkg-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('popPkgModalTitle').textContent = 'Edit Package';
            document.getElementById('editPkgIndexInput').value = this.dataset.idx;
            document.getElementById('popPkgNameInput').value = this.dataset.name;
            document.getElementById('popPkgBwInput').value = this.dataset.bw;
            document.getElementById('popPkgDetailsInput').value = this.dataset.details;
            new bootstrap.Modal(document.getElementById('popPackageModal')).show();
        });
    });
    document.getElementById('popPkgSearch')?.addEventListener('keyup', function () {
        const term = this.value.toLowerCase().trim();
        document.querySelectorAll('#popPkgTable tbody tr').forEach(r => { if (r.cells.length > 1) r.style.display = r.textContent.toLowerCase().includes(term) ? '' : 'none'; });
    });
});
function openAddPopPackageModal() {
    document.getElementById('popPkgModalTitle').textContent = 'Add Package';
    document.getElementById('editPkgIndexInput').value = '';
    clearPopPackageForm();
    new bootstrap.Modal(document.getElementById('popPackageModal')).show();
}
function clearPopPackageForm() {
    document.getElementById('popPkgNameInput').value = '';
    document.getElementById('popPkgBwInput').value = '';
    document.getElementById('popPkgDetailsInput').value = '';
}
function addTariffPackageRow() {
    const pkgSel = document.getElementById('modalPkgSelect');
    const rateVal = document.getElementById('modalPkgRate')?.value || '200';
    const valDays = document.getElementById('modalPkgValidity')?.value || '30';
    const minDays = document.getElementById('modalPkgMinDays')?.value || '1';
    const tbody = document.getElementById('tariffItemsBody');
    if (!pkgSel || !pkgSel.value || !tbody) return;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${tbody.rows.length + 1}</td><td><input type="hidden" name="pkg_names[]" value="${pkgSel.value}">${pkgSel.value}</td><td>RE</td><td>PPPOE</td><td>${pkgSel.value.split(' ')[0]}-${rateVal}tk</td><td><input type="hidden" name="pkg_rates[]" value="${rateVal}">${rateVal}</td><td><input type="hidden" name="pkg_validities[]" value="${valDays}">${valDays}</td><td><input type="hidden" name="pkg_min_days[]" value="${minDays}">${minDays}</td><td><button type="button" class="btn btn-link p-0 text-danger" onclick="this.closest('tr').remove()"><i class="bi bi-trash-fill"></i></button></td>`;
    tbody.appendChild(tr);
}
</script>
@endpush
