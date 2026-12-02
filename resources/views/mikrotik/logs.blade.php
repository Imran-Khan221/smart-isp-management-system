@extends('layouts.app')

@section('title', 'Router Operation Logs - MikroTik')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Operation Logs' => null]" />

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">MikroTik Router Operation Audit Logs</h6></div>
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead><tr><th>Time</th><th>Server</th><th>Operation</th><th>Mode</th><th>Result</th><th>Requested By</th><th>Message</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                        <td class="fw-semibold">{{ $log->server?->name }}</td>
                        <td><code>{{ $log->operation }}</code></td>
                        <td class="text-uppercase">{{ $log->mode }}</td>
                        <td><x-status-badge :status="$log->result" /></td>
                        <td>{{ $log->requester?->name ?? 'System' }}</td>
                        <td>{{ $log->message }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="No router logs yet" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$logs" /></div>
</div>
@endsection
