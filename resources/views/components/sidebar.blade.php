@php
    $user = auth()->user();
    $can = fn (string $perm) => $user && $user->hasPermission($perm);
    $isPopUser = $user && $user->isPopUser();
    $activePop = $isPopUser ? $user->activePop() : null;

    // Active menu states for collapsible groups
    $systemSetupTabs = ['company-setup', 'payment-gateways', 'email-setup', 'system-setup', 'general'];
    $isSystemOpen = request()->routeIs('system.appUsers*', 'system.roles*', 'system.logs') || (request()->routeIs('system.settings*') && in_array(request('tab', 'system-setup'), $systemSetupTabs, true));
    $isConfigOpen = (request()->routeIs('pops.index', 'pops.diagram', 'packages.*') || (request()->routeIs('system.settings*') && !in_array(request('tab', 'system-setup'), $systemSetupTabs, true))) && !in_array(request('tab'), ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);
    $isPopMenuOpen = in_array(request('tab'), ['pop-package', 'tariff-config', 'add-pop', 'pop-list', 'pop-funding', 'pgw-payments', 'pgw-settlement', 'pop-notice']);
    $isClientOpen = request()->routeIs('requests.*', 'clients.*', 'subscriptions.*');
    $isMikrotikOpen = request()->routeIs('mikrotik.*');
    $isBillingOpen = request()->routeIs('billing.*');
    $isSupportOpen = request()->routeIs('support.*');
    $isHrOpen = request()->routeIs('employees.*');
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
        font-weight: 700;
        color: #16324f !important;
        text-align: left;
        cursor: pointer;
        transition: background 0.15s;
    }
    .isp-menu-group-btn:hover {
        background: #e2e8f0;
        color: #0f172a !important;
    }
    .isp-menu-group-btn .menu-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .isp-submenu {
        background: #f1f5f9 !important;
        padding: 4px 0;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .isp-submenu-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 16px 8px 34px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a !important;
        text-decoration: none;
        transition: all 0.15s;
    }
    .isp-submenu-link:hover {
        background: #e2e8f0 !important;
        color: #000000 !important;
    }
    .isp-submenu-link.active {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-weight: 600;
        border-left: 3px solid #38bdf8;
    }
    .isp-submenu-link i {
        font-size: 11px;
        color: #334155 !important;
    }
    .isp-submenu-link.active i {
        color: #ffffff !important;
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

        {{-- 1. CONFIGURATION --}}
        @if(($can('pops.manage') && !$isPopUser) or $can('packages.view') or $can('settings.manage'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuConfiguration" aria-expanded="{{ $isConfigOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-gear-fill"></i> <span>Configuration</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isConfigOpen ? 'show' : '' }} isp-submenu" id="menuConfiguration">
                    @if($isPopUser)
                        @if($can('settings.manage'))
                            <a href="{{ route('system.settings', ['tab' => 'zone']) }}" class="isp-submenu-link {{ request()->routeIs('system.settings') && request('tab', 'zone') === 'zone' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Zone</span>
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
                            <a href="{{ route('system.settings', ['tab' => 'department']) }}" class="isp-submenu-link {{ request('tab') === 'department' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Department</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'designation']) }}" class="isp-submenu-link {{ request('tab') === 'designation' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Designation</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'sub-zone']) }}" class="isp-submenu-link {{ request('tab') === 'sub-zone' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Sub Zone</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'box']) }}" class="isp-submenu-link {{ request('tab') === 'box' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Box</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'device']) }}" class="isp-submenu-link {{ request('tab') === 'device' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Device</span>
                            </a>
                        @endif
                    @else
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
                            <a href="{{ route('system.settings', ['tab' => 'department']) }}" class="isp-submenu-link {{ request('tab') === 'department' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Department</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'designation']) }}" class="isp-submenu-link {{ request('tab') === 'designation' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Designation</span>
                            </a>
                            <a href="{{ route('system.settings', ['tab' => 'device']) }}" class="isp-submenu-link {{ request('tab') === 'device' ? 'active' : '' }}">
                                <i class="bi bi-record-circle"></i> <span>Device</span>
                            </a>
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
                    @endif
                </div>
            </div>
        @endif

        {{-- 2. CLIENT --}}
        @if($can('clients.view') or $can('clients.manage') or $can('requests.manage'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuClient" aria-expanded="{{ $isClientOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-person-lines-fill"></i> <span>Client</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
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

        {{-- 3. BILLING --}}
        @if($can('invoices.view'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuBilling" aria-expanded="{{ $isBillingOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-receipt"></i> <span>Billing</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isBillingOpen ? 'show' : '' }} isp-submenu" id="menuBilling">
                    <a href="{{ route('billing.index') }}" class="isp-submenu-link {{ request()->routeIs('billing.index', 'billing.show') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Billing List</span>
                    </a>
                    <a href="{{ route('billing.payments') }}" class="isp-submenu-link {{ request()->routeIs('billing.payments', 'billing.receipt') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Daily Bill Collection</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- 4. MIKROTIK SERVER --}}
        @if($can('mikrotik.view'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuMikrotik" aria-expanded="{{ $isMikrotikOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-hdd-rack-fill"></i> <span>Mikrotik Server</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isMikrotikOpen ? 'show' : '' }} isp-submenu" id="menuMikrotik">
                    <a href="{{ route('mikrotik.index') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.index', 'mikrotik.edit') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Server</span>
                    </a>
                    @if($can('mikrotik.manage'))
                        <a href="{{ route('mikrotik.backups') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.backups') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Server Backup</span>
                        </a>
                    @endif
                    @if($can('mikrotik.manage') || ($isPopUser && $can('clients.manage')))
                        <a href="{{ route('mikrotik.import') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.import') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Import From Mikrotik</span>
                        </a>
                        <a href="{{ route('mikrotik.bulkImport') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.bulkImport') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Bulk Clients Import</span>
                        </a>
                    @endif
                    <a href="{{ route('mikrotik.connections') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.connections') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Online Client Monitoring</span>
                    </a>
                    <a href="{{ route('mikrotik.logs') }}" class="isp-submenu-link {{ request()->routeIs('mikrotik.logs') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Router Logs</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- 5. HR & PAYROLL --}}
        @if($can('employees.manage') or $can('tasks.view'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuHr" aria-expanded="{{ $isHrOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-person-vcard-fill"></i> <span>HR &amp; Payroll</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isHrOpen ? 'show' : '' }} isp-submenu" id="menuHr">
                    @if($can('employees.manage'))
                        <a href="{{ route('employees.index', ['tab' => 'department']) }}" class="isp-submenu-link {{ request('tab') === 'department' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Department</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'payhead']) }}" class="isp-submenu-link {{ request('tab') === 'payhead' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Payhead</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'payroll']) }}" class="isp-submenu-link {{ request('tab') === 'payroll' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Payroll</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'position']) }}" class="isp-submenu-link {{ request('tab') === 'position' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Position</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'payslip']) }}" class="isp-submenu-link {{ request('tab') === 'payslip' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Payslip</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'add']) }}" class="isp-submenu-link {{ request('tab') === 'add' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Add Employee</span>
                        </a>
                        <a href="{{ route('employees.index') }}" class="isp-submenu-link {{ request()->routeIs('employees.index', 'employees.edit') && !request('tab') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Employee List</span>
                        </a>
                        <a href="{{ route('employees.index', ['tab' => 'salary-sheet']) }}" class="isp-submenu-link {{ request('tab') === 'salary-sheet' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Salary Sheet</span>
                        </a>
                        <a href="{{ route('employees.leaves', ['tab' => 'resign-rule']) }}" class="isp-submenu-link {{ request('tab') === 'resign-rule' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Resign Rule</span>
                        </a>
                        <a href="{{ route('employees.leaves', ['tab' => 'resignation']) }}" class="isp-submenu-link {{ request('tab') === 'resignation' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Resignation</span>
                        </a>
                        <a href="{{ route('employees.leaves', ['tab' => 'rejoin']) }}" class="isp-submenu-link {{ request('tab') === 'rejoin' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Rejoin</span>
                        </a>
                        <a href="{{ route('employees.leaves') }}" class="isp-submenu-link {{ request()->routeIs('employees.leaves') && !request('tab') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Attendance</span>
                        </a>
                    @endif
                    <a href="{{ route('employees.tasks') }}" class="isp-submenu-link {{ request()->routeIs('employees.tasks') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>{{ $can('employees.manage') ? 'Task Management' : 'My Technical Tasks' }}</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- 6. POP (Reference Screenshot with 8 Sub-Tabs) --}}
        @if($can('pops.manage'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuPopModule" aria-expanded="{{ $isPopMenuOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-people-fill"></i> <span>{{ $isPopUser ? 'POP Account & Fund' : 'POP' }}</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isPopMenuOpen ? 'show' : '' }} isp-submenu" id="menuPopModule">
                    @if(!$isPopUser)
                        <a href="{{ route('pops.index', ['tab' => 'pop-package']) }}" class="isp-submenu-link {{ request('tab') === 'pop-package' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Package</span>
                        </a>
                        <a href="{{ route('pops.index', ['tab' => 'tariff-config']) }}" class="isp-submenu-link {{ request('tab') === 'tariff-config' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Tariff Config</span>
                        </a>
                        <a href="{{ route('pops.index', ['tab' => 'add-pop']) }}" class="isp-submenu-link {{ request('tab') === 'add-pop' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Add POP</span>
                        </a>
                    @endif
                    <a href="{{ route('pops.index', ['tab' => 'pop-list']) }}" class="isp-submenu-link {{ request('tab') === 'pop-list' ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>{{ $isPopUser ? 'My POP Summary' : 'POP List' }}</span>
                    </a>
                    <a href="{{ route('pops.index', ['tab' => 'pop-funding']) }}" class="isp-submenu-link {{ request('tab') === 'pop-funding' ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>{{ $isPopUser ? 'Fund History' : 'POP Funding' }}</span>
                    </a>
                    <a href="{{ route('pops.index', ['tab' => 'pgw-payments']) }}" class="isp-submenu-link {{ request('tab') === 'pgw-payments' ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Client PGW Payments</span>
                    </a>
                    <a href="{{ route('pops.index', ['tab' => 'pgw-settlement']) }}" class="isp-submenu-link {{ request('tab') === 'pgw-settlement' ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>PGW Transaction Settlement</span>
                    </a>
                    <a href="{{ route('pops.index', ['tab' => 'pop-notice']) }}" class="isp-submenu-link {{ request('tab') === 'pop-notice' ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>POP Notice</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Support & Ticketing --}}
        @if($can('tickets.view'))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuSupport" aria-expanded="{{ $isSupportOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-headset"></i> <span>Support &amp; Ticketing</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isSupportOpen ? 'show' : '' }} isp-submenu" id="menuSupport">
                    <a href="{{ route('support.index') }}" class="isp-submenu-link {{ request()->routeIs('support.index', 'support.show') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Client Support</span>
                    </a>
                    @if($can('tickets.manage'))
                        <a href="{{ route('support.categories') }}" class="isp-submenu-link {{ request()->routeIs('support.categories') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Support Category</span>
                        </a>
                    @endif
                    <a href="{{ route('support.history') }}" class="isp-submenu-link {{ request()->routeIs('support.history') ? 'active' : '' }}">
                        <i class="bi bi-record-circle"></i> <span>Support History</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Reports & Analytics --}}
        @if($can('reports.view'))
            <a href="{{ route('reports.index') }}" class="isp-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i> <span>Reports &amp; Analytics</span>
            </a>
        @endif

        {{-- System --}}
        @if(!$isPopUser && ($can('roles.manage') || $can('settings.manage') || $can('logs.view')))
            <div class="isp-menu-group">
                <button type="button" class="isp-menu-group-btn isp-nav-link" data-bs-toggle="collapse" data-bs-target="#menuSystem" aria-expanded="{{ $isSystemOpen ? 'true' : 'false' }}">
                    <span class="menu-left"><i class="bi bi-gear-wide-connected"></i> <span>System</span></span>
                    <i class="bi bi-caret-down-fill small"></i>
                </button>
                <div class="collapse {{ $isSystemOpen ? 'show' : '' }} isp-submenu" id="menuSystem">
                    @if($can('roles.manage'))
                        <a href="{{ route('system.appUsers') }}" class="isp-submenu-link {{ request()->routeIs('system.appUsers*', 'system.roles*') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>App Users</span>
                        </a>
                    @endif
                    @if($can('settings.manage'))
                        <a href="{{ route('system.settings', ['tab' => 'company-setup']) }}" class="isp-submenu-link {{ request('tab') === 'company-setup' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Company SetUp</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'payment-gateways']) }}" class="isp-submenu-link {{ request('tab') === 'payment-gateways' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Payment Gateways</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'email-setup']) }}" class="isp-submenu-link {{ request('tab') === 'email-setup' ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>EMail SetUp</span>
                        </a>
                        <a href="{{ route('system.settings', ['tab' => 'system-setup']) }}" class="isp-submenu-link {{ request()->routeIs('system.settings*') && in_array(request('tab', 'system-setup'), ['system-setup', 'general'], true) ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>System SetUp</span>
                        </a>
                    @endif
                    @if($can('logs.view'))
                        <a href="{{ route('system.logs') }}" class="isp-submenu-link {{ request()->routeIs('system.logs') ? 'active' : '' }}">
                            <i class="bi bi-record-circle"></i> <span>Activity Logs</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </nav>
</aside>
