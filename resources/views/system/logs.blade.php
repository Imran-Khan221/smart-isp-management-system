@extends('layouts.app')

@section('title', 'Activity Logs - Smart ISP')

@section('content')
<x-breadcrumbs :items="['System' => null, 'Activity Logs' => null]" />

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">System Audit &amp; Activity Logs</h4>
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Filter action or description..." value="{{ request('search') }}">
        <button class="btn btn-navy btn-sm">Search</button>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Timestamp</th><th>User</th><th>Action</th><th>Description</th><th>IP Address</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d M Y, h:i:s A') }}</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->description }}</td>
                        <td><code>{{ $log->ip_address ?: '-' }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="No audit logs found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$logs" /></div>
</div>
@endsection
