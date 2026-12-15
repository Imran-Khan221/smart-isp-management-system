@extends('layouts.app')

@section('title', 'Configuration - Smart ISP')

@push('styles')
<style>
    .cfg-tab-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 16px;
    }
    .cfg-tab-pill {
        background-color: #f1f5f9;
        color: #16324f;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s;
    }
    .cfg-tab-pill:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .cfg-tab-pill.active {
        background-color: #16324f;
        color: #ffffff;
        border-color: #16324f;
    }
    .table-cfg thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        padding: 10px 8px;
    }
</style>
@endpush

@section('content')
@php
    $isPopUser = auth()->user()?->isPopUser() ?? false;
    $tabTitles = [
        'zone' => ['Zone', 'Manage local POP service zones'],
        'sub-zone' => ['Sub Zone', 'Manage local sub-zones under each zone'],
        'box' => ['Box', 'Manage distribution TJ / Splitter boxes'],
        'department' => ['Department', 'Manage staff and technician departments'],
        'designation' => ['Designation', 'Manage staff and technician designations'],
        'device' => ['Device', 'Manage customer ONU, router, and media converter device types'],
        'connection-type' => ['Connection Type', 'Configure physical connection media (Optical Fiber, UTP, Wireless)'],
        'client-type' => ['Client Type', 'Manage subscriber categories (Home, Corporate, SOHO, VIP)'],
        'protocol-type' => ['Protocol Type', 'Manage network authentication protocols (PPPoE, Static IP, Hotspot)'],
        'billing-status' => ['Billing Status', 'Configure subscriber billing and payment status labels'],
        'district' => ['District Management', 'Manage service districts across Bangladesh'],
        'upazila' => ['Upazila / Thana Management', 'Manage local upazilas and thana coverage areas'],
        'general' => ['System Configuration', 'Manage general ISP company and MikroTik integration settings'],
    ];
    $meta = $tabTitles[$activeTab] ?? $tabTitles['general'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-gear-fill text-primary me-2"></i>{{ $meta[0] }}</h4>
        <div class="text-muted small">{{ $meta[1] }}</div>
    </div>
    <x-breadcrumbs :items="['Configuration' => route('packages.index'), $meta[0] => null]" />
</div>

{{-- Configuration Navigation Pills matching Sidebar --}}
<div class="cfg-tab-bar">
    <a href="{{ $isPopUser ? route('system.settings', ['tab' => 'zone']) : route('pops.index') }}" class="cfg-tab-pill {{ $activeTab === 'zone' ? 'active' : '' }}">Zone</a>
    <a href="{{ route('packages.index') }}" class="cfg-tab-pill">Package</a>
    <a href="{{ route('system.settings', ['tab' => 'district']) }}" class="cfg-tab-pill {{ $activeTab === 'district' ? 'active' : '' }}">District</a>
    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" class="cfg-tab-pill {{ $activeTab === 'upazila' ? 'active' : '' }}">Upazila</a>
    <a href="{{ route('system.settings', ['tab' => 'department']) }}" class="cfg-tab-pill {{ $activeTab === 'department' ? 'active' : '' }}">Department</a>
    <a href="{{ route('system.settings', ['tab' => 'designation']) }}" class="cfg-tab-pill {{ $activeTab === 'designation' ? 'active' : '' }}">Designation</a>
    <a href="{{ $isPopUser ? route('system.settings', ['tab' => 'sub-zone']) : route('pops.index', ['tab' => 'sub-zone']) }}" class="cfg-tab-pill {{ $activeTab === 'sub-zone' ? 'active' : '' }}">Sub Zone</a>
    <a href="{{ route('system.settings', ['tab' => 'box']) }}" class="cfg-tab-pill {{ $activeTab === 'box' ? 'active' : '' }}">Box</a>
    <a href="{{ route('system.settings', ['tab' => 'device']) }}" class="cfg-tab-pill {{ $activeTab === 'device' ? 'active' : '' }}">Device</a>
    @if(!$isPopUser)
        <a href="{{ route('system.settings', ['tab' => 'connection-type']) }}" class="cfg-tab-pill {{ $activeTab === 'connection-type' ? 'active' : '' }}">Connection Type</a>
        <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" class="cfg-tab-pill {{ $activeTab === 'client-type' ? 'active' : '' }}">Client Type</a>
        <a href="{{ route('system.settings', ['tab' => 'protocol-type']) }}" class="cfg-tab-pill {{ $activeTab === 'protocol-type' ? 'active' : '' }}">Protocol Type</a>
        <a href="{{ route('system.settings', ['tab' => 'billing-status']) }}" class="cfg-tab-pill {{ $activeTab === 'billing-status' ? 'active' : '' }}">Billing Status</a>
    @endif
</div>

@if($activeTab !== 'general')
    <div class="row g-3">
        {{-- Left Form: Add New Item --}}
        <div class="col-md-4">
            <div class="saas-card p-3">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Add New {{ $meta[0] }}</h6>
                <form action="{{ route('system.settings.update') }}" method="POST" class="small">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="config_tab" value="{{ $activeTab }}">
                    <input type="hidden" name="list_action" value="add">
                    <input type="hidden" name="seed_defaults" value="{{ json_encode($tabItems) }}">

                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ $meta[0] }} Name *</label>
                        <input type="text" name="item_name" class="form-control form-control-sm" placeholder="Enter name..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ $activeTab === 'upazila' ? 'Parent District' : 'Short Code' }}</label>
                        <input type="text" name="item_code" class="form-control form-control-sm" placeholder="{{ $activeTab === 'upazila' ? 'e.g. Dhaka' : 'e.g. CODE-01' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="item_status" class="form-select form-select-sm">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm w-100"><i class="bi bi-plus-circle me-1"></i>Save {{ $meta[0] }}</button>
                </form>
            </div>
        </div>

        {{-- Right Table: List Items --}}
        <div class="col-md-8">
            <div class="saas-card p-3">
                <h6 class="fw-bold mb-3">{{ $meta[0] }} List</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-cfg small mb-0">
                        <thead>
                            <tr>
                                <th style="width: 10%;">Serial</th>
                                <th>Name</th>
                                <th>{{ $activeTab === 'upazila' ? 'District' : 'Code' }}</th>
                                <th>Status</th>
                                <th class="text-center" style="width: 15%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tabItems as $idx => $item)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">{{ $item['name'] ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $item['code'] ?? '-' }}</span></td>
                                    <td>
                                        <span class="badge {{ ($item['status'] ?? 'Active') === 'Active' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $item['status'] ?? 'Active' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('system.settings.update') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this item?')">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="config_tab" value="{{ $activeTab }}">
                                            <input type="hidden" name="list_action" value="delete">
                                            <input type="hidden" name="delete_index" value="{{ $idx }}">
                                            <input type="hidden" name="seed_defaults" value="{{ json_encode($tabItems) }}">
                                            <button type="submit" class="btn btn-light btn-sm border text-danger py-0 px-2" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No items added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="saas-card" style="max-width: 780px;">
        <div class="saas-card-header"><h5 class="fw-bold mb-0"><i class="bi bi-gear me-2 text-primary"></i>System Configuration</h5></div>
        <form action="{{ route('system.settings.update') }}" method="POST" class="p-4">
            @csrf
            @method('PUT')
            @foreach($settings as $group => $items)
                @if($group !== 'configuration')
                    <h6 class="fw-bold text-uppercase text-muted small border-bottom pb-1 mb-3">{{ ucfirst($group) }} Settings</h6>
                    <div class="row g-3 mb-4 small">
                        @foreach($items as $setting)
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ ucwords(str_replace('_', ' ', $setting->key)) }}</label>
                                @if($setting->key === 'mikrotik_default_mode')
                                    <select name="settings[{{ $setting->key }}]" class="form-select">
                                        <option value="live" @selected($setting->value === 'live')>Live Mode (Real RouterOS API)</option>
                                    </select>
                                @else
                                    <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
            <button type="submit" class="btn btn-navy">Save Configuration</button>
        </form>
    </div>
@endif
@endsection
