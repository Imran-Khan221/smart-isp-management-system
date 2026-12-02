@extends('layouts.app')

@section('title', 'Customer Requests - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), 'Connection Requests' => null]" />

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Customer Connection Requests</h4>
        <div class="text-muted small">Review, approve into active clients, or reject new internet connection requests.</div>
    </div>
    <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newRequestModal">
        <i class="bi bi-plus-lg me-1"></i>New Request
    </button>
</div>

<div class="saas-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search request #, applicant name, phone, area..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['pending', 'approved', 'rejected'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-navy btn-sm w-100">Filter</button>
        </div>
    </form>
</div>

<div class="saas-card">
    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Applicant</th>
                    <th>Area &amp; Address</th>
                    <th>Requested Plan</th>
                    <th>Preferred Date</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr>
                        <td class="fw-bold">{{ $req->request_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $req->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $req->phone }}</div>
                        </td>
                        <td>
                            <div>{{ $req->area }} ({{ $req->pop?->name ?? 'Any POP' }})</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $req->address }}</div>
                        </td>
                        <td>{{ $req->package?->name ?? 'Not specified' }}</td>
                        <td>{{ $req->preferred_date?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <x-status-badge :status="$req->status" />
                            @if($req->convertedClient)
                                <div><a href="{{ route('clients.show', $req->convertedClient) }}" class="small">{{ $req->convertedClient->customer_id }}</a></div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($req->status === 'pending')
                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#approveModal{{ $req->id }}">Approve</button>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $req->id }}">Reject</button>
                            @else
                                <span class="text-muted">Reviewed {{ $req->reviewed_at?->diffForHumans() }}</span>
                            @endif
                        </td>
                    </tr>

                    @if($req->status === 'pending')
                        {{-- Approve Modal --}}
                        <div class="modal fade" id="approveModal{{ $req->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form action="{{ route('requests.approve', $req) }}" method="POST" class="modal-content">
                                    @csrf
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Approve {{ $req->request_number }} ({{ $req->name }})</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body row g-2 small">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Package *</label>
                                            <select name="package_id" class="form-select form-select-sm" required>
                                                @foreach($packages as $pkg)
                                                    <option value="{{ $pkg->id }}" @selected($req->package_id == $pkg->id)>{{ $pkg->name }} (৳{{ $pkg->monthly_price }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">POP</label>
                                            <select name="pop_id" class="form-select form-select-sm">
                                                <option value="">None</option>
                                                @foreach($pops as $pop)
                                                    <option value="{{ $pop->id }}" @selected($req->pop_id == $pop->id)>{{ $pop->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">MikroTik Server</label>
                                            <select name="server_id" class="form-select form-select-sm">
                                                <option value="">None</option>
                                                @foreach($servers as $srv)
                                                    <option value="{{ $srv->id }}">{{ $srv->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">PPPoE Username</label>
                                            <input type="text" name="pppoe_username" class="form-control form-control-sm" placeholder="Optional unique username">
                                        </div>
                                        <div class="col-12 mt-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="create_portal_account" value="1" checked id="apPortal{{ $req->id }}">
                                                <label class="form-check-label" for="apPortal{{ $req->id }}">Auto-create Customer Portal login</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success btn-sm">Approve &amp; Create Client</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Reject Modal --}}
                        <div class="modal fade" id="rejectModal{{ $req->id }}" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <form action="{{ route('requests.reject', $req) }}" method="POST" class="modal-content">
                                    @csrf
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Reject {{ $req->request_number }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body small">
                                        <label class="form-label fw-semibold">Reason for Rejection *</label>
                                        <textarea name="rejection_reason" rows="3" class="form-control form-control-sm" required></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger btn-sm">Confirm Reject</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                @empty
                    <tr><td colspan="7"><x-empty-state title="No connection requests" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$requests" /></div>
</div>

{{-- New Request Modal --}}
<div class="modal fade" id="newRequestModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('requests.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">New Connection Request</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2 small">
                <div class="col-md-6"><label class="form-label fw-semibold">Applicant Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Phone *</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Area *</label><input type="text" name="area" class="form-control form-control-sm" required></div>
                <div class="col-12"><label class="form-label fw-semibold">Full Address *</label><input type="text" name="address" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label fw-semibold">POP</label><select name="pop_id" class="form-select form-select-sm"><option value="">Any</option>@foreach($pops as $pop)<option value="{{ $pop->id }}">{{ $pop->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label fw-semibold">Package</label><select name="package_id" class="form-select form-select-sm"><option value="">Any</option>@foreach($packages as $pkg)<option value="{{ $pkg->id }}">{{ $pkg->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label fw-semibold">Type</label><select name="connection_type" class="form-select form-select-sm"><option value="PPPoE">PPPoE</option><option value="Static IP">Static IP</option><option value="Hotspot">Hotspot</option></select></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Preferred Date</label><input type="date" name="preferred_date" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label fw-semibold">Notes</label><textarea name="notes" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy btn-sm">Submit Request</button>
            </div>
        </form>
    </div>
</div>
@endsection
