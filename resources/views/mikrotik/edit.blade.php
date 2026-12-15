@extends('layouts.app')

@section('title', 'Edit MikroTik Server - Smart ISP')

@section('content')
<x-breadcrumbs :items="['MikroTik Servers' => route('mikrotik.index'), 'Edit Server' => null]" />

<div class="saas-card p-4" style="max-width: 780px;">
    <h5 class="fw-bold mb-4">Edit MikroTik Server: {{ $server->name }}</h5>

    <form action="{{ route('mikrotik.update', $server) }}" method="POST" autocomplete="off" class="small">
        @csrf
        @method('PUT')

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Server Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $server->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">POP</label>
                <select name="pop_id" class="form-select">
                    <option value="">None</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(old('pop_id', $server->pop_id) == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">IP / Host</label>
                <input type="text" name="host" class="form-control" value="{{ old('host', $server->host) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Port</label>
                <input type="number" name="api_port" class="form-control" value="{{ old('api_port', $server->api_port) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Timeout (s)</label>
                <input type="number" name="timeout_seconds" class="form-control" value="{{ old('timeout_seconds', $server->timeout_seconds) }}" required>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">New API Username</label>
                <input type="text"
                       name="username"
                       autocomplete="off"
                       class="form-control"
                       value="{{ old('username') }}"
                       placeholder="Leave blank to keep existing ({{ $server->maskedUsername() }})">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">New API Password</label>
                <input type="password"
                       name="password"
                       autocomplete="new-password"
                       class="form-control"
                       placeholder="Leave blank to keep existing password">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">RouterOS Version</label>
                <select name="routeros_version" class="form-select" required>
                    @php
                        $versions = [
                            'Version greater 6.43 or older 7.0',
                            'RouterOS v7.x (Latest)',
                            'RouterOS v6.43 - v6.49',
                            'RouterOS v6.42 or older',
                        ];
                        if ($server->routeros_version && ! in_array($server->routeros_version, $versions, true)) {
                            array_unshift($versions, $server->routeros_version);
                        }
                    @endphp
                    @foreach($versions as $ver)
                        <option value="{{ $ver }}" @selected(old('routeros_version', $server->routeros_version) === $ver)>{{ $ver }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Mode</label>
                <select name="mode" class="form-select" required>
                    <option value="live" @selected(old('mode', $server->mode) === 'live')>Live Mode (Real RouterOS API)</option>
                    <option value="demo" @selected(old('mode', $server->mode) === 'demo')>Demo Mode (Simulated)</option>
                </select>
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="srvEnabledCheck" @checked(old('is_enabled', $server->is_enabled))>
            <label class="form-check-label fw-semibold" for="srvEnabledCheck">Server Enabled</label>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy px-4">Save Changes</button>
            <a href="{{ route('mikrotik.index') }}" class="btn btn-light border px-4">Cancel</a>
        </div>
    </form>
</div>
@endsection
