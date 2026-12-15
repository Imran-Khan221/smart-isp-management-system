<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Smart ISP Management System')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/smartisp.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="isp-backdrop" id="sidebarBackdrop"></div>
    <div class="isp-wrapper">
        <x-sidebar />
        <div class="isp-main">
            <x-navbar />
            @if(session()->has('impersonator_id'))
                <div class="bg-warning-subtle border-bottom border-warning px-4 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div>
                        <i class="bi bi-person-badge-fill text-warning-emphasis me-1"></i>
                        <strong>POP User Session Active:</strong>
                        Logged in as <strong>{{ auth()->user()?->name }}</strong>
                        ({{ auth()->user()?->activePop()?->name ?? 'POP' }} &bull; {{ auth()->user()?->username }})
                    </div>
                    <form action="{{ route('pops.leaveImpersonation') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-dark btn-sm py-0 px-3 rounded-pill">
                            <i class="bi bi-arrow-return-left me-1"></i>Return to Admin
                        </button>
                    </form>
                </div>
            @endif
            <main class="p-3 p-lg-4 flex-grow-1">
                <x-alert />
                @yield('content')
            </main>
            <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between gap-2">
                <span>&copy; {{ date('Y') }} <strong>SMART ISP</strong> Management System</span>
                <span>Bangladesh Broadband Operations Platform &bull; Currency: BDT (৳)</span>
            </footer>
        </div>
    </div>

    <x-confirm-modal />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/smartisp.js') }}"></script>
    @stack('scripts')
</body>
</html>
