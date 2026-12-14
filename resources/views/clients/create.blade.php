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
    $employeeList = ($employees ?? collect())->isNotEmpty() ? $employees : ($technicians ?? collect());
    $zoneList = !empty($zones ?? [])
        ? $zones
        : ($pops ?? collect())->pluck('name')->filter()->unique()->values()->all();
@endphp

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
            <div class="subtitle">Fill Up Required(<span class="text-danger fw-bold">*</span>) Field Data (Other fields are optional)</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-2">
                <label class="field-label-upper">C.CODE / ID (AUTO / MANUAL)</label>
                <input type="text" name="customer_id" class="form-control form-pill-input fw-bold" value="{{ old('customer_id', $nextCustomerId ?? '') }}" placeholder="Auto or Manual">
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
                    @foreach(($districts ?? []) as $dist)
                        @php $dName = strtoupper($dist['name'] ?? ''); @endphp
                        <option value="{{ $dName }}" @selected($dName === 'DHAKA')>{{$dName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    UPAZILA / AREA
                    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" target="_blank" class="badge-mini-plus">+ UPAZILA</a>
                </label>
                <select name="area" id="upazilaSelect" class="form-select form-pill-select">
                    <option value="">Select Area</option>
                    @foreach(($upazilas ?? []) as $upz)
                        @php
                            $uName =$upz['name'] ?? '';
                            $uDist = strtoupper($upz['code'] ?? 'DHAKA');
                        @endphp
                        <option value="{{ $uName }}" data-district="{{ $uDist }}" @selected(old('area') === $uName)>{{$uName }}</option>
                    @endforeach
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
            <div class="subtitle">Fill Up All Required(<span class="text-danger fw-bold">*</span>) Field Data</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-4">
                <label class="field-label-upper">SERVER <span class="text-danger">*</span></label>
                <select name="server_id" id="serverSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @foreach(($servers ?? []) as $srv)
                        <option value="{{ $srv->id }}" @selected(old('server_id') == $srv->id)>{{ $srv->name }} ({{$srv->host }})</option>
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
                <select name="zone" id="zoneSelect" class="form-select form-pill-select" required>
                    <option value="">Select</option>
                    @foreach($zoneList as$zoneName)
                        <option value="{{ $zoneName }}" @selected(old('zone', $prefill['zone'] ?? '') === $zoneName)>{{$zoneName }}</option>
                    @endforeach
                    @foreach(($pops ?? []) as $pop)
                        @if(!in_array($pop->name,$zoneList, true))
                            <option value="{{ $pop->name }}" data-pop-id="{{ $pop->id }}" data-area="{{ $pop->area }}" @selected(old('zone', $prefill['zone'] ?? '') === $pop->name)>{{$pop->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="field-label-upper">
                    SUB ZONE
                    <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" target="_blank" class="badge-mini-plus">+ SUB ZONE</a>
                </label>
                <select name="pop_id" id="subZoneSelect" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @foreach(($pops ?? []) as $pop)
                        <option value="{{ $pop->id }}" data-zone-name="{{ $pop->name }}" @selected(old('pop_id') == $pop->id)>{{ $pop->name }} ({{$pop->area }})</option>
                    @endforeach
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
                    <option value="" data-price="" data-profile="">Select</option>
                    @foreach(($packages ?? []) as $pkg)
                        @php $mkProfile = $pkg->mikrotik_profile ?: $pkg->name; @endphp
                        <option value="{{ $pkg->id }}"
                                data-price="{{ $pkg->monthly_price }}"
                                data-profile="{{ $mkProfile }}"
                                @selected(old('package_id', $prefill['package_id'] ?? '') ==$pkg->id)>
                            {{ $pkg->name }} (৳{{ number_format((float) $pkg->monthly_price, 0) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="field-label-upper">PROFILE <span class="text-danger">*</span></label>
                <select name="mikrotik_profile" id="profileSelect" class="form-select form-pill-select" required>
                    <option value="">Select Profile</option>
                    @foreach(($packages ?? []) as $pkg)
                        @php $prof = $pkg->mikrotik_profile ?: $pkg->name; @endphp
                        <option value="{{ $prof }}" data-package-id="{{ $pkg->id }}" @selected(old('mikrotik_profile') === $prof)>{{$prof }}</option>
                    @endforeach
                    @foreach(($mikrotikProfiles ?? []) as $mProf)
                        <option value="{{ $mProf }}" @selected(old('mikrotik_profile') === $mProf)>{{$mProf }}</option>
                    @endforeach
                </select>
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
                <label class="field-label-upper">USERNAME/IP <span class="text-danger">*</span></label>
                <input type="text" name="pppoe_username" class="form-control form-pill-input" placeholder="PPPoE ID" value="{{ old('pppoe_username') }}" required>
            </div>
            <div class="col-md-3">
                <label class
