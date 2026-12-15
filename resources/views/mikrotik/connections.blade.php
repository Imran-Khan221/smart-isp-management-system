@extends('layouts.app')

@section('title', 'Online Client Monitoring - Smart ISP')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Online Client Monitoring' => null]" />

@php
    $sessions = $sessionData['sessions'] ?? [];
    $totalRx = collect($sessions)->sum(fn ($s) => (float) ($s['rx_mbps'] ?? 0));
    $totalTx = collect($sessions)->sum(fn ($s) => (float) ($s['tx_mbps'] ?? 0));
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">
            <span class="rounded-circle bg-success d-inline-block me-2" style="width: 11px; height: 11px;"></span>
            Online Client Monitoring
        </h4>
        <div class="text-muted small">{{ $sessionData['message'] }}</div>
    </div>
    <form method="GET" action="{{ route('mikrotik.connections') }}" class="d-flex flex-wrap align-items-center gap-2">
        <input type="text" name="search" id="onlineMonitorSearch" class="form-control form-control-sm" style="width: 210px;" placeholder="Search user, IP, MAC..." value="{{ request('search') }}">
        <select name="server_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
            <option value="all" @selected(!$selectedServer)>All Routers ({{ $servers->count() }})</option>
            @foreach($servers as $srv)
                <option value="{{ $srv->id }}" @selected($selectedServer?->id === $srv->id)>{{ $srv->name }}</option>
            @endforeach
        </select>
        <a href="{{ route('mikrotik.connections', request()->query()) }}" class="btn btn-navy btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </a>
    </form>
</div>

@if(!empty($sessionData['errors']))
    <div class="alert alert-warning border-0 shadow-sm small mb-3">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>RouterOS Live Connection Notice</div>
        <ul class="mb-0 ps-3">
            @foreach($sessionData['errors'] as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <div class="mt-1 text-muted">Update your router IP, API port (<code>8728</code>), and RouterOS credentials under <a href="{{ route('mikrotik.index') }}" class="fw-semibold">MikroTik Server</a> to pull live sessions.</div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="saas-card p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Total Online Users</div>
            <div class="fs-3 fw-bold text-success">{{ count($sessions) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="saas-card p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Live Download (Rx)</div>
            <div class="fs-3 fw-bold text-primary">{{ number_format($totalRx, 1) }} <span class="fs-6">Mbps</span></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="saas-card p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Live Upload (Tx)</div>
            <div class="fs-3 fw-bold text-info">{{ number_format($totalTx, 1) }} <span class="fs-6">Mbps</span></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="saas-card p-3 border-start border-4 border-dark">
            <div class="text-muted small fw-semibold">Monitored Routers</div>
            <div class="fs-3 fw-bold">{{ $selectedServer ? 1 : $servers->count() }}</div>
        </div>
    </div>
</div>

<div class="saas-card mb-4">
    <div class="saas-card-header d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-broadcast text-success me-1"></i>All Currently Online Users ({{ count($sessions) }})</h6>
        <span class="badge bg-success-subtle text-success-emphasis">Live Session Monitor</span>
    </div>
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small" id="onlineSessionsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Status</th>
                    <th>PPPoE Username</th>
                    <th>Client</th>
                    <th>Router / Server</th>
                    <th>IP Address</th>
                    <th>Caller ID (MAC)</th>
                    <th>Profile</th>
                    <th>Uptime</th>
                    <th>Rx / Tx</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $idx => $s)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><span class="badge bg-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Online</span></td>
                        <td><code>{{ $s['name'] }}</code></td>
                        <td>{{ $s['client_name'] }} <span class="text-muted">({{ $s['customer_id'] }})</span></td>
                        <td>{{ $s['server_name'] ?? ($selectedServer?->name ?? 'Core Router') }}</td>
                        <td><code>{{ $s['address'] }}</code></td>
                        <td><code>{{ $s['caller_id'] }}</code></td>
                        <td>{{ $s['profile'] }}</td>
                        <td>{{ $s['uptime'] }}</td>
                        <td>
                            @if($s['rx_mbps'] !== null)
                                <span class="text-success fw-semibold"><i class="bi bi-arrow-down"></i> {{ $s['rx_mbps'] }}M</span> /
                                <span class="text-info fw-semibold"><i class="bi bi-arrow-up"></i> {{ $s['tx_mbps'] }}M</span>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10"><x-empty-state title="No online sessions found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">Assigned PPPoE Client Accounts</h6></div>
    <div class="table-responsive">
        <table class="table table-hover small mb-0">
            <thead class="table-light"><tr><th>Customer ID</th><th>Name</th><th>PPPoE Username</th><th>POP</th><th>Package</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($pppoeClients as $c)
                    <tr>
                        <td><a href="{{ route('clients.show', $c) }}">{{ $c->customer_id }}</a></td>
                        <td>{{ $c->name }}</td>
                        <td><code>{{ $c->pppoe_username ?: '-' }}</code></td>
                        <td>{{ $c->pop?->name ?? '-' }}</td>
                        <td>{{ $c->package?->name }}</td>
                        <td><x-status-badge :status="$c->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$pppoeClients" /></div>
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
