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
@php
    $isPopModule = in_array($activeTab, ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);$popHeaders = [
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
    $hMeta =$popHeaders[$activeTab] ?? $popHeaders['zone'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi {{ $hMeta[4] }} fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">{{ $hMeta[0] }}</h4>
        <span class="text-muted small">{{ $hMeta[1] }}</span>
    </div>
    <x-breadcrumbs :items="[$hMeta[2] => route('pops.index', ['tab' => 'pop-list']),$hMeta[3] => null]" />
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

{{-- 1. POP -> PACKAGE --}}
@if($activeTab === 'pop-package')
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
                    @php
                        $seedJson = json_encode($popPackages);
                        foreach ($popPackages as $pIdx =>$pp) {
                            $pName =$pp['name'] ?? '';
                            $pBw =$pp['bandwidth_mb'] ?? 5;
                            $pDet =$pp['details'] ?? '';
                            echo '<tr><td>'.($pIdx + 1).'</td><td class="fw-medium">'.e($pName).'</td><td>'.e($pBw).'</td><td>'.e($pDet).'</td><td class="text-nowrap">';
                            echo '<button type="button" class="btn btn-link p-0 text-success me-2 edit-pop-pkg-btn" data-idx="'.$pIdx.'" data-name="'.e($pName).'" data-bw="'.e($pBw).'" data-details="'.e($pDet).'"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this package?\')">'.csrf_field().'<input type="hidden" name="pop_action" value="delete_pop_package"><input type="hidden" name="delete_pkg_index" value="'.$pIdx.'"><input type="hidden" name="seed_pop_packages" value="'.e($seedJson).'"><button type="submit" class="btn btn-link p-0 text-danger"><i class="bi bi-trash-fill"></i></button></form>';
                            echo '</td></tr>';
                        }
                    @endphp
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

{{-- 2. POP -> TARIFF CONFIG --}}
@elseif($activeTab === 'tariff-config')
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
                    @php
                        foreach ($tariffs as $tIdx =>$t) {
                            echo '<tr><td>'.($tIdx + 1).'</td><td class="fw-bold">'.e($t['name'] ?? '').'</td><td>'.e($t['assigned_pops'] ?? '').'</td>';
                            echo '<td style="white-space: normal; font-size: 11px;">'.e($t['packages_summary'] ?? '').'</td><td>'.e($t['server_name'] ?? 'RE').'</td>';
                            echo '<td style="white-space: normal; font-size: 11px;">'.e($t['profiles_summary'] ?? '').'</td><td>'.e($t['created_on'] ?? '').'</td><td>'.e($t['created_by'] ?? 'admin').'</td>';
                            echo '<td class="text-nowrap"><button type="button" class="btn btn-link p-0 text-success me-2" data-bs-toggle="modal" data-bs-target="#tariffConfigModal"><i class="bi bi-pencil-square"></i></button>';
                            echo '<form action="'.route('pops.store').'" method="POST" class="d-inline" onsubmit="return confirm(\'Delete tariff?\')">'.csrf_field().'<input type="hidden" name="
