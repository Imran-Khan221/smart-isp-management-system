<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Customer Portal - Smart ISP')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/smartisp.css') }}" rel="stylesheet">
</head>
<body>
    <div class="isp-backdrop" id="sidebarBackdrop"></div>
    <div class="isp-wrapper">
        <aside class="isp-sidebar">
            <div class="isp-sidebar-header">
                <a href="{{ route('portal.dashboard') }}" class="text-decoration-none">
                    <x-brand-logo :size="34" :showText="true" :light="true" />
                </a>
                <button type="button" class="btn btn-sm text-white-50 border-0 d-lg-none isp-sidebar-close" aria-label="Close Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            @php
                $portalMenuRow = \App\Models\Setting::where('key', 'client_portal_menus')->first();
                $portalMenusCfg = $portalMenuRow && $portalMenuRow->value ? (json_decode($portalMenuRow->value, true) ?: []) : [];
                $portalMenuOn = fn (string $k) => ! array_key_exists($k, $portalMenusCfg) || (bool) $portalMenusCfg[$k];
            @endphp
            <nav class="isp-sidebar-nav pt-3">
                <div class="isp-nav-section">My Account Portal</div>
                @if($portalMenuOn('dashboard'))
                    <a href="{{ route('portal.dashboard') }}" class="isp-nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2"></i> <span>Dashboard</span>
                    </a>
                @endif
                @if($portalMenuOn('profile'))
                    <a href="{{ route('portal.profile') }}" class="isp-nav-link {{ request()->routeIs('portal.profile') ? 'active' : '' }}">
                        <i class="bi bi-person-vcard"></i> <span>My Profile</span>
                    </a>
                @endif
                @if($portalMenuOn('package'))
                    <a href="{{ route('portal.package') }}" class="isp-nav-link {{ request()->routeIs('portal.package') ? 'active' : '' }}">
                        <i class="bi bi-speedometer"></i> <span>Package &amp; Plan</span>
                    </a>
                @endif
                @if($portalMenuOn('invoices'))
                    <a href="{{ route('portal.invoices') }}" class="isp-nav-link {{ request()->routeIs('portal.invoices*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-text"></i> <span>My Invoices</span>
                    </a>
                @endif
                @if($portalMenuOn('payments'))
                    <a href="{{ route('portal.payments') }}" class="isp-nav-link {{ request()->routeIs('portal.payments*') ? 'active' : '' }}">
                        <i class="bi bi-wallet2"></i> <span>Payment History</span>
                    </a>
                @endif
                @if($portalMenuOn('tickets'))
                    <a href="{{ route('portal.tickets') }}" class="isp-nav-link {{ request()->routeIs('portal.tickets*') ? 'active' : '' }}">
                        <i class="bi bi-life-preserver"></i> <span>Support Tickets</span>
                    </a>
                @endif
            </nav>
        </aside>

        <div class="isp-main">
            <x-navbar />
            <main class="p-3 p-lg-4 flex-grow-1">
                <x-alert />
                @yield('content')
            </main>
            <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between gap-2">
                <span>&copy; {{ date('Y') }} <strong>SMART ISP</strong> Customer Self-Service Portal</span>
                <a href="{{ route('portal.tickets') }}" class="text-decoration-none fw-semibold">Need help? Open a Support Ticket</a>
            </footer>
        </div>
    </div>

    <x-confirm-modal />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/smartisp.js') }}"></script>
    @stack('scripts')
</body>
</html>
