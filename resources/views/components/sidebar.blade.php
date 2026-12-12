@php
    $user = auth()->user();
    $can = fn (string $perm) => $user && $user->hasPermission($perm);
@endphp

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
        @if($can('dashboard.view'))
            <a href="{{ route('dashboard') }}" class="isp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
            </a>
        @endif

        @if($can('clients.view') || $can('clients.manage') || $can('requests.manage'))
            <div class="isp-nav-section">Client Management</div>
            @if($can('requests.manage'))
                <a href="{{ route('requests.index') }}" class="isp-nav-link {{ request()->routeIs('requests.*') ? 'active' : '' }}">
                    <i class="bi bi-person-plus"></i> <span>New Requests</span>
                </a>
            @endif
            @if($can('clients.manage'))
                <a href="{{ route('clients.create') }}" class="isp-nav-link {{ request()->routeIs('clients.create') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i> <span>Add Client</span>
                </a>
            @endif
            @if($can('clients.view'))
                <a href="{{ route('clients.index') }}" class="isp-nav-link {{ request()->routeIs('clients.index', 'clients.show', 'clients.edit') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> <span>Client List</span>
                </a>
                <a href="{{ route('clients.left') }}" class="isp-nav-link {{ request()->routeIs('clients.left') ? 'active' : '' }}">
                    <i class="bi bi-person-dash"></i> <span>Left Clients</span>
                </a>
            @endif
        @endif

        @if($can('packages.view') || $can('subscriptions.manage'))
            <div class="isp-nav-section">Packages &amp; Plans</div>
            @if($can('packages.view'))
                <a href="{{ route('packages.index') }}" class="isp-nav-link {{ request()->routeIs('packages.*') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i> <span>Internet Packages</span>
                </a>
            @endif
            @if($can('subscriptions.manage'))
                <a href="{{ route('subscriptions.index') }}" class="isp-nav-link {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
                    <i class="bi bi-arrow-repeat"></i> <span>Subscriptions</span>
                </a>
            @endif
        @endif

        @if($can('invoices.view'))
            <div class="isp-nav-section">Billing &amp; Accounts</div>
            <a href="{{ route('billing.index') }}" class="isp-nav-link {{ request()->routeIs('billing.index', 'billing.show') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> <span>Billing List</span>
            </a>
            <a href="{{ route('billing.payments') }}" class="isp-nav-link {{ request()->routeIs('billing.payments', 'billing.receipt') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> <span>Daily Bill Collection</span>
            </a>
        @endif

        @if($can('mikrotik.view'))
            <div class="isp-nav-section">MikroTik &amp; Network</div>
            <a href="{{ route('mikrotik.index') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.index', 'mikrotik.edit') ? 'active' : '' }}">
                <i class="bi bi-router"></i> <span>MikroTik Servers</span>
            </a>
            <a href="{{ route('mikrotik.connections') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.connections') ? 'active' : '' }}">
                <i class="bi bi-broadcast-pin"></i> <span>Active Connections</span>
            </a>
            @if($can('mikrotik.manage'))
                <a href="{{ route('mikrotik.backups') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.backups') ? 'active' : '' }}">
                    <i class="bi bi-hdd-stack"></i> <span>Server Backup</span>
                </a>
                <a href="{{ route('mikrotik.import') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.import') ? 'active' : '' }}">
                    <i class="bi bi-cloud-download"></i> <span>Import From MikroTik</span>
                </a>
                <a href="{{ route('mikrotik.bulkImport') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.bulkImport') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-spreadsheet"></i> <span>Bulk Clients Import</span>
                </a>
            @endif
            <a href="{{ route('mikrotik.logs') }}" class="isp-nav-link {{ request()->routeIs('mikrotik.logs') ? 'active' : '' }}">
                <i class="bi bi-terminal"></i> <span>Router Logs</span>
            </a>
        @endif

        @if($can('tickets.view'))
            <div class="isp-nav-section">Support &amp; Ticketing</div>
            <a href="{{ route('support.index') }}" class="isp-nav-link {{ request()->routeIs('support.index', 'support.show') ? 'active' : '' }}">
                <i class="bi bi-headset"></i> <span>Client Support</span>
            </a>
            @if($can('tickets.manage'))
                <a href="{{ route('support.categories') }}" class="isp-nav-link {{ request()->routeIs('support.categories') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i> <span>Support Category</span>
                </a>
            @endif
            <a href="{{ route('support.history') }}" class="isp-nav-link {{ request()->routeIs('support.history') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> <span>Support History</span>
            </a>
        @endif

        @if($can('pops.manage') || $can('employees.manage') || $can('tasks.view'))
            <div class="isp-nav-section">Operations &amp; HR</div>
            @if($can('pops.manage'))
                <a href="{{ route('pops.index') }}" class="isp-nav-link {{ request()->routeIs('pops.index') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i> <span>POP Management</span>
                </a>
                <a href="{{ route('pops.diagram') }}" class="isp-nav-link {{ request()->routeIs('pops.diagram') ? 'active' : '' }}">
                    <i class="bi bi-bezier2"></i> <span>Network Diagram</span>
                </a>
            @endif
            @if($can('employees.manage'))
                <a href="{{ route('employees.index') }}" class="isp-nav-link {{ request()->routeIs('employees.index', 'employees.edit') ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i> <span>HR &amp; Employees</span>
                </a>
                <a href="{{ route('employees.leaves') }}" class="isp-nav-link {{ request()->routeIs('employees.leaves') ? 'active' : '' }}">
                    <i class="bi bi-calendar-check"></i> <span>Leave Management</span>
                </a>
            @endif
            @if($can('employees.manage') || $can('tasks.view'))
                <a href="{{ route('employees.tasks') }}" class="isp-nav-link {{ request()->routeIs('employees.tasks') ? 'active' : '' }}">
                    <i class="bi bi-list-task"></i> <span>{{ $can('employees.manage') ? 'Task Management' : 'My Technical Tasks' }}</span>
                </a>
            @endif
        @endif

        @if($can('reports.view') || $can('roles.manage') || $can('logs.view') || $can('settings.manage'))
            <div class="isp-nav-section">Reports &amp; System</div>
            @if($can('reports.view'))
                <a href="{{ route('reports.index') }}" class="isp-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line"></i> <span>Reports &amp; Analytics</span>
                </a>
            @endif
            @if($can('roles.manage'))
                <a href="{{ route('system.roles') }}" class="isp-nav-link {{ request()->routeIs('system.roles*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i> <span>Roles &amp; Permissions</span>
                </a>
            @endif
            @if($can('logs.view'))
                <a href="{{ route('system.logs') }}" class="isp-nav-link {{ request()->routeIs('system.logs') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> <span>Activity Logs</span>
                </a>
            @endif
            @if($can('settings.manage'))
                <a href="{{ route('system.settings') }}" class="isp-nav-link {{ request()->routeIs('system.settings*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i> <span>Configuration</span>
                </a>
            @endif
        @endif
    </nav>
</aside>
