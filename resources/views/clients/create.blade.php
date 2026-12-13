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
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-person-plus-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Add New Client</h4>
        <span class="text-muted small">Register Subscriber &amp; Network Profile</span>
    </div>
    <x-breadcrumbs :items="['Client' => route('clients.index'), 'Add New' => null]" />
</div>

<form action="{{ route('clients.store') }}" method="POST">
    @csrf

    {{-- SECTION 1: Personal & Contact Information --}}
    <div class="saas-card mb-4">
        <div class="section-banner-navy">
            <div class="title"><i class="bi bi-person-badge-fill"></i> Personal &amp; Contact Information</div>
            <div class="subtitle">Fill Up All Required(<span class="text-danger fw-bold">*</span>) Field Data</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-2">
                <label class="field-label-upper">C.CODE / ID <span class="text-danger">*</span></label>
                <input type="text" name="customer_id" class="form-control form-pill-input fw-bold" value="{{ old('customer_id', $nextCustomerId) }}" required>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">CUSTOMER NAME <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control form-pill-input" placeholder="Full Name" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">MOBILE NUMBER <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control form-pill-input" placeholder="017XXXXXXXX" value="{{ old('phone') }}" required>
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
                    DISTRICT <span class="text-danger">*</span>
                    <a href="{{ route('system.settings', ['tab' => 'district']) }}" target="_blank" class="badge-mini-plus">+ DISTRICT</a>
                </label>
                <select id="districtSelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    @foreach($districts as $dist)
                        @php $dName = strtoupper($dist['name'] ?? ''); @endphp
                        <option value="{{ $dName }}" @selected($dName === 'DHAKA')>{{ $dName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    UPAZILA / AREA <span class="text-danger">*</span>
                    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" target="_blank" class="badge-mini-plus">+ UPAZILA</a>
                </label>
                <select name="area" id="upazilaSelect" class="form-select form-pill-select" required>
                    <option value="">Select Area</option>
                    @foreach($upazilas as $upz)
                        @php
                            $uName = $upz['name'] ?? '';
                            $uDist = strtoupper($upz['code'] ?? 'DHAKA');
                        @endphp
                        <option value="{{ $uName }}" data-district="{{ $uDist }}" @selected(old('area', 'Mirpur') === $uName)>{{ $uName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">FULL ADDRESS <span class="text-danger">*</span></label>
                <input type="text" name="address" class="form-control form-pill-input" placeholder="House, Road, Block" value="{{ old('address') }}" required>
            </div>
        </div>
    </div>

    {{-- SECTION 2: Network & Product Information --}}
    <div class="saas-card mb-4">
        <div class="section-banner-navy">
            <div class="title"><i class="bi bi-wifi"></i> Network &amp; Product Information</div>
            <div class="subtitle">Fill Up All Required(<span class="text-danger fw-bold">*</span>) Field Data</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-4">
                <label class="field-label-upper">SERVER <span class="text-danger">*</span></label>
                <select name="server_id" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected(old('server_id') == $srv->id)>{{ $srv->name }} ({{ $srv->host }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">PROTOCOL TYPE <span class="text-danger">*</span></label>
                <select name="connection_type" class="form-select form-pill-select" required>
                    <option value="PPPoE" @selected(old('connection_type', 'PPPoE') === 'PPPoE')>PPPoE</option>
                    <option value="Static IP" @selected(old('connection_type') === 'Static IP')>Static IP</option>
                    <option value="Hotspot" @selected(old('connection_type') === 'Hotspot')>Hotspot</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">
                    ZONE <span class="text-danger">*</span>
                    <a href="{{ route('pops.index') }}" target="_blank" class="badge-mini-plus">+ ZONE</a>
                </label>
                <select name="pop_id" id="zoneSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" data-area="{{ $pop->area }}" @selected(old('pop_id') == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- SUB ZONE Auto Dropdown --}}
            <div class="col-md-4">
                <label class="field-label-upper">
                    SUB ZONE
                    <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" target="_blank" class="badge-mini-plus">+ SUB ZONE</a>
                </label>
                <select name="zone" id="subZoneSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->name }}" data-pop="{{ $pop->id }}" @selected(old('zone') === $pop->name)>{{ $pop->name }} ({{ $pop->area }})</option>
                    @endforeach
                    <option value="Block-A" @selected(old('zone') === 'Block-A')>Block-A</option>
                    <option value="Block-B" @selected(old('zone') === 'Block-B')>Block-B</option>
                    <option value="Road-01" @selected(old('zone') === 'Road-01')>Road-01</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="field-label-upper">
                    BOX
                    <a href="{{ route('pops.diagram') }}" target="_blank" class="badge-mini-plus">+ BOX</a>
                </label>
                <select class="form-select form-pill-select">
                    <option value="">Select</option>
                    <option value="TJ-Box-01">TJ-Box-01</option>
                    <option value="Splitter-Box-02">Splitter-Box-02</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="field-label-upper">CONNECTION TYPE <span class="text-danger">*</span></label>
                <select class="form-select form-pill-select">
                    <option value="Optical Fiber" selected>Optical Fiber</option>
                    <option value="UTP Cable">UTP Cable</option>
                    <option value="Wireless">Wireless</option>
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
                <input type="date" class="form-control form-pill-input">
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
                    <option value="" data-price="" data-name="">Select</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" data-price="{{ $pkg->monthly_price }}" data-name="{{ $pkg->name }}" @selected(old('package_id') == $pkg->id)>
                            {{ $pkg->name }} (৳{{ number_format($pkg->monthly_price, 0) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">PROFILE <span class="text-danger">*</span></label>
                <input type="text" id="profileDisplayInput" class="form-control form-pill-input" placeholder="Auto from package" readonly>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    CLIENT TYPE <span class="text-danger">*</span>
                    <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" target="_blank" class="badge-mini-plus">+ CLIENT TYPE</a>
                </label>
                <select class="form-select form-pill-select">
                    <option value="Home">Home</option>
                    <option value="Corporate">Corporate</option>
                    <option value="VIP">VIP / Free</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">BILLING STATUS <span class="text-danger">*</span></label>
                <select name="status" class="form-select form-pill-select" required>
                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                    <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    <option value="suspended" @selected(old('status') === 'suspended')>Suspended</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="field-label-upper">USERNAME/IP <span class="text-danger">*</span></label>
                <input type="text" name="pppoe_username" class="form-control form-pill-input" placeholder="PPPoE ID" value="{{ old('pppoe_username') }}" required>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">REMOTEADDRESS</label>
                <input type="text" class="form-control form-pill-input" placeholder="Optional IP">
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">PASSWORD <span class="text-danger">*</span></label>
                <input type="text" name="pppoe_password" class="form-control form-pill-input" placeholder="Secret" value="{{ old('pppoe_password', '123456') }}" required>
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">JOINING DATE <span class="text-danger">*</span></label>
                <input type="date" name="installation_date" class="form-control form-pill-input" value="{{ old('installation_date', now()->toDateString()) }}">
            </div>

            {{-- MONTHLY BILL (Auto from Package + Editable Icon) --}}
            <div class="col-md-3">
                <label class="field-label-upper">MONTHLY BILL <span class="text-danger">*</span></label>
                <div class="d-flex align-items-center gap-2">
                    <input type="number" step="0.01" min="0" name="monthly_fee" id="monthlyFeeInput" class="form-control form-pill-input fw-bold" placeholder="Auto from package" value="{{ old('monthly_fee') }}" readonly required>
                    <button type="button" id="toggleEditBillBtn" class="btn btn-link p-0 text-dark" title="Click to edit/adjust Monthly Bill">
                        <i class="bi bi-pencil-square fs-5"></i>
                    </button>
                </div>
            </div>

            {{-- BILLING START MONTH with Interactive Month/Year Grid Popup --}}
            @php
                $monthsList = [
                    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
                    '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug',
                    '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
                ];
            @endphp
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
                        @foreach($monthsList as $mNum => $mName)
                            <div class="month-cell {{ now()->format('m') === $mNum ? 'selected' : '' }}" data-month="{{ $mNum }}">{{ $mName }}</div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-md-2">
                <label class="field-label-upper">EXPIRE DATE <span class="text-danger">*</span></label>
                <input type="date" name="subscription_start_date" id="expireDateInput" class="form-control form-pill-input" value="{{ old('subscription_start_date', now()->toDateString()) }}">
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
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="field-label-upper">ASSIGN TO <span class="text-danger">*</span> <i class="bi bi-eye-fill"></i></label>
                <select name="assigned_technician_id" class="form-select form-pill-select">
                    <option value="">Select Employee</option>
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}" @selected(old('assigned_technician_id') == $tech->id)>{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>

            <input type="hidden" name="create_portal_account" value="1">
        </div>

        <div class="px-4 pb-4 d-flex justify-content-end gap-2">
            <a href="{{ route('clients.index') }}" class="btn btn-danger rounded-pill px-4">Cancel</a>
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold" style="background-color: #16324f; border: none;">
                <i class="bi bi-check-circle me-1"></i> Save Client
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const packageSelect = document.getElementById('packageSelect');
    const monthlyFeeInput = document.getElementById('monthlyFeeInput');
    const profileDisplayInput = document.getElementById('profileDisplayInput');
    const toggleEditBillBtn = document.getElementById('toggleEditBillBtn');

    packageSelect?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const price = opt?.dataset?.price;
        const name = opt?.dataset?.name;
        if (price !== undefined) {
            monthlyFeeInput.value = price;
        }
        if (name !== undefined) {
            profileDisplayInput.value = name;
        }
        monthlyFeeInput.readOnly = true;
    });

    toggleEditBillBtn?.addEventListener('click', function () {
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

    const zoneSelect = document.getElementById('zoneSelect');
    const subZoneSelect = document.getElementById('subZoneSelect');
    zoneSelect?.addEventListener('change', function () {
        const chosenPopId = this.value;
        Array.from(subZoneSelect.options).forEach(opt => {
            if (!opt.value || !opt.dataset.pop) return;
            if (opt.dataset.pop === chosenPopId) {
                subZoneSelect.value = opt.value;
            }
        });
    });

    const monthInput = document.getElementById('billingStartMonthInput');
    const popup = document.getElementById('monthPickerPopup');
    const yearDisplay = document.getElementById('pickerYearDisplay');
    const expireInput = document.getElementById('expireDateInput');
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
            if (expireInput) {
                expireInput.value = `${selectedYear}-${selectedMonth}-10`;
            }
            popup.style.display = 'none';
        });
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
