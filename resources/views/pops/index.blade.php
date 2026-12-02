@extends('layouts.app')

@section('title', 'POP Management - Smart ISP')

@section('content')
<x-breadcrumbs :items="['POP Management' => null]" />

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">POP (Point of Presence) Management</h4>
        <div class="text-muted small">Manage distribution hubs, upstream capacity, and coverage areas.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pops.diagram') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bezier2 me-1"></i>Network Diagram</a>
        <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addPopModal"><i class="bi bi-plus-lg me-1"></i>Add POP</button>
    </div>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover small mb-0">
            <thead><tr><th>Code</th><th>POP Name</th><th>Area</th><th>Upstream</th><th>Capacity</th><th>Routers / Clients</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($pops as $pop)
                    <tr>
                        <td class="fw-bold">{{ $pop->code }}</td>
                        <td>{{ $pop->name }}<div class="text-muted" style="font-size: 0.74rem;">{{ $pop->contact_person }} ({{ $pop->phone }})</div></td>
                        <td>{{ $pop->area }}</td>
                        <td>{{ $pop->upstream_provider ?: '-' }}</td>
                        <td>{{ $pop->capacity_gbps }} Gbps</td>
                        <td>{{ $pop->servers_count }} routers &bull; {{ $pop->clients_count }} clients</td>
                        <td><x-status-badge :status="$pop->status" /></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-light btn-sm border text-primary" data-bs-toggle="modal" data-bs-target="#editPopModal{{ $pop->id }}" title="Edit POP"><i class="bi bi-pencil"></i></button>
                            <form action="{{ route('pops.destroy', $pop) }}" method="POST" class="d-inline" data-confirm="Delete POP {{ $pop->code }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-light btn-sm border text-danger" title="Delete POP"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editPopModal{{ $pop->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('pops.update', $pop) }}" method="POST" class="modal-content">
                                @csrf @method('PUT')
                                <div class="modal-header"><h6 class="modal-title fw-bold">Edit POP {{ $pop->code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body row g-2 small">
                                    <div class="col-md-4"><label class="form-label fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm" value="{{ $pop->code }}" required></div>
                                    <div class="col-md-8"><label class="form-label fw-semibold">POP Name *</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $pop->name }}" required></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">Area *</label><input type="text" name="area" class="form-control form-control-sm" value="{{ $pop->area }}" required></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">Capacity (Gbps) *</label><input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="{{ $pop->capacity_gbps }}" required></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">Upstream Provider</label><input type="text" name="upstream_provider" class="form-control form-control-sm" value="{{ $pop->upstream_provider }}"></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select form-select-sm">@foreach(['active', 'maintenance', 'inactive'] as $st)<option value="{{ $st }}" @selected($pop->status === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">In-Charge</label><input type="text" name="contact_person" class="form-control form-control-sm" value="{{ $pop->contact_person }}"></div>
                                    <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="{{ $pop->phone }}"></div>
                                    <div class="col-12"><label class="form-label fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm" value="{{ $pop->address }}"></div>
                                </div>
                                <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Update POP</button></div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="8"><x-empty-state title="No POPs configured" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$pops" /></div>
</div>

<div class="modal fade" id="addPopModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('pops.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add New POP</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2 small">
                <div class="col-md-4"><label class="form-label fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm" placeholder="POP-DHK-05" required></div>
                <div class="col-md-8"><label class="form-label fw-semibold">POP Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Area *</label><input type="text" name="area" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Capacity (Gbps) *</label><input type="number" step="0.1" name="capacity_gbps" class="form-control form-control-sm" value="20" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Upstream Provider</label><input type="text" name="upstream_provider" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></select></div>
                <div class="col-md-6"><label class="form-label fw-semibold">In-Charge</label><input type="text" name="contact_person" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy btn-sm">Save POP</button></div>
        </form>
    </div>
</div>
@endsection
