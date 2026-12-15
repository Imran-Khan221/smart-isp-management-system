@extends('layouts.app')

@section('title', 'Online Clients Monitoring - Smart ISP')

@push('styles')
<style>
    .btn-pill-outline {
        border: 1px solid #475569;
        color: #1e293b;
        background: #fff;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .btn-pill-outline:hover, .btn-pill-outline.active {
        background: #16324f;
        color: #fff;
        border-color: #16324f;
    }
    .btn-pill-navy {
        background: #16324f;
        color: #fff;
        border: none;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-pill-navy:hover { background: #1e4268; color: #fff; }
    .mon-card {
        border-radius: 8px;
        color: #fff;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
    }
    .mon-card-blue { background: linear-gradient(135deg, #0095e8 0%, #27aae1 100%); }
    .mon-card-teal { background: linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%); }
    .mon-card-dark { background: linear-gradient(135deg, #3f4254 0%, #5e6278 100%); }
    .mon-filter-lbl {
        font-size: 10.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 3px;
        display: block;
    }
    .table-monitor-navy thead th {
        background-color: #16324f;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        border-color: #24476c;
        vertical-align: middle;
        text-align: center;
        padding: 9px 7px;
    }
    .table-monitor-navy tbody td {
        font-size: 11.5px;
        vertical-align: middle;
        text-align: center;
        white-space: nowrap;
        padding: 8px 7px;
    }
    .badge-status-connected {
        background-color: #22c55e;
        color: #fff;
        font-size: 10.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 4px;
        display: inline-block;
    }
    .badge-status-disconnected {
        background-color: #dc2626;
        color: #fff;
        font-size: 10.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 4px;
        display: inline-block;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
    <div class="d-flex align-items-baseline gap-2">
        <h4 class="fw-bold mb-0"><i class="bi bi-display me-2 text-primary"></i>Online Clients Monitoring</h4>
        <span class="text-muted small">Monitor Online Clients</span>
    </div>
    <x-breadcrumbs :items="['Client Monitoring' => route('mikrotik.connections'), 'Online Clients Monitoring' => null]" />
</div>

<div class="saas-card p-3 mb-3">
    {{-- Top 4 View Pills + Sync Clients & Servers --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('mikrotik.connections', array_merge(request()->except('page'), ['view' => 'online'])) }}"
               class="btn-pill-outline {{ $activeView === 'online' ? 'active' : '' }}">
                <i class="bi bi-list-ul"></i> Online Client Monitoring
            </a>
            <a href="{{ route('mikrotik.connections', array_merge(request()->except('page'), ['view' => 'disabled_system_enabled_mikrotik'])) }}"
               class="btn-pill-outline {{ $activeView === 'disabled_system_enabled_mikrotik' ? 'active' : '' }}">
                <i class="bi bi-list-check"></i> Disabled in system enabled in Mikrotik
            </a>
            <a href="{{ route('mikrotik.connections', array_merge(request()->except('page'), ['view' => 'enabled_system_disabled_mikrotik'])) }}"
               class="btn-pill-outline {{ $activeView === 'enabled_system_disabled_mikrotik' ? 'active' : '' }}">
                <i class="bi bi-list-ul"></i> Enabled in system disabled in Mikrotik
            </a>
            <a href="{{ route('mikrotik.connections', array_merge(request()->except('page'), ['view' => 'profile_mismatch'])) }}"
               class="btn-pill-outline {{ $activeView === 'profile_mismatch' ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> Profile Mismatch
            </a>
        </div>

        <form action="{{ route('mikrotik.syncAll') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn-pill-navy">
                <i class="bi bi-arrow-repeat"></i> Sync Clients &amp; Servers
            </button>
        </form>
    </div>

    {{-- 3 Summary Cards (Total Users, Online Users, Offline Users) --}}
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="mon-card mon-card-blue">
                <i class="bi bi-people-fill fs-1 opacity-75"></i>
                <div>
                    <div class="small fw-semibold opacity-90">Total Users</div>
                    <div class="fs-3 fw-bold lh-1">{{ $monitorStats['total_users'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mon-card mon-card-teal">
                <i class="bi bi-person-check-fill fs-1 opacity-75"></i>
                <div>
                    <div class="small fw-semibold opacity-90">Online Users</div>
                    <div class="fs-3 fw-bold lh-1">{{ $monitorStats['online_users'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mon-card mon-card-dark">
                <i class="bi bi-person-x-fill fs-1 opacity-75"></i>
                <div>
                    <div class="small fw-semibold opacity-90">Offline Users</div>
                    <div class="fs-3 fw-bold lh-1">{{ $monitorStats['offline_users'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    </div>

    @if(!empty($sessionData['errors']))
        <div class="alert alert-warning border-0 small py-2 mb-3">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>RouterOS Live Connection Notice</div>
            <ul class="mb-0 ps-3">
                @foreach($sessionData['errors'] as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <div class="mt-1 text-muted">Configure your router IP, API port (<code>8728</code>), and RouterOS credentials under <a href="{{ route('mikrotik.index') }}" class="fw-semibold">MikroTik Server</a> to pull live sessions.</div>
        </div>
    @endif

    {{-- Dropdown Filter Bar matching Screenshot --}}
    <form method="GET" action="{{ route('mikrotik.connections') }}" id="monitoringFilterForm" class="mb-3">
        <input type="hidden" name="view" value="{{ $activeView }}">
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label class="mon-filter-lbl">SERVER</label>
                <select name="server_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" @selected(!$selectedServer)>Select Server ({{ $servers->count() }})</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected($selectedServer?->id === $srv->id)>{{ $srv->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="mon-filter-lbl">SERVICE</label>
                @php $selectedSvc = strtolower((string) (request('service') ?: request('protocol'))); @endphp
                <select name="service" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Services</option>
                    @foreach($filterOptions['protocols'] as $proto)
                        <option value="{{ strtolower($proto) }}" @selected($selectedSvc === strtolower($proto))>{{ strtolower($proto) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="mon-filter-lbl">STATUS</label>
                <select name="monitor_status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    <option value="connected" @selected(in_array(request('monitor_status'), ['connected', 'online'], true))>Connected</option>
                    <option value="disconnected" @selected(in_array(request('monitor_status'), ['disconnected', 'offline'], true))>Disconnected</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="mon-filter-lbl">ZONE</label>
                <select name="zone" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($filterOptions['zones'] as $zn)
                        <option value="{{ $zn }}" @selected(request('zone') === $zn)>{{ $zn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="mon-filter-lbl">SUB ZONE</label>
                <select name="sub_zone" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($filterOptions['sub_zones'] as $sz)
                        <option value="{{ $sz }}" @selected(request('sub_zone') === $sz)>{{ $sz }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="mon-filter-lbl">BOX</label>
                <select name="box" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($filterOptions['boxes'] as $bx)
                        <option value="{{ $bx }}" @selected(request('box') === $bx)>{{ $bx }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="mon-filter-lbl">CONNECTION TYPE</label>
                <select name="connection_type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($filterOptions['connection_types'] as $ct)
                        <option value="{{ $ct }}" @selected(strtolower((string) request('connection_type')) === strtolower($ct))>{{ $ct }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }}</option>
                    @endforeach
                </select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                <input type="text" name="search" id="onlineMonitorSearch" class="form-control form-control-sm" style="width: 210px;" value="{{ request('search') }}" placeholder="Search code, name, ID...">
                @if(request()->hasAny(['server_id', 'service', 'protocol', 'monitor_status', 'zone', 'sub_zone', 'box', 'connection_type', 'search']))
                    <a href="{{ route('mikrotik.connections', ['view' => $activeView]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    {{-- Monitoring Table matching Exact Screenshot Column Order --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-monitor-navy mb-0" id="onlineSessionsTable">
            <thead>
                <tr>
                    <th>Client Code</th>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>ID/IP</th>
                    <th>Zone</th>
                    <th>Sub Zone</th>
                    <th>Box</th>
                    <th>Connection Type</th>
                    <th>Server Name</th>
                    <th>Profile</th>
                    <th>Service</th>
                    <th>IP Address</th>
                    <th>Status</th>
                    <th>Duration</th>
                    <th>Logout Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pppoeClients as $c)
                    @php
                        $isConnected = (bool) $c->is_online;
                        $secret = $c->getAttribute('mikrotik_secret');
                        $profileLabel = $secret['profile'] ?? $c->getAttribute('expected_profile') ?? ($c->package?->mikrotik_profile ?: ($c->package?->name ?? 'default'));
                        $serviceLabel = strtolower((string) ($secret['service'] ?? ($c->protocol ?: 'pppoe')));
                        $logoutDisplay = $c->last_logout_at ?: ($secret['last_logged_out'] ?? null);
                        $durationDisplay = '-';
                        if ($isConnected) {
                            $durationDisplay = $c->session_uptime ?: '0d:0h:1m:0s';
                        } elseif ($logoutDisplay) {
                            try {
                                $dt = \Carbon\Carbon::parse($logoutDisplay);
                                $diff = $dt->diff(now());
                                $totalDays = (int) $dt->diffInDays(now());
                                $durationDisplay = sprintf('%dd:%dh:%dm:%ds', $totalDays, $diff->h, $diff->i, $diff->s);
                            } catch (\Throwable) {
                                $durationDisplay = '-';
                            }
                        }
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $c->customer_id }}</td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $c->phone }}</td>
                        <td class="fw-medium">{{ $c->pppoe_username ?: $c->customer_id }}</td>
                        <td class="text-uppercase">{{ $c->zone ?: ($c->pop?->area ?? '') }}</td>
                        <td>{{ $c->sub_zone ?: '' }}</td>
                        <td>{{ $c->box ?: '' }}</td>
                        <td>{{ $c->connection_type ?: 'UTP' }}</td>
                        <td>{{ $c->server?->name ?? '-' }}</td>
                        <td>{{ $profileLabel }}</td>
                        <td>{{ $serviceLabel }}</td>
                        <td class="text-primary font-monospace">
                            @if($isConnected && $c->ip_address)
                                {{ $c->ip_address }}
                            @endif
                        </td>
                        <td>
                            @if($isConnected)
                                <span class="badge-status-connected">Connected</span>
                            @else
                                <span class="badge-status-disconnected">Disconnected</span>
                            @endif
                        </td>
                        <td class="fw-semibold {{ $isConnected ? 'text-success' : 'text-danger' }}">{{ $durationDisplay }}</td>
                        <td>{{ $logoutDisplay ?: '-' }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('clients.show', $c) }}" class="btn btn-link p-0 text-success me-1" title="Topology / Client Details{{ $c->mac_address ? ' (MAC: '.$c->mac_address.')' : '' }}">
                                <i class="bi bi-diagram-3-fill"></i>
                            </a>
                            <form action="{{ route('clients.syncMikrotik', $c) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link p-0 text-success me-1" title="Sync Session & MAC from MikroTik">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </form>
                            @if($isConnected)
                                <a href="{{ route('clients.show', $c) }}" class="btn btn-link p-0 text-success" title="Live Traffic / Session Info">
                                    <i class="bi bi-bar-chart-line-fill"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="16" class="py-4 text-muted">No monitored clients matched your selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3"><x-pagination :paginator="$pppoeClients" /></div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('onlineMonitorSearch');
    const rows = document.querySelectorAll('#onlineSessionsTable tbody tr');
    searchInput?.addEventListener('keyup', function (e) {
        if (e.key === 'Enter') return;
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});
</script>
@endpush
