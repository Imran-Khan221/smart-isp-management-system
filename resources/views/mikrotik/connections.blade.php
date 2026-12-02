@extends('layouts.app')

@section('title', 'Active Connections & Bandwidth - MikroTik')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Active Connections' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Active PPPoE Connections &amp; Bandwidth</h4>
        <div class="text-muted small">{{ $sessionData['message'] }}</div>
    </div>
    <form method="GET" class="d-flex gap-2">
        <select name="server_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach($servers as $srv)
                <option value="{{ $srv->id }}" @selected($selectedServer?->id === $srv->id)>{{ $srv->name }} ({{ strtoupper($srv->mode) }})</option>
            @endforeach
        </select>
    </form>
</div>

@if(!empty($sessionData['simulated']))
    <div class="alert alert-warning border-0 shadow-sm small mb-3">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>Simulated Demo Mode:</strong> The active sessions and Rx/Tx throughput values below are simulated from assigned clients for demonstration purposes.
    </div>
@endif

<div class="saas-card mb-4">
    <div class="saas-card-header">
        <h6 class="fw-bold mb-0">Active PPPoE Sessions ({{ count($sessionData['sessions']) }})</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>PPPoE Username</th>
                    <th>Client</th>
                    <th>IP Address</th>
                    <th>Caller ID (MAC)</th>
                    <th>Profile</th>
                    <th>Uptime</th>
                    <th>Rx / Tx</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessionData['sessions'] as $s)
                    <tr>
                        <td><code>{{ $s['name'] }}</code></td>
                        <td>{{ $s['client_name'] }} <span class="text-muted">({{ $s['customer_id'] }})</span></td>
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
                    <tr><td colspan="7"><x-empty-state title="No active sessions returned" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">Assigned PPPoE Client Accounts</h6></div>
    <div class="table-responsive">
        <table class="table table-hover small mb-0">
            <thead class="table-light"><tr><th>Customer ID</th><th>Name</th><th>PPPoE Username</th><th>Package</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($pppoeClients as $c)
                    <tr>
                        <td><a href="{{ route('clients.show', $c) }}">{{ $c->customer_id }}</a></td>
                        <td>{{ $c->name }}</td>
                        <td><code>{{ $c->pppoe_username ?: '-' }}</code></td>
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
