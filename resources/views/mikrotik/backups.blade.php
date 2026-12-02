@extends('layouts.app')

@section('title', 'Server Backups - MikroTik')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Server Backups' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="fw-bold mb-0">MikroTik Configuration Backups</h4>
    <div class="d-flex gap-2">
        @foreach($servers as $srv)
            <form action="{{ route('mikrotik.backup.create', $srv) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-hdd me-1"></i>Backup {{ $srv->name }}</button>
            </form>
        @endforeach
    </div>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr><th>Backup File</th><th>Server</th><th>Mode</th><th>Size</th><th>Created By</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
                @forelse($backups as $b)
                    <tr>
                        <td class="fw-semibold"><code>{{ $b->backup_name }}</code><div class="text-muted" style="font-size: 0.74rem;">{{ $b->notes }}</div></td>
                        <td>{{ $b->server?->name }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $b->mode }}</span></td>
                        <td>{{ $b->file_size_kb }} KB</td>
                        <td>{{ $b->creator?->name ?? 'System' }}</td>
                        <td><x-status-badge :status="$b->status" /></td>
                        <td>{{ $b->created_at->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="No backups recorded yet" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$backups" /></div>
</div>
@endsection
