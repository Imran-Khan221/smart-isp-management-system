<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Smart ISP Management System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; margin: 0; overflow-x: hidden; }
        .isp-shell { display: flex; min-height: 100vh; width: 100%; }
        .isp-sidebar { width: 245px; min-width: 245px; max-width: 245px; background: #ffffff; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; position: fixed; top: 0; bottom: 0; left: 0; z-index: 1040; overflow-y: auto; transition: transform .25s ease; }
        .isp-sidebar-header { background: #16324f; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; min-height: 58px; }
        .isp-sidebar-search { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
        .isp-sidebar-nav { padding: 8px 0; flex: 1; }
        .isp-nav-link { display: flex; align-items: center; gap: 10px; padding: 9px 16px; font-size: 13.5px; font-weight: 600; color: #16324f; text-decoration: none; border-left: 3px solid transparent; }
        .isp-nav-link:hover { background: #f1f5f9; color: #0f172a; }
        .isp-nav-link.active { background: #16324f; color: #ffffff !important; border-left-color: #38bdf8; }
        .isp-main-wrap { margin-left: 245px; width: calc(100% - 245px); min-height: 100vh; display: flex; flex-direction: column; }
        .isp-topbar { height: 58px; background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 0 20px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 1030; }
        .isp-content { padding: 18px 20px; flex: 1; width: 100%; }
        .saas-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,.04); }
        .saas-card-header { padding: 12px 16px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; }
        .btn-navy { background: #16324f; color: #fff; border: none; }
        .btn-navy:hover { background: #0d2136; color: #fff; }
        @media (max-width: 991.98px) {
            .isp-sidebar { transform: translateX(-100%); }
            .isp-sidebar.open { transform: translateX(0); }
            .isp-main-wrap { margin-left: 0; width: 100%; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="isp-shell">
    @include('components.sidebar')

    <div class="isp-main-wrap">
        <header class="isp-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light btn-sm border d-lg-none" onclick="document.querySelector('.isp-sidebar').classList.toggle('open')">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <form action="{{ route('clients.index') }}" method="GET" class="d-none d-sm-block" style="width: 270px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Quick search client ID, phone...">
                    </div>
                </form>
            </div>

            <div class="d-flex align-items-center gap-3 small">
                <span class="badge bg-info-subtle text-primary border border-info-subtle px-2 py-1">
                    <i class="bi bi-router me-1"></i> MikroTik: DEMO MODE
                </span>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm border d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <span class="badge rounded-circle bg-primary">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                        <span class="fw-semibold">{{ auth()->user()->name ?? 'Admin' }}</span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end small shadow-sm">
                        <li><span class="dropdown-item-text text-muted">{{ auth()->user()->email ?? '' }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="isp-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.getElementById('sidebarMenuSearch')?.addEventListener('keyup', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.isp-sidebar-nav .isp-nav-link, .isp-sidebar-nav .isp-submenu-link').forEach(el => {
        el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
@stack('scripts')
</body>
</html>
