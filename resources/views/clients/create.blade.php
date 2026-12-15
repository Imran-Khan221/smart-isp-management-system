@extends('layouts.app')

@section('title', 'Add New Client - Smart ISP')

@push('styles')
<style>
    .section-banner-navy {
        background-color: #16324f;
        color: #ffffff;
        padding: 10px 16px;
        border-radius: 4px 4px 0 0;
    }
    .section-banner-navy .title {
        font-size: 13.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .section-banner-navy .subtitle {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.85);
    }
    .form-pill-input,
    .form-pill-select {
        border-radius: 20px !important;
        padding: 7px 15px !important;
        font-size: 13px !important;
        border: 1px solid #cbd5e1 !important;
    }
    .form-pill-input[readonly] {
        background-color: #e9ecef !important;
        cursor: not-allowed;
    }
    .field-label-upper {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .badge-mini-plus {
        background-color: #16324f;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 4px;
        text-decoration: none;
    }
    .badge-mini-plus:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .month-picker-wrapper {
        position: relative;
    }
    .month-picker-popup {
        position: absolute;
        bottom: 108%;
        left: 0;
        width: 245px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        padding: 12px;
        z-index: 1060;
        display: none;
    }
    .month-picker-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 700;
        font-size: 14px;
        padding-bottom: 10px;
        color: #1e293b;
    }
    .month-picker-nav {
        background: none;
        border: none;
        font-size: 15px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        padding: 2px 8px;
    }
    .month-picker-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }
    .month-cell {
        text-align: center;
        padding: 8px 4px;
        font-size: 13px;
        border-radius: 4px;
        cursor: pointer;
        color: #1e293b;
    }
    .month-cell:hover {
        background-color: #f1f5f9;
    }
    .month-cell.selected {
        background-color: #0d9488;
        color: #ffffff;
        font-weight: 700;
    }
</style>
@endpush

@section('content')
@php
    $districtList = (isset($districts) && is_array($districts)) ? $districts : [];
    $upazilaList = (isset($upazilas) && is_array($upazilas)) ? $upazilas : [];
    $serverList = isset($servers) ? $servers : collect();
    $popList = isset($pops) ? $pops : collect();
    $packageList = isset($packages) ? $packages : collect();
    $profileList = (isset($mikrotikProfiles) && is_array($mikrotikProfiles)) ? $mikrotikProfiles : [];
    $profilesByServer = (isset($serverProfilesById) && is_array($serverProfilesById)) ? $serverProfilesById : [];
    $prefillData = (isset($prefill) && is_array($prefill)) ? $prefill : [];

    if (isset($employees) && method_exists($employees, 'isNotEmpty') && $employees->isNotEmpty()) {
        $employeeList = $employees;
    } elseif (isset($technicians)) {
        $employeeList = $technicians;
    } else {
        $employeeList = collect();
    }

    if (isset($zones) && is_array($zones) && count($zones) > 0) {
        $zoneBase = $zones;
    } else {
        $zoneBase = $popList->pluck('name')->filter()->unique()->values()->all();
    }

    $defaultZones = ['Mirpur-1', 'Mirpur-2', 'Mirpur-10', 'Mirpur-11', 'Mirpur-12', 'Kallyanpur', 'Uttara', 'Banani', 'Gulshan', 'Dhanmondi', 'Mohammadpur', 'Tejgaon'];
    $zoneList = array_values(array_unique(array_merge($zoneBase, $defaultZones)));
    $defaultSubZones = ['Block-A', 'Block-B', 'Block-C', 'Block-D', 'Section-1', 'Section-2', 'Section-6', 'Section-7', 'Road-01', 'Road-05', 'Main Road'];

    $autoCode = (isset($nextCustomerId) && $nextCustomerId !== '') ? $nextCustomerId : '1';
    $prefillZone = isset($prefillData['zone']) ? $prefillData['zone'] : '';
    $prefillPackageId = isset($prefillData['package_id']) ? $prefillData['package_id'] : '';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-person-plus-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Add New Client</h4>
        <span class="text-muted small">Auto Code (#{{ $autoCode }}) &amp; Auto-Sync PPPoE to Server</span>
    </div>
    <x-breadcrumbs :items="['Client' => route('clients.index'), 'Add New' => null]" />
</div>

<form action="{{ route('clients.store') }}" method="POST">
    @csrf
    <input type="hidden" name="customer_id" value="{{ $autoCode }}">

    {{-- SECTION 1: Personal & Contact Information --}}
    <div class="saas-card mb-4">
        <div class="section-banner-navy">
            <div class="title"><i class="bi bi-person-badge-fill"></i> Personal &amp; Contact Information</div>
            <div class="subtitle">Auto Client Code starts from 1 (#{{ $autoCode }}) &bull; Fill Up Required(<span class="text-danger fw-bold">*</span>) Field Data</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-2">
                <label class="field-label-upper">C.CODE (AUTO)</label>
                <input type="text" class="form-control form-pill-input fw-bold" value="{{ $autoCode }}" readonly>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">CUSTOMER NAME <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control form-pill-input" placeholder="Full Name" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">MOBILE NUMBER</label>
                <input type="text" name="phone" class="form-control form-pill-input" placeholder="017XXXXXXXX" value="{{ old('phone') }}">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">EMAIL ADDRESS</label>
                <input type="email" name="email" class="form-control form-pill-input" placeholder="client@example.com" value="{{ old('email') }}">
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">NATIONAL ID (NID)</label>
                <input type="text" name="nid_number" class="form-control form-pill-input" placeholder="NID Number" value="{{ old('nid_number') }}">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    DISTRICT
                    <a href="{{ route('system.settings', ['tab' => 'district']) }}" target="_blank" class="badge-mini-plus">+ DISTRICT</a>
                </label>
                <select id="districtSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    <?php foreach ($districtList as $dist) {
                        $dName = strtoupper($dist['name'] ?? '');
                        $sel = ($dName === 'DHAKA') ? ' selected' : '';
                        echo '<option value="'.e($dName).'"'.$sel.'>'.e($dName).'</option>';
                    } ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    UPAZILA / AREA
                    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" target="_blank" class="badge-mini-plus">+ UPAZILA</a>
                </label>
                <select name="area" id="upazilaSelect" class="form-select form-pill-select">
                    <option value="">Select Area</option>
                    <?php foreach ($upazilaList as $upz) {
                        $uName = $upz['name'] ?? '';
                        $uDist = strtoupper($upz['code'] ?? 'DHAKA');
                        $sel = (old('area') === $uName) ? ' selected' : '';
                        echo '<option value="'.e($uName).'" data-district="'.e($uDist).'"'.$sel.'>'.e($uName).'</option>';
                    } ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">FULL ADDRESS</label>
                <input type="text" name="address" class="form-control form-pill-input" placeholder="House, Road, Block" value="{{ old('address') }}">
            </div>
        </div>
    </div>

    {{-- SECTION 2: Network & Product Information --}}
    <div class="saas-card mb-4">
        <div class="section-banner-navy">
            <div class="title"><i class="bi bi-wifi"></i> Network &amp; Product Information</div>
            <div class="subtitle">Select Server &amp; PPPoE to Auto-Sync Connection Line to Selected Server</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-4">
                <label class="field-label-upper">SERVER (AUTO PPPoE SYNC) <span class="text-danger">*</span></label>
                <select name="server_id" id="serverSelect" class="form-select form-pill-select" required>
                    <option value="">Select Server</option>
                    <?php
                        $preselectServerId = old('server_id') ?: ($serverList->count() === 1 ? $serverList->first()->id : '');
                        foreach ($serverList as $srv) {
                            $sel = ((string) $preselectServerId === (string) $srv->id) ? ' selected' : '';
                            echo '<option value="'.$srv->id.'"'.$sel.'>'.e($srv->name).' ('.e($srv->host).')</option>';
                        }
                    ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">PROTOCOL TYPE <span class="text-danger">*</span></label>
                <select name="protocol" id="protocolTypeSelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    <option value="PPPoE" @selected(old('protocol', 'PPPoE') === 'PPPoE')>PPPoE</option>
                    <option value="Static IP" @selected(old('protocol') === 'Static IP')>Static IP</option>
                    <option value="Hotspot" @selected(old('protocol') === 'Hotspot')>Hotspot</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">
                    ZONE <span class="text-danger">*</span>
                    <a href="{{ route('pops.index') }}" target="_blank" class="badge-mini-plus">+ ZONE</a>
                </label>
                <select name="zone" id="zoneSelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    <?php foreach ($zoneList as $zoneName) {
                        $sel = (old('zone', $prefillZone) === $zoneName) ? ' selected' : '';
                        echo '<option value="'.e($zoneName).'"'.$sel.'>'.e($zoneName).'</option>';
                    } ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="field-label-upper">
                    SUB ZONE
                    <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" target="_blank" class="badge-mini-plus">+ SUB ZONE</a>
                </label>
                <select name="sub_zone" id="subZoneSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    <?php foreach ($popList as $pop) {
                        $sel = (old('sub_zone') === $pop->name) ? ' selected' : '';
                        $areaText = !empty($pop->area) ? ' ('.e($pop->area).')' : '';
                        echo '<option value="'.e($pop->name).'" data-zone-name="'.e($pop->name).'"'.$sel.'>'.e($pop->name).$areaText.'</option>';
                    } ?>
                    <?php foreach ($defaultSubZones as $subZone) {
                        $sel = (old('sub_zone') === $subZone) ? ' selected' : '';
                        echo '<option value="'.e($subZone).'"'.$sel.'>'.e($subZone).'</option>';
                    } ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="field-label-upper">
                    BOX
                    <a href="{{ route('pops.diagram') }}" target="_blank" class="badge-mini-plus">+ BOX</a>
                </label>
                <select name="box" class="form-select form-pill-select">
                    <option value="">Select</option>
                    <option value="TJ-Box-01" @selected(old('box') === 'TJ-Box-01')>TJ-Box-01</option>
                    <option value="TJ-Box-02" @selected(old('box') === 'TJ-Box-02')>TJ-Box-02</option>
                    <option value="TJ-Box-03" @selected(old('box') === 'TJ-Box-03')>TJ-Box-03</option>
                    <option value="Splitter-Box-02" @selected(old('box') === 'Splitter-Box-02')>Splitter-Box-02</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">CONNECTION TYPE <span class="text-danger">*</span></label>
                <select name="connection_type" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    <option value="Optical Fiber" @selected(old('connection_type', 'Optical Fiber') === 'Optical Fiber')>Optical Fiber</option>
                    <option value="UTP Cable" @selected(old('connection_type') === 'UTP Cable')>UTP Cable</option>
                    <option value="Wireless" @selected(old('connection_type') === 'Wireless')>Wireless</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">CABLE REQUIREMENT IN METRE</label>
                <input type="text" class="form-control form-pill-input" placeholder="Example: 100">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">FIBER CODE</label>
                <input type="text" class="form-control form-pill-input" placeholder="Example: 121">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">NUMBER OF CORE</label>
                <input type="text" class="form-control form-pill-input" placeholder="Example: 2">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">CORE COLOR</label>
                <input type="text" class="form-control form-pill-input" placeholder="Example: Red">
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">DEVICE</label>
                <select class="form-select form-pill-select">
                    <option value="">Select</option>
                    <option value="ONU">EPON / GPON ONU</option>
                    <option value="Router">WiFi Router</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">DEVICE MAC/SERIAL NO</label>
                <input type="text" class="form-control form-pill-input" placeholder="MAC or Serial">
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">VENDOR</label>
                <select class="form-select form-pill-select">
                    <option value="">Select</option>
                    <option value="Huawei">Huawei</option>
                    <option value="BDCOM">BDCOM</option>
                    <option value="TP-Link">TP-Link</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">PURCHASE DATE</label>
                <input type="date" class="form-control form-pill-input" placeholder="DD/MM/YYYY">
            </div>
        </div>
    </div>

    {{-- SECTION 3: Service Information --}}
    <div class="saas-card mb-4">
        <div class="section-banner-navy">
            <div class="title"><i class="bi bi-hdd-network-fill"></i> Service Information</div>
            <div class="subtitle">Fill Up All Required(<span class="text-danger fw-bold">*</span>) Field Data</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-3">
                <label class="field-label-upper">
                    PACKAGE <span class="text-danger">*</span>
                    <a href="{{ route('packages.index') }}" target="_blank" class="badge-mini-plus">+ PACKAGE</a>
                </label>
                <select name="package_id" id="packageSelect" class="form-select form-pill-select" required>
                    <option value="" data-price="" data-profile="">Select</option>
                    <?php foreach ($packageList as $pkg) {
                        $sel = (old('package_id', $prefillPackageId) == $pkg->id) ? ' selected' : '';
                        $pkgProfile = $pkg->getAttribute('effective_mikrotik_profile') ?? ($pkg->mikrotik_profile ?: $pkg->name);
                        echo '<option value="'.$pkg->id.'" data-price="'.$pkg->monthly_price.'" data-profile="'.e($pkgProfile).'"'.$sel.'>'.e($pkg->name).' (৳'.number_format((float) $pkg->monthly_price, 0).')</option>';
                    } ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">PROFILE (SERVER PPP)</label>
                <select name="mikrotik_profile" id="profileSelect" class="form-select form-pill-select">
                    <option value="">Auto from Package</option>
                    <?php foreach ($profileList as $prof) {
                        $sel = (old('mikrotik_profile') === $prof) ? ' selected' : '';
                        echo '<option value="'.e($prof).'"'.$sel.'>'.e($prof).'</option>';
                    } ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">
                    CLIENT TYPE <span class="text-danger">*</span>
                    <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" target="_blank" class="badge-mini-plus">+ CLIENT TYPE</a>
                </label>
                <select class="form-select form-pill-select">
                    <option value="">Select</option>
                    <option value="Home" selected>Home</option>
                    <option value="Corporate">Corporate</option>
                    <option value="VIP">VIP / Free</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">BILLING STATUS <span class="text-danger">*</span></label>
                <select id="billingStatusSelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="personal">Personal</option>
                    <option value="free">Free</option>
                    <option value="left">Left</option>
                </select>
                <input type="hidden" name="status" id="realClientStatusInput" value="active">
            </div>

            <div class="col-md-2">
                <label class="field-label-upper">PPPoE USERNAME/IP <span class="text-danger">*</span></label>
                <input type="text" name="pppoe_username" class="form-control form-pill-input" placeholder="PPPoE ID" value="{{ old('pppoe_username') }}" required>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">REMOTEADDRESS</label>
                <input type="text" name="remote_address" class="form-control form-pill-input" placeholder="Optional IP" value="{{ old('remote_address') }}">
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">PASSWORD <span class="text-danger">*</span></label>
                <input type="text" name="pppoe_password" class="form-control form-pill-input" placeholder="Enter Password" value="{{ old('pppoe_password', '') }}" required>
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">JOINING DATE (NO RELATION IN BILLING) <span class="text-danger">*</span></label>
                <input type="date" name="installation_date" class="form-control form-pill-input" placeholder="DD/MM/YYYY" value="{{ old('installation_date', now()->toDateString()) }}">
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">MONTHLY BILL <span class="text-danger">*</span></label>
                <div class="d-flex align-items-center gap-2">
                    <input type="number" step="0.01" min="0" name="monthly_fee" id="monthlyFeeInput" class="form-control form-pill-input fw-bold" placeholder="Provide client monthly bill amount." value="{{ old('monthly_fee') }}" readonly required>
                    <button type="button" id="toggleEditBillBtn" class="btn btn-link p-0 text-dark" title="Click to edit/adjust Monthly Bill">
                        <i class="bi bi-pencil-square fs-5"></i>
                    </button>
                </div>
            </div>

            <div class="col-md-2 month-picker-wrapper">
                <label class="field-label-upper">BILLING START MONTH <span class="text-danger">*</span> <i class="bi bi-info-circle-fill text-dark"></i></label>
                <input type="text" id="billingStartMonthInput" class="form-control form-pill-input bg-light" value="{{ now()->format('m/Y') }}" readonly style="cursor: pointer !important;">

                <div class="month-picker-popup" id="monthPickerPopup">
                    <div class="month-picker-header">
                        <button type="button" class="month-picker-nav" id="prevYearBtn">&laquo;</button>
                        <span id="pickerYearDisplay">{{ now()->year }}</span>
                        <button type="button" class="month-picker-nav" id="nextYearBtn">&raquo;</button>
                    </div>
                    <div class="month-picker-grid" id="monthPickerGrid">
                        <?php
                            $mNames = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
                            $curM = now()->format('m');
                            foreach ($mNames as $mNum => $mLabel) {
                                $cls = ($curM === $mNum) ? 'month-cell selected' : 'month-cell';
                                echo '<div class="'.$cls.'" data-month="'.$mNum.'">'.$mLabel.'</div>';
                            }
                        ?>
                    </div>
                </div>
            </div>

            <div class="col-md-2">
                <label class="field-label-upper">EXPIRE DATE <span class="text-danger">*</span></label>
                <select id="expireDaySelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    <?php for ($d = 1; $d <= 31; $d++) {
                        $dayPad = str_pad((string) $d, 2, '0', STR_PAD_LEFT);
                        $sel = ($d === 10) ? ' selected' : '';
                        echo '<option value="'.$dayPad.'"'.$sel.'>'.$d.'</option>';
                    } ?>
                </select>
                <input type="hidden" name="subscription_start_date" id="expireDateHidden" value="{{ now()->format('Y-m') }}-10">
            </div>

            <div class="col-md-2">
                <label class="field-label-upper">REFERENCE BY</label>
                <input type="text" name="notes" class="form-control form-pill-input" placeholder="Reference" value="{{ old('notes') }}">
            </div>
            <div class="col-md-2">
                <label class="field-label-upper text-warning"><i class="bi bi-award-fill"></i> IS VIP CLIENT?</label>
                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="is_waiver" value="1" id="isWaiverCheck" @checked(old('is_waiver'))>
                    <label class="form-check-label fw-semibold" for="isWaiverCheck">Click to Set</label>
                </div>
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">CONNECTED BY: <i class="bi bi-eye-fill"></i></label>
                <select class="form-select form-pill-select">
                    <option value="">Select Employee</option>
                    <?php foreach ($employeeList as $emp) {
                        echo '<option value="'.$emp->id.'">'.e($emp->name).'</option>';
                    } ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">ASSIGN TO <i class="bi bi-eye-fill"></i></label>
                <select name="assigned_technician_id" id="assignToEmployeeSelect" class="form-select form-pill-select">
                    <option value="">Select Employee (Optional)</option>
                    <?php foreach ($employeeList as $emp) {
                        $desig = (isset($emp->designation) && $emp->designation) ? ' ('.e($emp->designation).')' : '';
                        $sel = (old('assigned_technician_id') == $emp->id) ? ' selected' : '';
                        echo '<option value="'.$emp->id.'"'.$sel.'>'.e($emp->name).$desig.'</option>';
                    } ?>
                </select>
            </div>

            <input type="hidden" name="create_portal_account" value="1">
        </div>

        <div class="px-4 pb-4 d-flex justify-content-end gap-2">
            <a href="{{ route('clients.index') }}" class="btn btn-danger rounded-pill px-4">Cancel</a>
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold" style="background-color: #16324f; border: none;">
                <i class="bi bi-check-circle me-1"></i> Save &amp; Sync Client
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const serverProfilesMap = @json($profilesByServer);
    const initialProfiles = @json($profileList);
    const oldProfile = @json(old('mikrotik_profile', ''));

    const serverSelect = document.getElementById('serverSelect');
    const profileSelect = document.getElementById('profileSelect');
    const packageSelect = document.getElementById('packageSelect');
    const monthlyFeeInput = document.getElementById('monthlyFeeInput');
    const toggleEditBillBtn = document.getElementById('toggleEditBillBtn');

    function populateProfileDropdown(profiles, keepValue) {
        if (!profileSelect) return;
        const currentVal = keepValue || profileSelect.value || '';
        profileSelect.innerHTML = '<option value="">Select Profile</option>';

        (Array.isArray(profiles) ? profiles : []).forEach(function (prof) {
            if (!prof) return;
            const opt = new Option(prof, prof, false, prof === currentVal);
            profileSelect.add(opt);
        });
    }

    function loadProfilesForServer(serverId, keepValue) {
        if (!serverId) {
            populateProfileDropdown(initialProfiles, keepValue);
            return;
        }
        if (Object.prototype.hasOwnProperty.call(serverProfilesMap, serverId)) {
            populateProfileDropdown(serverProfilesMap[serverId], keepValue);
        }
        fetch('/clients/servers/' + encodeURIComponent(serverId) + '/profiles', {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function (res) { return res.ok ? res.json() : null; })
        .then(function (data) {
            if (data && Array.isArray(data.profiles) && data.profiles.length > 0) {
                populateProfileDropdown(data.profiles, keepValue);
            }
        })
        .catch(function () {});
    }

    serverSelect?.addEventListener('change', function () {
        loadProfilesForServer(this.value, '');
    });

    if (serverSelect && serverSelect.value) {
        loadProfilesForServer(serverSelect.value, oldProfile);
    } else {
        populateProfileDropdown(initialProfiles, oldProfile);
    }

    function syncPackagePriceOnly() {
        if (!packageSelect) return;
        const opt = packageSelect.options[packageSelect.selectedIndex];
        const price = opt?.dataset?.price;
        const pkgProfile = opt?.dataset?.profile;

        if (price !== undefined && price !== '' && monthlyFeeInput) {
            monthlyFeeInput.value = price;
        }
        if (pkgProfile && profileSelect) {
            let matchOpt = Array.from(profileSelect.options).find(o => o.value === pkgProfile);
            if (!matchOpt) {
                matchOpt = new Option(pkgProfile, pkgProfile, false, true);
                profileSelect.add(matchOpt);
            }
            profileSelect.value = pkgProfile;
        }
        if (monthlyFeeInput) {
            monthlyFeeInput.readOnly = true;
        }
    }

    packageSelect?.addEventListener('change', syncPackagePriceOnly);
    syncPackagePriceOnly();

    toggleEditBillBtn?.addEventListener('click', function () {
        if (!monthlyFeeInput) return;
        monthlyFeeInput.readOnly = !monthlyFeeInput.readOnly;
        if (!monthlyFeeInput.readOnly) {
            monthlyFeeInput.style.cursor = 'text';
            monthlyFeeInput.focus();
            monthlyFeeInput.select();
            this.classList.replace('text-dark', 'text-primary');
        } else {
            monthlyFeeInput.style.cursor = 'not-allowed';
            this.classList.replace('text-primary', 'text-dark');
        }
    });

    const billingStatusSelect = document.getElementById('billingStatusSelect');
    const realClientStatusInput = document.getElementById('realClientStatusInput');
    const isWaiverCheck = document.getElementById('isWaiverCheck');

    billingStatusSelect?.addEventListener('change', function () {
        const val = this.value;
        if (val === 'personal' || val === 'free') {
            realClientStatusInput.value = 'active';
            if (isWaiverCheck) isWaiverCheck.checked = true;
            if (val === 'free' && monthlyFeeInput) monthlyFeeInput.value = 0;
        } else {
            realClientStatusInput.value = val || 'active';
            if (isWaiverCheck) isWaiverCheck.checked = false;
        }
    });

    const zoneSelect = document.getElementById('zoneSelect');
    const subZoneSelect = document.getElementById('subZoneSelect');
    zoneSelect?.addEventListener('change', function () {
        const chosenZone = this.value;
        if (!subZoneSelect) return;
        Array.from(subZoneSelect.options).forEach(opt => {
            if (opt.dataset.zoneName === chosenZone) {
                subZoneSelect.value = opt.value;
            }
        });
    });

    const monthInput = document.getElementById('billingStartMonthInput');
    const popup = document.getElementById('monthPickerPopup');
    const yearDisplay = document.getElementById('pickerYearDisplay');
    let selectedYear = parseInt(yearDisplay?.textContent || new Date().getFullYear());
    let selectedMonth = monthInput?.value.split('/')[0] || '12';

    monthInput?.addEventListener('click', function (e) {
        e.stopPropagation();
        popup.style.display = (popup.style.display === 'block') ? 'none' : 'block';
    });

    document.getElementById('prevYearBtn')?.addEventListener('click', function (e) {
        e.stopPropagation();
        selectedYear--;
        yearDisplay.textContent = selectedYear;
    });

    document.getElementById('nextYearBtn')?.addEventListener('click', function (e) {
        e.stopPropagation();
        selectedYear++;
        yearDisplay.textContent = selectedYear;
    });

    document.querySelectorAll('.month-cell').forEach(cell => {
        cell.addEventListener('click', function (e) {
            e.stopPropagation();
            document.querySelectorAll('.month-cell').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            selectedMonth = this.dataset.month;
            monthInput.value = `${selectedMonth}/${selectedYear}`;
            popup.style.display = 'none';
        });
    });

    const expireDaySelect = document.getElementById('expireDaySelect');
    const expireDateHidden = document.getElementById('expireDateHidden');
    expireDaySelect?.addEventListener('change', function () {
        if (this.value && expireDateHidden) {
            const currentYm = '{{ now()->format('Y-m') }}';
            expireDateHidden.value = `${currentYm}-${this.value}`;
        }
    });

    document.addEventListener('click', function (e) {
        if (popup && !popup.contains(e.target) && e.target !== monthInput) {
            popup.style.display = 'none';
        }
    });

    const districtSelect = document.getElementById('districtSelect');
    const upazilaSelect = document.getElementById('upazilaSelect');
    districtSelect?.addEventListener('change', function () {
        const chosenDist = this.value.toUpperCase();
        Array.from(upazilaSelect.options).forEach(opt => {
            if (!opt.value) return;
            const optDist = (opt.dataset.district || '').toUpperCase();
            opt.hidden = (chosenDist !== '' && optDist !== '' && optDist !== chosenDist);
        });
    });
});
</script>
@endpush
