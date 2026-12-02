@extends('layouts.app')

@section('title', 'MikroTik Servers - Smart ISP')

@section('content')
<x-breadcrumbs :items="['MikroTik' => null, 'All Servers' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-router text-primary me-2"></i>MikroTik Server Management</h4>
        <div class="text-muted small">Manage RouterOS API nodes. Credentials are encrypted at rest and never exposed in browser HTML.</div>
    </div>
    @if(auth()->user()->hasPermission('mikrotik.manage'))
        <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addServerModal">
            <i class="bi bi-plus-lg me-1"></i>Add Server
        </button>
    @endif
</div>

<div class="alert alert-info border-0 shadow-sm small d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-info-circle-fill fs-5"></i>
    <div>
        <strong>Integration Architecture:</strong> Routers configured in <strong>Demo Mode</strong> return clearly labeled simulated responses without opening external sockets. Switch a router to <strong>Live Mode</strong> with authorized RouterOS API credentials to test real hardware.
    </div>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Serial</th>
                    <th>Server Name</th>
                    <th>Server IP</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Port</th>
                    <th>Version</th>
                    <th>Timeout</th>
                    <th>Mode</th>
                    <th>Enabled</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($servers as $idx => $srv)
                    <tr>
                        <td>{{ $servers->firstItem() + $idx }}</td>
                        <td>
                            <div class="fw-bold">{{ $srv->name }}</div>
                            <div class="mt-1"><x-status-badge :status="$srv->connection_status" /></div>
                            @if($srv->last_error)
                                <div class="text-danger mt-1" style="font-size: 0.72rem;" title="{{ $srv->last_error }}">{{ \Illuminate\Support\Str::limit($srv->last_error, 40) }}</div>
                            @endif
                        </td>
                        <td><code>{{ $srv->host }}</code></td>
                        <td><code class="text-muted">{{ $srv->maskedUsername() }}</code></td>
                        <td><span class="text-muted">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span> <span class="badge bg-light text-dark border" style="font-size: 0.65rem;">Encrypted</span></td>
                        <td>{{ $srv->api_port }}</td>
                        <td>{{ $srv->routeros_version }}</td>
                        <td>{{ $srv->timeout_seconds }}s</td>
                        <td><span class="badge {{ $srv->mode === 'demo' ? 'bg-info-subtle text-info-emphasis' : 'bg-primary text-white' }} text-uppercase">{{ $srv->mode }}</span></td>
                        <td>
                            @if(auth()->user()->hasPermission('mikrotik.manage'))
                                <form action="{{ route('mikrotik.toggle', $srv) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $srv->is_enabled ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill px-2 py-0" style="font-size: 0.72rem;">
                                        {{ $srv->is_enabled ? 'ON' : 'OFF' }}
                                    </button>
                                </form>
                            @else
                                {{ $srv->is_enabled ? 'Enabled' : 'Disabled' }}
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if(auth()->user()->hasPermission('mikrotik.manage'))
                                <form action="{{ route('mikrotik.test', $srv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-sm border text-primary" title="Test Connection"><i class="bi bi-plug"></i></button>
                                </form>
                                <form action="{{ route('mikrotik.sync', $srv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-sm border text-info" title="Sync Clients"><i class="bi bi-arrow-repeat"></i></button>
                                </form>
                                <a href="{{ route('mikrotik.edit', $srv) }}" class="btn btn-light btn-sm border text-success" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                <form action="{{ route('mikrotik.backup.create', $srv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-sm border text-purple" title="Backup"><i class="bi bi-hdd"></i></button>
                                </form>
                                <form action="{{ route('mikrotik.destroy', $srv) }}" method="POST" class="d-inline" data-confirm="Delete MikroTik server {{ $srv->name }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-light btn-sm border text-danger" title="Delete Server"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11"><x-empty-state title="No MikroTik servers registered" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$servers" /></div>
</div>

@if(auth()->user()->hasPermission('mikrotik.manage'))
    <div class="modal fade" id="addServerModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('mikrotik.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Add MikroTik Router</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2 small">
                    <div class="col-md-6"><label class="form-label fw-semibold">Server Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">POP</label>
                        <select name="pop_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach($pops as $pop)<option value="{{ $pop->id }}">{{ $pop->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Server IP / Host *</label><input type="text" name="host" class="form-control form-control-sm" placeholder="103.x.x.x" required></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">API Port *</label><input type="number" name="api_port" class="form-control form-control-sm" value="8728" required></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">Timeout (s)</label><input type="number" name="timeout_seconds" class="form-control form-control-sm" value="5" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">API Username *</label><input type="text" name="username" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">API Password *</label><input type="password" name="password" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">RouterOS Version *</label><input type="text" name="routeros_version" class="form-control form-control-sm" value="v7.14" required></div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Operation Mode *</label>
                        <select name="mode" class="form-select form-select-sm" required>
                            <option value="demo">Demo Mode (Simulated)</option>
                            <option value="live">Live Mode (Real RouterOS API)</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_enabled" value="1" checked id="srvEnabled"><label class="form-check-label" for="srvEnabled">Enable server immediately</label></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy btn-sm">Save Server</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
