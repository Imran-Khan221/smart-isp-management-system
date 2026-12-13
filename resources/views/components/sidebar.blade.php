@php
    $user = auth()->user();$can = fn (string $perm) =>$user && $user->hasPermission($perm);

    // Active menu states for collapsible groups
    $isConfigOpen = request()->routeIs('pops.*', 'packages.*', 'system.settings*');$isClientOpen = request()->routeIs('requests.*', 'clients.*', 'subscriptions.*', 'system.roles*');
    $isMikrotikOpen = request()->routeIs('mikrotik.*');$isBillingOpen = request()->routeIs('billing.*');
    $isSupportOpen = request()->routeIs('support.*');$isHrOpen = request()->routeIs('employees.*');
@endphp

<style>
    .isp-menu-group-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        background: transparent;
        border: none;
        padding: 10px 16px;
        font-size: 13.5px;
        font-weight: 600;
        color: inherit;
        text-align: left;
        cursor: pointer;
        transition: background 0.15s;
    }
    .isp-menu-group-btn:hover {
        background: rgba(255, 255, 255, 0.06);
    }
    .isp-menu-group-btn .menu-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .isp-submenu {
        background: rgba(0, 0, 0, 0.14);
        padding: 4px 0;
    }
    .isp-submenu-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 16px 8px 34px;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.82);
        text-decoration: none;
        transition: all 0.15s;
    }
    .isp-submenu-link:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #ffffff;
    }
    .isp-submenu-link.active {
        background-color: #1f3b53 !important;
        color: #ffffff !important;
        font-weight: 600;
        border-left: 3px solid #38bdf8;
    }
    .isp-submenu-link i {
        font-size: 11px;
        opacity: 0.85;
    }
</style>

<aside class="isp-sidebar" aria-label="Main Navigation">
    <div class="isp-sidebar-header">
        <a href="{{ route('dashboard') }}" class="text-decoration-none">
            <x-brand-logo :size="34" :showText="true" :light="true" />
        </a>
        <button type="button" class="btn btn-sm text-white-50 border-0 d-lg-none isp-sidebar-close" aria-label="Close Sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="isp-sidebar-search">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
            <input type="text" id="sidebarMenuSearch" class="form-control border-start-0" placeholder="Menu Search...">
        </div>
    </div>

    <nav class="isp-sidebar-nav">
        {{-- Dashboard --}}
        @if($can('dashboard.view'))
            <a href="{{ route('dashboard') }}" class="isp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
            </a>
        @endif

        {{-- 1. CONFIGURATION (Screenshot 1) --}}
        @if($can('pops.manage') || $can('packages.view') \vert{}\vert{}$can('settings.manage'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuConfiguration" aria-expanded="{{ $isConfigOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-gear-fill"></i> <span>Configuration</span></span>
                    <i class="bi bi-caret-down-fill small opacity-75"></i>
                </button>
                <div class="collapse {{ $isConfigOpen ? 'show' : '' }} isp-submenu" id="menuConfiguration">
                    @if($can('pops.manage'))
                        <a href="{{ route('pops.index') }}" class="isp-submenu-link {{ request()->routeIs('pops.index') && !request('tab') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Zone</span>
                        </a>
                        <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" class="isp-submenu-link {{ request('tab') === 'sub-zone' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Sub Zone</span>
                        </a>
                        <a href="{{ route('pops.diagram') }}" class="isp-submenu-link {{ request()->routeIs('pops.diagram') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Box</span>
                        </a>
                    @endif
                    @if($can('settings.manage'))
                        <a href="{{ route('system.settings', ['tab' => 'connection-type']) }}" class="isp-submenu-link {{ request('tab') === 'connection-type' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Connection Type</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" class="isp-submenu-link {{ request('tab') === 'client-type' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Client Type</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'protocol-type']) }}" class="isp-submenu-link {{ request('tab') === 'protocol-type' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Protocol Type</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'billing-status']) }}" class="isp-submenu-link {{ request('tab') === 'billing-status' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Billing Status</span>
                        </a>
                    @endif
                    @if($can('packages.view'))
                        <a href="{{ route('packages.index') }}" class="isp-submenu-link {{ request()->routeIs('packages.*') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Package</span>
                        </a>
                    @endif
                    @if($can('settings.manage'))
                        <a href="{{ route('system.settings', ['tab' => 'district']) }}" class="isp-submenu-link {{ request('tab') === 'district' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>District</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" class="isp-submenu-link {{ request('tab') === 'upazila' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Upazila</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- 2. CLIENT (Screenshot 2) --}}
        @if($can('clients.view') || $can('clients.manage') \vert{}\vert{}$can('requests.manage'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuClient" aria-expanded="{{ $isClientOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-person-lines-fill"></i> <span>Client</span></span>
                    <i class="bi bi-caret-down-fill small opacity-75"></i>
                </button>
                <div class="collapse {{ $isClientOpen ? 'show' : '' }} isp-submenu" id="menuClient">
                    @if($can('requests.manage'))
                        <a href="{{ route('requests.index') }}" class="isp-submenu-link {{ request()->routeIs('requests.*') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>New Request</span>
                        </a>
                    @endif
                    @if($can('clients.manage'))
                        <a href="{{ route('clients.create') }}" class="isp-submenu-link {{ request()->routeIs('clients.create') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Add New</span>
                        </a>
                    @endif
                    @if($can('clients.view'))
                        <a href="{{ route('clients.index') }}" class="isp-submenu-link {{ request()->routeIs('clients.index', 'clients.show', 'clients.edit') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Client List</span>
                        </a>
                        <a href="{{ route('clients.left') }}" class="isp-submenu-link {{ request()->routeIs('clients.left') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Left Client</span>
                        </a>
                    @endif
                    @if($can('subscriptions.manage'))
                        <a href="{{ route('subscriptions.index') }}" class="isp-submenu-link {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Scheduler</span>
                        </a>
                    @endif
                    @if($can('requests.manage'))
                        <a href="{{ route('requests.create') }}" class="isp-submenu-link {{ request()->routeIs('requests.create') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Change Request</span>
                        </a>
                    @endif
                    @if($can('roles.manage'))
                        <a href="{{ route('system.roles') }}" class="isp-submenu-link {{ request()->routeIs('system.roles*') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Portal Manage</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- 3. MIKROTIK SERVER (Screenshot 3) --}}
        @if($can('mikrotik.view'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuMikrotik" aria-expanded="{{ $isMikrotikOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-hdd-rack-fill"></i> <span>Mikrotik Server</span></span>
                    <i class="bi bi-caret-down-fill small opacity-75"></i>
                </button>
                <div class="collapse {{ $isMikrotikOpen ? 'show' : '' }} isp-submenu" id="menuMikrotik">
                    <a href="{{ route('mikrotik.index') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.index', 'mikrotik.edit') ? 'active' : '' }}">
                        <i class="bi bi-record
