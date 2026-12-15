@php
    $user = auth()->user();
    $unreadCount = $user ? $user->appNotifications()->whereNull('read_at')->count() : 0;
    $recentNotifications = $user ? $user->appNotifications()->take(5)->get() : collect();
    $isPopUser = $user && $user->isPopUser();
    $activePop = $isPopUser ? $user->activePop() : null;
    $onlineMonitoringCount = ($user && $user->isStaff() && $user->hasPermission('mikrotik.view'))
        ? \App\Models\Client::where('status', 'active')
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $activePop?->id ?? 0))
            ->count()
        : 0;
@endphp

<header class="isp-navbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <button type="button" id="sidebarToggleBtn" class="btn btn-outline-secondary btn-sm" aria-label="Toggle Sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>

        @if($user && $user->isStaff() && $user->hasPermission('clients.view'))
            <form action="{{ route('clients.index') }}" method="GET" class="d-none d-md-flex" style="width: 280px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Quick search client ID, phone..." value="{{ request('search') }}">
                </div>
            </form>
        @endif
    </div>

    <div class="d-flex align-items-center gap-2">
        @if($isPopUser && $activePop)
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle d-none d-md-inline-flex align-items-center gap-1 px-2 py-1">
                <i class="bi bi-diagram-3-fill"></i> POP: {{ $activePop->name }} ({{ number_format((float) $activePop->commission_percent, 0) }}%)
            </span>
        @endif

        @if($user && $user->isStaff() && $user->hasPermission('mikrotik.view'))
            <a href="{{ route('mikrotik.connections') }}"
               class="btn btn-sm btn-outline-success d-none d-sm-inline-flex align-items-center gap-2 rounded-pill px-3 fw-semibold"
               title="Click to monitor all online clients">
                <span class="rounded-circle bg-success d-inline-block" style="width: 8px; height: 8px;"></span>
                <span>Online Client Monitoring</span>
                <span class="badge bg-success text-white rounded-pill">{{ $onlineMonitoringCount }}</span>
            </a>
        @endif

        {{-- Notifications Dropdown --}}
        <div class="dropdown">
            <button class="btn btn-light btn-sm position-relative border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bell fs-6"></i>
                @if($unreadCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        {{ $unreadCount }}
                    </span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0" style="width: 320px;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                    <span class="fw-bold small">Notifications</span>
                    <a href="{{ route('notifications.index') }}" class="small text-decoration-none">View All</a>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($recentNotifications as $notif)
                        <form action="{{ route('notifications.read', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="list-group-item list-group-item-action py-2 px-3 {{ $notif->read_at ? '' : 'bg-primary-subtle bg-opacity-10' }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small text-dark">{{ $notif->title }}</span>
                                    @if(!$notif->read_at)<span class="badge bg-primary rounded-circle p-1"></span>@endif
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.76rem;">{{ $notif->message }}</div>
                            </button>
                        </form>
                    @empty
                        <div class="p-3 text-center text-muted small">No notifications yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <x-profile-dropdown />
    </div>
</header>
