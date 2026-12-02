@extends('layouts.app')

@section('title', 'Subscriptions - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Subscriptions' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Subscription Management</h4>
        <div class="text-muted small">Track client package assignments, renewals, upgrades, downgrades, and expiry dates.</div>
    </div>
    <a href="{{ route('subscriptions.create') }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Assign / Upgrade Subscription</a>
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5"><input type="text" name="search" class="form-control form-control-sm" placeholder="Search client name or ID..." value="{{ request('search') }}"></div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['active', 'expired', 'suspended', 'upgraded', 'downgraded', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-navy btn-sm w-100">Filter</button></div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Package</th>
                    <th>Cycle</th>
                    <th>Agreed Price</th>
                    <th>Start Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions as $sub)
                    <tr>
                        <td>#{{ $sub->id }}</td>
                        <td>
                            <a href="{{ route('clients.show', $sub->client) }}" class="fw-semibold text-decoration-none">{{ $sub->client?->name }}</a>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $sub->client?->customer_id }}</div>
                        </td>
                        <td>{{ $sub->package?->name }}</td>
                        <td class="text-capitalize">{{ $sub->billing_cycle }}</td>
                        <td class="fw-bold">৳{{ number_format((float) $sub->agreed_price, 2) }}</td>
                        <td>{{ $sub->start_date->format('d M Y') }}</td>
                        <td>{{ $sub->expiry_date->format('d M Y') }}</td>
                        <td><x-status-badge :status="$sub->status" /></td>
                        <td class="text-end text-nowrap">
                            @if($sub->status !== 'cancelled')
                                @if($sub->status === 'active')
                                    <a href="{{ route('subscriptions.create', ['client_id' => $sub->client_id]) }}" class="btn btn-outline-primary btn-sm" title="Upgrade or Downgrade Plan">Change Plan</a>
                                @endif
                                <form action="{{ route('subscriptions.renew', $sub) }}" method="POST" class="d-inline" data-confirm="Renew subscription #{{ $sub->id }}?">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm">Renew</button>
                                </form>
                                @if($sub->status === 'active')
                                    <form action="{{ route('subscriptions.cancel', $sub) }}" method="POST" class="d-inline" data-confirm="Cancel this subscription?">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty-state title="No subscriptions found" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$subscriptions" /></div>
</div>
@endsection
