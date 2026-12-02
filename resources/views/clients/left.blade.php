@extends('layouts.app')

@section('title', 'Left Clients - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), 'Left Clients' => null]" />

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Left / Archived Clients</h4>
        <div class="text-muted small">Historical records of discontinued connections.</div>
    </div>
    <a href="{{ route('clients.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Active Clients</a>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Customer ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Area / POP</th>
                    <th>Last Package</th>
                    <th>Left Date</th>
                    <th>Reason</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    <tr>
                        <td class="fw-bold">{{ $client->customer_id }}</td>
                        <td>{{ $client->name }}</td>
                        <td>{{ $client->phone }}</td>
                        <td>{{ $client->area }} ({{ $client->pop?->code ?? '-' }})</td>
                        <td>{{ $client->package?->name ?? '-' }}</td>
                        <td>{{ $client->left_at?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $client->left_reason ?: '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('clients.show', $client) }}" class="btn btn-light btn-sm border"><i class="bi bi-eye"></i> Profile</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No left clients found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$clients" /></div>
</div>
@endsection
