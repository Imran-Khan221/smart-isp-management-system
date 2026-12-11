@extends('layouts.app')

@section('title', 'Internet Packages - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Packages' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Internet Packages</h4>
        <div class="text-muted small">Manage broadband bandwidth plans. Historical invoices always keep their original price snapshots.</div>
    </div>
    @if(auth()->user()->hasPermission('packages.manage'))
        <a href="{{ route('packages.create') }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Package</a>
    @endif
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" action="{{ route('packages.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search package name or code..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm w-100">Filter</button>
            <a href="{{ route('packages.index') }}" class="btn btn-light btn-sm border" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="row g-3">
    @forelse($packages as $pkg)
        <div class="col-md-6 col-xl-4">
            <div class="saas-card h-100 d-flex flex-column">
                <div class="saas-card-header">
                    <div>
                        <span class="badge bg-light text-dark border small">{{ $pkg->code }}</span>
                        <h6 class="fw-bold mb-0 mt-1">{{ $pkg->name }}</h6>
                    </div>
                    <x-status-badge :status="$pkg->status" />
                </div>
                <div class="p-3 flex-grow-1 small">
                    <div class="display-6 fw-bold text-primary mb-2">৳{{ number_format((float) $pkg->monthly_price, 0) }} <span class="fs-6 text-muted fw-normal">/ {{ $pkg->validity_days }}d</span></div>
                    <div class="d-flex gap-3 mb-2 text-dark fw-semibold">
                        <span><i class="bi bi-download text-success me-1"></i>{{ $pkg->download_speed_mbps }} Mbps</span>
                        <span><i class="bi bi-upload text-info me-1"></i>{{ $pkg->upload_speed_mbps }} Mbps</span>
                    </div>
                    <div class="text-muted mb-2">Installation Fee: ৳{{ number_format((float) $pkg->installation_fee, 0) }} &bull; Profile: <code>{{ $pkg->mikrotik_profile ?: '-' }}</code></div>
                    <p class="text-muted mb-0">{{ $pkg->description ?: 'High-speed fiber broadband plan.' }}</p>
                </div>
                <div class="px-3 py-2 border-top bg-light d-flex justify-content-between align-items-center small">
                    <span class="text-muted">{{ $pkg->clients_count }} clients &bull; {{ $pkg->subscriptions_count }} subs</span>
                    @if(auth()->user()->hasPermission('packages.manage'))
                        <div class="d-flex gap-1">
                            <a href="{{ route('packages.edit', $pkg) }}" class="btn btn-sm btn-light border text-primary"><i class="bi bi-pencil"></i> Edit</a>
                            <form action="{{ route('packages.destroy', $pkg) }}" method="POST" data-confirm="Delete or deactivate {{ $pkg->name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="saas-card"><x-empty-state title="No packages created yet" /></div></div>
    @endforelse
</div>

<div class="mt-3"><x-pagination :paginator="$packages" /></div>
@endsection
