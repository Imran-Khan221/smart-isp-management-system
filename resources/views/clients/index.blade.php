@extends('layouts.app')

@section('title', 'Client List - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), 'Client List' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Client Management</h4>
        <div class="text-muted small">Search, filter, and manage active, inactive, pending, and suspended ISP subscribers.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('clients.left') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-dash me-1"></i>Left Clients</a>
        @if(auth()->user()->hasPermission('clients.manage'))
            <a href="{{ route('clients.create') }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Add New Client</a>
        @endif
    </div>
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" action="{{ route('clients.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="ID, Name, Phone, PPPoE, Area..." value="{{ request('search') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['active', 'inactive', 'suspended', 'pending'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Package</label>
            <select name="package_id" class="form-select form-select-sm">
                <option value="">All Packages</option>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">POP</label>
            <select name="pop_id" class="form-select form-select-sm">
                <option value="">All POPs</option>
                @foreach($pops as $pop)
                    <option value="{{ $pop->id }}" @selected((string) request('pop_id') === (string) $pop->id)>{{ $pop->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Sort By</label>
            <select name="sort" class="form-select form-select-sm">
                <option value="latest" @selected(request('sort') === 'latest')>Newest First</option>
                <option value="id_asc" @selected(request('sort') === 'id_asc')>Customer ID</option>
                <option value="name_asc" @selected(request('sort') === 'name_asc')>Name (A-Z)</option>
                <option value="fee_desc" @selected(request('sort') === 'fee_desc')>Monthly Fee</option>
            </select>
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm w-100"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('clients.index') }}" class="btn btn-light btn-sm border" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Customer ID</th>
                    <th>Client Name</th>
                    <th>Phone &amp; Area</th>
                    <th>Package</th>
                    <th>PPPoE / Server</th>
                    <th>Monthly Fee</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    <tr>
                        <td>
                            <a href="{{ route('clients.show', $client) }}" class="fw-bold text-decoration-none">{{ $client->customer_id }}</a>
                            @if($client->is_waiver)<span class="badge bg-secondary-subtle text-secondary ms-1">Waiver</span>@endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $client->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $client->connection_type }} &bull; {{ $client->pop?->name ?? 'Unassigned' }}</div>
                        </td>
                        <td>
                            <div>{{ $client->phone }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $client->area }}</div>
                        </td>
                        <td>
                            <span class="fw-semibold">{{ $client->package?->name ?? 'None' }}</span>
                            @if($client->package)
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $client->package->speedLabel() }}</div>
                            @endif
                        </td>
                        <td>
                            <code>{{ $client->pppoe_username ?: '-' }}</code>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $client->server?->name ?? 'No Router' }}</div>
                        </td>
                        <td class="fw-bold">৳{{ number_format((float) $client->monthly_fee, 2) }}</td>
                        <td><x-status-badge :status="$client->status" /></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('clients.show', $client) }}" class="btn btn-light btn-sm border" title="View Profile"><i class="bi bi-eye"></i></a>
                            @if(auth()->user()->hasPermission('clients.manage'))
                                <a href="{{ route('clients.edit', $client) }}" class="btn btn-light btn-sm border text-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('clients.destroy', $client) }}" method="POST" class="d-inline" data-confirm="Move {{ $client->name }} ({{ $client->customer_id }}) to Left Clients?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-light btn-sm border text-danger" title="Archive to Left"><i class="bi bi-archive"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No clients match your filters" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">
        <x-pagination :paginator="$clients" />
    </div>
</div>
@endsection
