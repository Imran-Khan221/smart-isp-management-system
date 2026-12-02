@extends('layouts.app')

@section('title', "Edit {$server->name} - MikroTik")

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), $server->name => null]" />

<div class="saas-card" style="max-width: 720px;">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0">Edit MikroTik Server: {{ $server->name }}</h5>
    </div>
    <form action="{{ route('mikrotik.update', $server) }}" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="row g-3 small">
            <div class="col-md-6"><label class="form-label fw-semibold">Server Name</label><input type="text" name="name" class="form-control" value="{{ old('name', $server->name) }}" required></div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">POP</label>
                <select name="pop_id" class="form-select">
                    <option value="">None</option>
                    @foreach($pops as $pop)<option value="{{ $pop->id }}" @selected($server->pop_id == $pop->id)>{{ $pop->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6"><label class="form-label fw-semibold">IP / Host</label><input type="text" name="host" class="form-control" value="{{ old('host', $server->host) }}" required></div>
            <div class="col-md-3"><label class="form-label fw-semibold">Port</label><input type="number" name="api_port" class="form-control" value="{{ old('api_port', $server->api_port) }}" required></div>
            <div class="col-md-3"><label class="form-label fw-semibold">Timeout (s)</label><input type="number" name="timeout_seconds" class="form-control" value="{{ old('timeout_seconds', $server->timeout_seconds) }}" required></div>
            <div class="col-md-6"><label class="form-label fw-semibold">New API Username</label><input type="text" name="username" class="form-control" placeholder="Leave blank to keep encrypted value"></div>
            <div class="col-md-6"><label class="form-label fw-semibold">New API Password</label><input type="password" name="password" class="form-control" placeholder="Leave blank to keep encrypted value"></div>
            <div class="col-md-6"><label class="form-label fw-semibold">RouterOS Version</label><input type="text" name="routeros_version" class="form-control" value="{{ old('routeros_version', $server->routeros_version) }}" required></div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Mode</label>
                <select name="mode" class="form-select">
                    <option value="demo" @selected($server->mode === 'demo')>Demo Mode (Simulated)</option>
                    <option value="live" @selected($server->mode === 'live')>Live Mode (Real RouterOS API)</option>
                </select>
            </div>
            <div class="col-12">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_enabled" value="1" @checked($server->is_enabled) id="editEnabled"><label class="form-check-label" for="editEnabled">Server Enabled</label></div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy">Save Changes</button>
            <a href="{{ route('mikrotik.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
