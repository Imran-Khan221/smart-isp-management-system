@php
    $user = auth()->user();
    $unreadCount = $user ? $user->appNotifications()->whereNull('read_at')->count() : 0;
    $recentNotifications = $user ? $user->appNotifications()->take(5)->get() : collect();
    $isPopUser = $user && $user->isPopUser();
    $activePop = $isPopUser ? $user->activePop() : null;
    $onlineMonitoringCount = ($user && $user->isStaff() && $user->hasPermission('mikrotik.view'))
        ? \App\Models\Client::where('is_online', true)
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
            <div class="position-relative" id="navQuickSearchBox" style="width: 300px; max-width: 100%;">
                <form action="{{ route('clients.index') }}" method="GET" id="navQuickSearchForm" autocomplete="off">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               name="search"
                               id="navQuickSearchInput"
                               class="form-control bg-light border-start-0"
                               placeholder="Quick search client ID, PPPoE, phone, name..."
                               value="{{ request('search') }}"
                               autocomplete="off">
                    </div>
                </form>
                <div id="navQuickSearchResults"
                     class="position-absolute start-0 mt-1 bg-white border rounded shadow-lg d-none"
                     style="width: 380px; max-width: 92vw; max-height: 400px; overflow-y: auto; z-index: 1060;">
                </div>
            </div>
        @endif
    </div>

    <div class="d-flex align-items-center gap-2">
        @if($isPopUser && $activePop)
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle d-none d-md-inline-flex align-items-center gap-1 px-2 py-1">
                <i class="bi bi-diagram-3-fill"></i> POP: {{ $activePop->name }} (Tariff: {{ $activePop->tariff_name ?: 'Default' }})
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

@if($user && $user->isStaff() && $user->hasPermission('clients.view'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('navQuickSearchInput');
    const dropdown = document.getElementById('navQuickSearchResults');
    const wrapper = document.getElementById('navQuickSearchBox');
    const form = document.getElementById('navQuickSearchForm');
    if (!input || !dropdown || !wrapper) return;

    const searchEndpoint = @json(route('clients.quickSearch'));
    let timer = null;
    let currentItems = [];
    let activeIdx = -1;

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const renderResults = (items, query) => {
        currentItems = items || [];
        activeIdx = -1;
        if (!query) {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            return;
        }
        if (currentItems.length === 0) {
            dropdown.innerHTML = `<div class="p-3 text-center text-muted small">No user found for "<strong>${esc(query)}</strong>"</div>`;
            dropdown.classList.remove('d-none');
            return;
        }

        let html = '<div class="list-group list-group-flush">';
        currentItems.forEach((c, idx) => {
            const dot = c.is_online
                ? '<span class="badge bg-success rounded-pill" style="font-size:10px;">Online</span>'
                : '<span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size:10px;">Offline</span>';
            const statusBadge = c.status === 'active'
                ? '<span class="badge bg-primary-subtle text-primary" style="font-size:10px;">Active</span>'
                : `<span class="badge bg-warning-subtle text-dark" style="font-size:10px;">${esc(c.status)}</span>`;
            const dueHtml = Number(c.due_amount) > 0
                ? `<span class="text-danger fw-semibold ms-2">Due: ৳${Number(c.due_amount).toFixed(0)}</span>`
                : '';
            const pppoe = c.pppoe_username ? ` &bull; <code>${esc(c.pppoe_username)}</code>` : '';

            html += `<a href="${esc(c.url)}" class="list-group-item list-group-item-action py-2 px-3 nav-qs-item" data-idx="${idx}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="text-truncate">
                        <span class="badge bg-dark text-white me-1">${esc(c.customer_id)}</span>
                        <span class="fw-bold text-dark small">${esc(c.name)}</span>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">${dot}${statusBadge}</div>
                </div>
                <div class="text-muted mt-1" style="font-size: 11px;">
                    <i class="bi bi-telephone"></i> ${esc(c.phone)}${pppoe} &bull; ${esc(c.package)}${dueHtml}
                </div>
            </a>`;
        });
        html += `<a href="${esc(form.action)}?search=${encodeURIComponent(query)}" class="list-group-item list-group-item-action text-center small fw-semibold text-primary bg-light py-2">
            View all matches in Client List &rarr;
        </a></div>`;

        dropdown.innerHTML = html;
        dropdown.classList.remove('d-none');
    };

    const runQuery = (q) => {
        const trimmed = q.trim();
        if (!trimmed) {
            renderResults([], '');
            return;
        }
        fetch(`${searchEndpoint}?q=${encodeURIComponent(trimmed)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.ok ? r.json() : { results: [] })
        .then(data => renderResults(data.results || [], trimmed))
        .catch(() => renderResults([], ''));
    };

    input.addEventListener('input', function () {
        clearTimeout(timer);
        const val = this.value;
        timer = setTimeout(() => runQuery(val), 180);
    });

    input.addEventListener('focus', function () {
        if (this.value.trim().length > 0 && currentItems.length > 0) {
            dropdown.classList.remove('d-none');
        } else if (this.value.trim().length > 0) {
            runQuery(this.value);
        }
    });

    input.addEventListener('keydown', function (e) {
        const items = dropdown.querySelectorAll('.nav-qs-item');
        if (e.key === 'ArrowDown' && items.length > 0) {
            e.preventDefault();
            activeIdx = (activeIdx + 1) % items.length;
            items.forEach((el, i) => el.classList.toggle('active', i === activeIdx));
        } else if (e.key === 'ArrowUp' && items.length > 0) {
            e.preventDefault();
            activeIdx = (activeIdx - 1 + items.length) % items.length;
            items.forEach((el, i) => el.classList.toggle('active', i === activeIdx));
        } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
            e.preventDefault();
            window.location.href = items[activeIdx].href;
        } else if (e.key === 'Enter' && currentItems.length === 1) {
            e.preventDefault();
            window.location.href = currentItems[0].url;
        } else if (e.key === 'Escape') {
            dropdown.classList.add('d-none');
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrapper.contains(e.target)) {
            dropdown.classList.add('d-none');
        }
    });
});
</script>
@endif
