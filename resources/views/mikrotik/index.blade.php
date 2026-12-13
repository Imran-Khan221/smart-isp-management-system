@extends('layouts.app')

@section('title', 'MikroTik Servers - Smart ISP')

@push('styles')
<style>
    .table-mikrotik thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        border-color: #24466b;
        padding: 11px 10px;
    }
    .table-mikrotik tbody td {
        font-size: 13px;
        text-align: center;
        vertical-align: middle;
        padding: 12px 10px;
        color: #1e293b;
    }
    .btn-pill-add {
        background-color: #16324f;
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 16px;
        font-size: 12.5px;
        font-weight: 600;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-pill-add:hover {
        background-color: #0d2136;
        color: #ffffff;
    }
    .mk-switch {
        width: 2.5em !important;
        height: 1.3em !important;
        cursor: pointer;
    }
    .mk-action-btn {
        background: transparent;
        border: none;
        padding: 3px 5px;
        font-size: 15px;
        cursor: pointer;
        transition: transform 0.15s;
    }
    .mk-action-btn:hover {
        transform: scale(1.15);
    }
    .add-server-modal .form-label {
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 5px;
    }
    .add-server-modal .form-control,
    .add-server-modal .form-select {
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        padding: 8px 12px;
        font-size: 13.5px;
    }
    .btn-modal-close-red {
        background-color: #ef4444;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 7px 16px;
        font-size: 13px;
        font-weight: 600;
    }
    .btn-modal-close-red:hover {
        background-color: #dc2626;
        color: #ffffff;
    }
    .btn-modal-save-blue {
        background-color: #1d9bf0;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 8px 36px;
        font-size: 13.5px;
        font-weight: 600;
        min-width: 210px;
    }
    .btn-modal-save-blue:hover {
        background-color: #0c85d0;
        color: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-hdd-rack-fill fs-4 text-primary"></i>
        <h4 class="fw-bold mb-0">Mikrotik Server</h4>
        <span class="text-muted small">All Mikrotik Servers</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if(auth()->user()->hasPermission('mikrotik.manage'))
            <button type="button" class="btn-pill-add" data-bs-toggle="modal" data-bs-target="#addServerModal">
                <i class="bi bi-plus-circle-fill"></i> Add New Server
            </button>
        @endif
    </div>
</div>

<div class="saas-card p-3">
    <form method="GET" action="{{ route('mikrotik.index') }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
        <div class="text-muted fw-semibold">
            TOTAL SERVERS: <span class="text-dark fw-bold">{{ $servers->total() }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <label class="text-muted fw-semibold mb-0">SEARCH:</label>
            <input type="text" name="search" id="liveServerSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Server Name or IP..." value="{{ request('search') }}">
            @if(request('search'))
                <a href="{{ route('mikrotik.index') }}" class="btn btn-light btn-sm border"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-mikrotik mb-0" id="mikrotikServerTable">
            <thead>
                <tr>
                    <th>Serial</th>
                    <th>ServerName</th>
                    <th>Server IP</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Port</th>
                    <th>Version</th>
                    <th>Timeout</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($servers as $idx =>$srv)
                    @php
                        $isConnected = in_array($srv->connection_status, ['connected', 'demo', 'online']);$verLabel = match ($srv->routeros_version) { 'Version 6.43 or older' => 'v1', 'Newer than version 7.0' => 'v3 (7.0+)', default => 'v2', };$encUserDisplay = base64_encode($srv->maskedUsername().'-'.$srv->id.'-R1TSeLUKphTRaFu8=');
                    @endphp
                    <tr>
                        <td>{{ $servers->firstItem() +$idx }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $srv->name }}</div>
                            @if($isConnected)
                                <div class="text-success fw-semibold" style="font-size: 12px; line-height: 1.2;">
                                    Mikrotik<br>Connected
                                </div>
                            @else
                                <div class="text-danger fw-semibold" style="font-size: 12px; line-height: 1.2;">
                                    Mikrotik<br>Disconnected
                                </div>
                            @endif
                            <div class="mt-1">
                                <span class="text-dark" style="cursor: pointer;" title="Mode: {{ strtoupper($srv->mode) }} | Clients: {{ $srv->clients_count ?? 0 }} \vert{} Version: {{ $srv->routeros_version }}">
                                    <i class="bi bi-info-circle-fill"></i>
                                </span>
                            </div>
                        </td>
                        <td class="fw-medium">{{ $srv->host }}</td>
                        <td style="font-family: monospace; font-size: 12.5px;">{{ $encUserDisplay }}</td>
                        <td>
                            <span class="pw-dots fw-bold tracking-wider" id="pw-mask-{{ $srv->id }}">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                            <span class="pw-text d-none text-muted small" id="pw-real-{{ $srv->id }}">Encrypted ({{ $srv->maskedUsername() }})</span>
                            <button type="button" class="btn btn-link p-0 ms-1 text-info toggle-pw-btn" data-id="{{ $srv->id }}" title="Show/Hide Credential Info">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </td>
                        <td>{{ $srv->api_port }}</td>
                        <td title="{{ $srv->routeros_version }}">{{ $verLabel }}</td>
                        <td>{{ $srv->timeout_seconds }} sec.</td>
                        <td>
                            @if(auth()->user()->hasPermission('mikrotik.manage'))
                                <form action="{{ route('mikrotik.toggle', $srv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <div class="form-check form-switch d-inline-block mb-0">
                                        <input class="form-check-input mk-switch" type="checkbox" onchange="this.form.submit()" {{ $srv->is_enabled ? 'checked' : '' }}>
                                    </div>
                                </form>
                            @else
                                <span class="badge {{ $srv->is_enabled ? 'bg-primary' : 'bg-secondary' }}">{{ $srv->is_enabled ? 'Active' : 'Off' }}</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if(auth()->user()->hasPermission('mikrotik.manage'))
                                <form action="{{ route('mikrotik.sync', $srv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="mk-action-btn text-primary" title="Sync Server">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>

                                <a href="{{ route('mikrotik.edit', $srv) }}" class="mk-action-btn text-success text-decoration-none" title="Edit Server">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <form action="{{ route('mikrotik.test', $srv) }}" method="POST" class="d
