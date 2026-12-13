@extends('layouts.app')

@section('title', ($activeTab === 'sub-zone' ? 'Sub Zone' : 'Zone').' Configuration - Smart ISP')

@push('styles')
<style>
    .cfg-tab-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 16px;
    }
    .cfg-tab-pill {
        background-color: #f1f5f9;
        color: #16324f;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s;
    }
    .cfg-tab-pill:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .cfg-tab-pill.active {
        background-color: #16324f;
        color: #ffffff;
        border-color: #16324f;
    }
    .table-cfg thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        padding: 10px 8px;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">
            <i class="bi bi-geo-alt-fill text-primary me-2"></i>
            {{ $activeTab === 'sub-zone' ? 'Sub Zone Management' : 'Zone (POP) Management' }}
        </h4>
        <div class="text-muted small">
            {{ $activeTab === 'sub-zone' ? 'Manage local sub-zones, roads, and distribution areas under main zones.' : 'Manage main service zones, POP hubs, and coverage areas.' }}
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addPopModal">
            <i class="bi bi-plus-lg me-1"></i>{{ $activeTab === 'sub-zone' ? 'Add Sub Zone' : 'Add Zone' }}
        </button>
    </div>
</div>

{{-- Configuration Navigation Pills --}}
<div class="cfg-tab-bar">
    <a href="{{ route('pops.index') }}" class="cfg-tab-pill {{ $activeTab === 'zone' ? 'active' : '' }}">Zone</a>
    <a href="{{ route('pops.index', ['tab' => 'sub-zone']) }}" class="cfg-tab-pill {{ $activeTab === 'sub-zone' ? 'active' : '' }}">Sub Zone</a>
    <a href="{{ route('pops.diagram') }}" class="cfg-tab-pill">Box</a>
    <a href="{{ route('system.settings', ['tab' => 'connection-type']) }}" class="cfg-tab-pill">Connection Type</a>
    <a href="{{ route('system.settings', ['tab' => 'client-type']) }}" class="cfg-tab-pill">Client Type</a>
    <a href="{{ route('system.settings', ['tab' => 'protocol-type']) }}" class="cfg-tab-pill">Protocol Type</a>
    <a href="{{ route('system.settings', ['tab' => 'billing-status']) }}" class="cfg-tab-pill">Billing Status</a>
    <a href="{{ route('packages.index') }}" class="cfg-tab-pill">Package</a>
    <a href="{{ route('system.settings', ['tab' => 'district']) }}" class="cfg-tab-pill">District</a>
    <a href="{{ route('system.settings', ['tab' => 'upazila']) }}" class="cfg-tab-pill">Upazila</a>
</div>

<div class="saas-card p-3">
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-cfg small mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>{{ $activeTab === 'sub-zone' ? 'Sub Zone Name' : 'Zone / POP Name' }}</th>
                    <th>{{ $activeTab === 'sub-zone' ? 'Parent Zone / Area' : 'Coverage Area' }}</th>
                    <th>Upstream</th>
                    <th>Capacity</th>
                    <th>Routers / Clients</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pops as $pop)
                    <tr>
                        <td class="fw-bold">{{ $pop->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $pop->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $pop->contact_person }} {{ $pop->phone ? '('.$pop->phone.')' : '' }}</div>
                        </td>
                        <td>{{ $pop->area }}</td>
                        <td>{{ $pop->upstream_provider ?: '-' }}</td>
                        <td>{{ $pop->capacity_gbps }} Gbps</td>
                        <td>{{ $pop->servers_count }} routers &bull; {{ $pop->clients_count }} clients</td>
                        <td><x-status-badge :status="$pop->status" /></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-light btn-sm border text-primary" data-bs-toggle="modal" data-bs-target="#editPopModal{{ $pop->id }}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('pops.destroy', $pop) }}" method="POST" class="d-inline" data-confirm="Delete {{ $pop->code }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-light btn-sm border text-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">No {{ $activeTab === 'sub-zone' ? 'Sub Zones' : 'Zones' }} configured yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3"><x-pagination :paginator="$pops" /></div>
</div>

@foreach($pops as $pop)
    <div class="modal fade" id="editPopModal{{ $pop->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('pops.update', $pop) }}" method="POST" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header"><h6 class="modal-title fw-bold">Edit {{ $pop->code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2 small">
                    <div class="col-md-4"><label class="form-label fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm" value="{{ $pop->code }}" required></div>
                    <div class="col-md-8"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $pop->name }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Area / Parent Zone *</label><input type="text" name="area" class="form-control form-control-sm" value="{{ $pop->area }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Capacity (Gbps) *</label><input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="{{ $pop->capacity_gbps }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Upstream Provider</label><input type="text" name="upstream_provider" class="form-control form-control-sm" value="{{ $pop->upstream_provider }}"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select form-select-sm">@foreach(['active', 'maintenance', 'inactive'] as $st)<option value="{{ $st }}" @selected($pop->status === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">In-Charge</label><input type="text" name="contact_person" class="form-control form-control-sm" value="{{ $pop->contact_person }}"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="{{ $pop->phone }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm" value="{{ $pop->address }}"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Update</button></div>
            </form>
        </div>
    </div>
@endforeach

<div class="modal fade" id="addPopModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('pops.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add {{ $activeTab === 'sub-zone' ? 'New Sub Zone' : 'New Zone' }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2 small">
                <div class="col-md-4"><label class="form-label fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm" placeholder="{{ $activeTab === 'sub-zone' ? 'SUB-01' : 'ZONE-01' }}" required></div>
                <div class="col-md-8"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="{{ $activeTab === 'sub-zone' ? 'e.g. Mirpur Section 10 Block A' : 'e.g. Mirpur-1 Zone' }}" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Area / Parent Zone *</label><input type="text" name="area" class="form-control form-control-sm" placeholder="e.g. Mirpur, Dhaka" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Capacity (Gbps) *</label><input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="10" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Upstream Provider</label><input type="text" name="upstream_provider" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></select></div>
                <div class="col-md-6"><label class="form-label fw-semibold">In-Charge</label><input type="text" name="contact_person" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Save</button></div>
        </form>
    </div>
</div>
@endsection
