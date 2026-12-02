@extends('layouts.app')

@section('title', 'Import From MikroTik - Smart ISP')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Import From MikroTik' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Import PPPoE Secrets From MikroTik</h4>
        <div class="text-muted small">Preview PPPoE users from router ({{ strtoupper($preview['mode'] ?? 'demo') }} mode) and import into Smart ISP clients.</div>
    </div>
    <form method="GET">
        <select name="server_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach($servers as $srv)
                <option value="{{ $srv->id }}" @selected($selectedServer?->id === $srv->id)>{{ $srv->name }} ({{ strtoupper($srv->mode) }})</option>
            @endforeach
        </select>
    </form>
</div>

@if(!empty($preview['simulated']))
    <div class="alert alert-info border-0 shadow-sm small mb-3">
        <i class="bi bi-info-circle-fill me-1"></i> <strong>Demo Mode Preview:</strong> Showing simulated PPPoE secrets for safe testing.
    </div>
@endif

<div class="saas-card p-4">
    <form action="{{ route('mikrotik.import.execute') }}" method="POST">
        @csrf
        <input type="hidden" name="server_id" value="{{ $selectedServer?->id }}">
        <div class="row g-2 mb-3 small">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Assign Package *</label>
                <select name="package_id" class="form-select form-select-sm" required>
                    @foreach($packages as $pkg)<option value="{{ $pkg->id }}">{{ $pkg->name }} (৳{{ $pkg->monthly_price }})</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Assign POP</label>
                <select name="pop_id" class="form-select form-select-sm">
                    <option value="">Use Router POP</option>
                    @foreach($pops as $pop)<option value="{{ $pop->id }}">{{ $pop->name }}</option>@endforeach
                </select>
            </div>
        </div>

        <div class="table-responsive mb-3">
            <table class="table table-isp table-hover small mb-0">
                <thead><tr><th>Select</th><th>PPPoE Username</th><th>Profile</th><th>Remote IP</th><th>Comment</th></tr></thead>
                <tbody>
                    @forelse($preview['secrets'] as $sec)
                        <tr>
                            <td><input type="checkbox" class="form-check-input" name="selected[]" value="{{ $sec['username'] }}" checked></td>
                            <td><code>{{ $sec['username'] }}</code></td>
                            <td>{{ $sec['profile'] }}</td>
                            <td><code>{{ $sec['remote_address'] ?? '-' }}</code></td>
                            <td>{{ $sec['comment'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No secrets available to import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <button type="submit" class="btn btn-navy btn-sm" @disabled(empty($preview['secrets']))>
            <i class="bi bi-cloud-download me-1"></i>Import Selected Clients
        </button>
    </form>
</div>
@endsection
