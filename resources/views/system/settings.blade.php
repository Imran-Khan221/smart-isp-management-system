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
        'company-setup' => ['Company SetUp', 'Configure ISP company name, contact details, address, and invoice branding'],
        'payment-gateways' => ['Payment Gateways', 'Configure bKash, Nagad, SSLCommerz, Rocket, and Bank Transfer gateways'],
        'email-setup' => ['EMail SetUp', 'Configure SMTP mail server for automated invoices, alerts, and password resets'],
        'system-setup' => ['System SetUp', 'Configure general application, billing cycle, timezone, and RouterOS defaults'],
        'general' => ['System SetUp', 'Manage general ISP company and MikroTik integration settings'],
    ];
    $meta = $tabTitles[$activeTab] ?? $tabTitles['general'];
    $isSystemSetupTab = in_array($activeTab, ['company-setup', 'payment-gateways', 'email-setup', 'system-setup', 'general'], true);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-gear-fill text-primary me-2"></i>{{ $meta[0] }}</h4>
        <div class="text-muted small">{{ $meta[1] }}</div>
    </div>
    <x-breadcrumbs :items="[$isSystemSetupTab ? 'System' : 'Configuration' => $isSystemSetupTab ? route('system.appUsers') : route('packages.index'), $meta[0] => null]" />
</div>

@if($isSystemSetupTab && !$isPopUser)
    <div class="cfg-tab-bar">
        <a href="{{ route('system.appUsers') }}" class="cfg-tab-pill">App Users</a>
        <a href="{{ route('system.settings', ['tab' => 'company-setup']) }}" class="cfg-tab-pill {{ $activeTab === 'company-setup' ? 'active' : '' }}">Company SetUp</a>
        <a href="{{ route('system.settings', ['tab' => 'payment-gateways']) }}" class="cfg-tab-pill {{ $activeTab === 'payment-gateways' ? 'active' : '' }}">Payment Gateways</a>
        <a href="{{ route('system.settings', ['tab' => 'email-setup']) }}" class="cfg-tab-pill {{ $activeTab === 'email-setup' ? 'active' : '' }}">EMail SetUp</a>
        <a href="{{ route('system.settings', ['tab' => 'system-setup']) }}" class="cfg-tab-pill {{ in_array($activeTab, ['system-setup', 'general'], true) ? 'active' : '' }}">System SetUp</a>
    </div>
@else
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
@endif

@if(!$isSystemSetupTab)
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
@elseif($activeTab === 'company-setup')
    <div class="saas-card" style="max-width: 860px;">
        <div class="saas-card-header"><h5 class="fw-bold mb-0"><i class="bi bi-building me-2 text-primary"></i>Company SetUp</h5></div>
        <form action="{{ route('system.settings.update') }}" method="POST" class="p-4 small">
            @csrf @method('PUT')
            <input type="hidden" name="setup_section" value="company-setup">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Company / ISP Name *</label>
                    <input type="text" name="company_name" class="form-control form-control-sm" value="{{ old('company_name', $companyConfig['company_name'] ?? '') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Tagline / Slogan</label>
                    <input type="text" name="tagline" class="form-control form-control-sm" value="{{ old('tagline', $companyConfig['tagline'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Contact Phone</label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $companyConfig['phone'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Support Email</label>
                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $companyConfig['email'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Website</label>
                    <input type="text" name="website" class="form-control form-control-sm" value="{{ old('website', $companyConfig['website'] ?? '') }}">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Office Address</label>
                    <input type="text" name="address" class="form-control form-control-sm" value="{{ old('address', $companyConfig['address'] ?? '') }}">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Invoice Footer Note</label>
                    <input type="text" name="invoice_footer" class="form-control form-control-sm" value="{{ old('invoice_footer', $companyConfig['invoice_footer'] ?? '') }}">
                </div>
            </div>
            <button type="submit" class="btn btn-navy btn-sm px-4">Save Company SetUp</button>
        </form>
    </div>

@elseif($activeTab === 'payment-gateways')
    <div class="saas-card p-4">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-credit-card-2-front me-2 text-primary"></i>Payment Gateways Configuration</h5>
            <span class="badge bg-info-subtle text-info-emphasis">Online &amp; POP Collection</span>
        </div>
        <form action="{{ route('system.settings.update') }}" method="POST" class="small">
            @csrf @method('PUT')
            <input type="hidden" name="setup_section" value="payment-gateways">
            @php
                $gwNames = [
                    'bkash' => ['label' => 'bKash Merchant / PGW', 'color' => '#e2136e'],
                    'nagad' => ['label' => 'Nagad Merchant / PGW', 'color' => '#f97316'],
                    'sslcommerz' => ['label' => 'SSLCommerz', 'color' => '#0284c7'],
                    'rocket' => ['label' => 'Rocket (DBBL)', 'color' => '#7c3aed'],
                    'bank_transfer' => ['label' => 'Bank Transfer / Manual', 'color' => '#16324f'],
                ];
            @endphp
            <div class="row g-3 mb-4">
                @foreach($gwNames as $gwKey => $gwMeta)
                    @php $gw = $gatewayConfig[$gwKey] ?? ['enabled' => false, 'mode' => 'sandbox', 'merchant_number' => '', 'app_key' => '']; @endphp
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100 bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold" style="color: {{ $gwMeta['color'] }};">{{ $gwMeta['label'] }}</span>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="gateways[{{ $gwKey }}][enabled]" value="1" @checked(!empty($gw['enabled']))>
                                    <label class="form-check-label fw-semibold">Enabled</label>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label text-muted fw-semibold mb-1">Mode</label>
                                    <select name="gateways[{{ $gwKey }}][mode]" class="form-select form-select-sm">
                                        <option value="sandbox" @selected(($gw['mode'] ?? '') === 'sandbox')>Sandbox</option>
                                        <option value="live" @selected(($gw['mode'] ?? '') === 'live')>Live</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label text-muted fw-semibold mb-1">{{ $gwKey === 'bank_transfer' ? 'Account No.' : 'Merchant Number / Store ID' }}</label>
                                    <input type="text" name="gateways[{{ $gwKey }}][merchant_number]" class="form-control form-control-sm" value="{{ $gw['merchant_number'] ?? '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted fw-semibold mb-1">{{ $gwKey === 'bank_transfer' ? 'Branch / Bank' : 'App Key' }}</label>
                                    <input type="text" name="gateways[{{ $gwKey }}][app_key]" class="form-control form-control-sm" value="{{ $gw['app_key'] ?? '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted fw-semibold mb-1">App Secret (Optional)</label>
                                    <input type="password" name="gateways[{{ $gwKey }}][app_secret]" class="form-control form-control-sm" placeholder="Leave blank to keep">
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="btn btn-navy btn-sm px-4">Save Payment Gateways</button>
        </form>
    </div>

@elseif($activeTab === 'email-setup')
    <div class="saas-card" style="max-width: 820px;">
        <div class="saas-card-header"><h5 class="fw-bold mb-0"><i class="bi bi-envelope-at me-2 text-primary"></i>EMail SetUp (SMTP)</h5></div>
        <form action="{{ route('system.settings.update') }}" method="POST" class="p-4 small">
            @csrf @method('PUT')
            <input type="hidden" name="setup_section" value="email-setup">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Mail Driver *</label>
                    <select name="mailer" class="form-select form-select-sm" required>
                        <option value="smtp" @selected(($emailConfig['mailer'] ?? 'smtp') === 'smtp')>SMTP</option>
                        <option value="sendmail" @selected(($emailConfig['mailer'] ?? '') === 'sendmail')>Sendmail</option>
                        <option value="log" @selected(($emailConfig['mailer'] ?? '') === 'log')>Log (Testing)</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">SMTP Host</label>
                    <input type="text" name="host" class="form-control form-control-sm" value="{{ old('host', $emailConfig['host'] ?? '') }}" placeholder="smtp.gmail.com">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">SMTP Port</label>
                    <input type="number" name="port" class="form-control form-control-sm" value="{{ old('port', $emailConfig['port'] ?? 587) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Encryption</label>
                    <select name="encryption" class="form-select form-select-sm">
                        <option value="tls" @selected(($emailConfig['encryption'] ?? 'tls') === 'tls')>TLS</option>
                        <option value="ssl" @selected(($emailConfig['encryption'] ?? '') === 'ssl')>SSL</option>
                        <option value="none" @selected(($emailConfig['encryption'] ?? '') === 'none')>None</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">SMTP Username</label>
                    <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username', $emailConfig['username'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">SMTP Password</label>
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Leave blank to keep">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">From Email Address</label>
                    <input type="email" name="from_address" class="form-control form-control-sm" value="{{ old('from_address', $emailConfig['from_address'] ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">From Sender Name</label>
                    <input type="text" name="from_name" class="form-control form-control-sm" value="{{ old('from_name', $emailConfig['from_name'] ?? '') }}">
                </div>
            </div>
            <button type="submit" class="btn btn-navy btn-sm px-4">Save EMail SetUp</button>
        </form>
    </div>

@else
    <div class="saas-card" style="max-width: 820px;">
        <div class="saas-card-header"><h5 class="fw-bold mb-0"><i class="bi bi-gear me-2 text-primary"></i>System SetUp</h5></div>
        <form action="{{ route('system.settings.update') }}" method="POST" class="p-4 small">
            @csrf @method('PUT')
            <input type="hidden" name="setup_section" value="system-setup">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Application Name *</label>
                    <input type="text" name="app_name" class="form-control form-control-sm" value="{{ old('app_name', $systemConfig['app_name'] ?? 'Smart ISP Management System') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Timezone *</label>
                    <select name="timezone" class="form-select form-select-sm" required>
                        <option value="Asia/Dhaka" @selected(($systemConfig['timezone'] ?? 'Asia/Dhaka') === 'Asia/Dhaka')>Asia/Dhaka (UTC+6)</option>
                        <option value="UTC" @selected(($systemConfig['timezone'] ?? '') === 'UTC')>UTC</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Currency Symbol *</label>
                    <input type="text" name="currency_symbol" class="form-control form-control-sm" value="{{ old('currency_symbol', $systemConfig['currency_symbol'] ?? '৳') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Auto Invoice Generation Day *</label>
                    <input type="number" min="1" max="28" name="auto_invoice_day" class="form-control form-control-sm" value="{{ old('auto_invoice_day', $systemConfig['auto_invoice_day'] ?? 1) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Grace Period (Days) *</label>
                    <input type="number" min="0" max="31" name="grace_days" class="form-control form-control-sm" value="{{ old('grace_days', $systemConfig['grace_days'] ?? 5) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">MikroTik Default Mode</label>
                    <select name="mikrotik_default_mode" class="form-select form-select-sm" required>
                        <option value="live" selected>Live Mode (Real RouterOS API)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="portal_enabled" value="1" id="sysPortalEnabled" @checked(($systemConfig['portal_enabled'] ?? '1') === '1')>
                        <label class="form-check-label fw-semibold" for="sysPortalEnabled">Enable Customer Self-Service Portal</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="sms_enabled" value="1" id="sysSmsEnabled" @checked(($systemConfig['sms_enabled'] ?? '0') === '1')>
                        <label class="form-check-label fw-semibold" for="sysSmsEnabled">Enable Automated Billing SMS Alerts</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-navy btn-sm px-4">Save System SetUp</button>
        </form>
    </div>
@endif
@endsection
