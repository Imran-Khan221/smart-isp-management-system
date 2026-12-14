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
    $districtList = isset($districts) && is_array($districts) ? $districts : [];$upazilaList = isset($upazilas) && is_array($upazilas) ? $upazilas : [];$serverList = isset($servers) ?$servers : collect();
    $popList = isset($pops) ? $pops : collect();$packageList = isset($packages) ?$packages : collect();
    $profileList = isset($mikrotikProfiles) && is_array($mikrotikProfiles) ?$mikrotikProfiles : [];
    $prefillData = isset($prefill) && is_array($prefill) ?$prefill : [];

    if (isset($employees) && method_exists($employees, 'isNotEmpty') &&$employees->isNotEmpty()) {
        $employeeList =$employees;
    } elseif (isset($technicians)) {
        $employeeList =$technicians;
    } else {
        $employeeList = collect();
    }

    if (isset($zones) && is_array($zones) && count($zones) > 0) {
        $zoneBase =$zones;
    } else {
        $zoneBase =$popList->pluck('name')->filter()->unique()->values()->all();
    }

    $defaultZones = ['Mirpur-1', 'Mirpur-2', 'Mirpur-10', 'Mirpur-11', 'Mirpur-12', 'Kallyanpur', 'Uttara', 'Banani', 'Gulshan', 'Dhanmondi', 'Mohammadpur', 'Tejgaon'];$zoneList = array_values(array_unique(array_merge($zoneBase,$defaultZones)));

    $defaultSubZones = ['Block-A', 'Block-B', 'Block-C', 'Block-D', 'Section-1', 'Section-2', 'Section-6', 'Section-7', 'Road-01', 'Road-05', 'Main Road'];

    $nextCode = isset($nextCustomerId) ?$nextCustomerId : '';
    $prefillZone = isset($prefillData['zone']) ? $prefillData['zone'] : '';$prefillPackageId = isset($prefillData['package_id']) ?$prefillData['package_id'] : '';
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
                <input type="text" name="customer_id" class="form-control form-pill-input fw-bold" value="{{ old('customer_id', $nextCode) }}" placeholder="Auto or Manual">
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
                    @foreach($districtList as$dist)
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
                    @foreach($upazilaList as$upz)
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
                    @foreach($serverList as$srv)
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
                        <option value="{{ $zoneName }}" @selected(old('zone', $prefillZone) === $zoneName)>{{$zoneName }}</option>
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
                    @foreach($popList as$pop)
                        <option value="{{ $pop->id }}" data-zone-name="{{ $pop->name }}" @selected(old('pop_id') == $pop->id)>
                            {{ $pop->name }}{{ !empty($pop->area) ? ' ('.$pop->area.')' : '' }}
                        </option>
                    @endforeach
                    @foreach($defaultSubZones as$subZone)
                        <option value="{{ $subZone }}" @selected(old('pop_id') === $subZone)>{{$subZone }}</option>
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
