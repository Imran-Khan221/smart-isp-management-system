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
            <div class="subtitle">Fill Up Required(<span class="text-danger fw-bold">*</span>) Field Data (Other fields are optional)</div>
        </div>
        <div class="p-4 row g-3">
            <div class="col-md-2">
                <label class="field-label-upper">C.CODE / ID (AUTO / MANUAL)</label>
                <input type="text" name="customer_id" class="form-control form-pill-input fw-bold" value="{{ old('customer_id', $nextCustomerId) }}" placeholder="Auto or Manual">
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
                    @php
                        foreach ($districts as$dist) {
                            $dName = strtoupper($dist['name'] ?? '');
                            $sel = ($dName === 'DHAKA') ? 'selected' : '';
                            echo '<option value="'.e($dName).'" '.$sel.'>'.e($dName).'</option>';
                        }
                    @endphp
                </select>
            </div>
            <div class="col-md-3">
                <label class="field-label-upper">
                    UPAZILA / AREA
                    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" target="_blank" class="badge-mini-plus">+ UPAZILA</a>
                </label>
                <select name="area" id="upazilaSelect" class="form-select form-pill-select">
                    <option value="">Select Area</option>
                    @php
                        foreach ($upazilas as$upz) {
                            $uName =$upz['name'] ?? '';
                            $uDist = strtoupper($upz['code'] ?? 'DHAKA');
                            $sel = (old('area') ===$uName) ? 'selected' : '';
                            echo '<option value="'.e($uName).'" data-district="'.e($uDist).'" '.$sel.'>'.e($uName).'</option>';
                        }
                    @endphp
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
                <select name="server_id" class="form-select form-pill-select">
                    <option value="">Select</option>
                    @php
                        foreach ($servers as$srv) {
                            $sel = (old('server_id') ==$srv->id) ? 'selected' : '';
                            echo '<option value="'.$srv->id.'" '.$sel.'>'.e($srv->name).' ('.e($srv->host).')</option>';
                        }
                    @endphp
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
                    @php
                        foreach ($pops as$pop) {
                            $sel = (old('pop_id') ==$pop->id) ? 'selected' : '';
                            echo '<option value="'.$pop->id.'" data-area="'.e($pop->area).'" '.$sel.'>'.e($pop->name).'</option>';
                        }
                    @endphp
                </select>
            </div>

            <div class="col-md
