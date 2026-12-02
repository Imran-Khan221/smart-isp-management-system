@extends('layouts.app')

@section('title', 'Network Topology Diagram - Smart ISP')

@section('content')
<x-breadcrumbs :items="['POP Management' => route('pops.index'), 'Network Diagram' => null]" />

<div class="saas-card p-4">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-bezier2 text-primary me-2"></i>Live ISP Network Topology</h5>
            <div class="text-muted small">Generated dynamically from registered Core Upstream, POPs, MikroTik Routers, and Connected Clients.</div>
        </div>
        <span class="badge bg-primary-subtle text-primary">{{ $pops->count() }} POP Hubs</span>
    </div>

    <div class="text-center mb-4">
        <div class="d-inline-block px-4 py-3 rounded-3 text-white shadow" style="background: linear-gradient(135deg, #0f2942, #1e4976);">
            <i class="bi bi-globe2 fs-4 d-block mb-1 text-info"></i>
            <div class="fw-bold">SMART ISP CORE BACKBONE</div>
            <div class="small text-white-50">IIG Upstream &amp; BDIX Peering Ring</div>
        </div>
    </div>

    <div class="row g-3">
        @foreach($pops as $pop)
            <div class="col-md-6 col-xl-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-navy text-white" style="background: var(--isp-navy);">{{ $pop->code }}</span>
                        <x-status-badge :status="$pop->status" />
                    </div>
                    <h6 class="fw-bold mb-1">{{ $pop->name }}</h6>
                    <div class="small text-muted mb-3">{{ $pop->area }} &bull; {{ $pop->capacity_gbps }}G &bull; {{ $pop->clients_count }} clients</div>

                    <div class="d-flex flex-column gap-2">
                        @forelse($pop->servers as $srv)
                            <div class="bg-white p-2 rounded border border-info-subtle small">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold"><i class="bi bi-router text-info me-1"></i>{{ $srv->name }}</span>
                                    <x-status-badge :status="$srv->connection_status" />
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.74rem;">IP: {{ $srv->host }} &bull; {{ $srv->clients_count }} active links</div>
                            </div>
                        @empty
                            <div class="text-muted small fst-italic">No MikroTik router linked</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
