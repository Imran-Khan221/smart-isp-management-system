@extends('layouts.app')

@section('title', 'Add New Client - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), 'Add New Client' => null]" />

<div class="saas-card">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-person-plus-fill text-primary me-2"></i>Register New Client</h5>
    </div>
    <form action="{{ route('clients.store') }}" method="POST" class="p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Customer ID</label>
                <input type="text" name="customer_id" class="form-control" value="{{ old('customer_id', $nextCustomerId) }}" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Customer Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="017XXXXXXXX" required>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Area / Thana <span class="text-danger">*</span></label>
                <input type="text" name="area" class="form-control" value="{{ old('area') }}" placeholder="e.g. Mirpur, Uttara" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Zone / Block</label>
                <input type="text" name="zone" class="form-control" value="{{ old('zone') }}">
            </div>

            <div class="col-md-8">
                <label class="form-label small fw-semibold">Full Address <span class="text-danger">*</span></label>
                <input type="text" name="address" class="form-control" value="{{ old('address') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">NID Number</label>
                <input type="text" name="nid_number" class="form-control" value="{{ old('nid_number') }}">
            </div>

            <div class="col-12"><hr class="my-1"><h6 class="fw-bold text-primary small text-uppercase mb-0">Connection &amp; Package Configuration</h6></div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">POP</label>
                <select name="pop_id" class="form-select">
                    <option value="">Select POP</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(old('pop_id') == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Internet Package</label>
                <select name="package_id" id="packageSelect" class="form-select">
                    <option value="" data-price="0">Select Package</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" data-price="{{ $pkg->monthly_price }}" @selected(old('package_id') == $pkg->id)>{{ $pkg->name }} (৳{{ number_format($pkg->monthly_price, 0) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Assigned MikroTik Server</label>
                <select name="server_id" class="form-select">
                    <option value="">Select Server</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected(old('server_id') == $srv->id)>{{ $srv->name }} ({{ strtoupper($srv->mode) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Assigned Technician</label>
                <select name="assigned_technician_id" class="form-select">
                    <option value="">Unassigned</option>
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}" @selected(old('assigned_technician_id') == $tech->id)>{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Connection Type</label>
                <select name="connection_type" class="form-select">
                    @foreach(['PPPoE', 'Static IP', 'Hotspot'] as $ct)
                        <option value="{{ $ct }}" @selected(old('connection_type', 'PPPoE') === $ct)>{{ $ct }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">PPPoE Username</label>
                <input type="text" name="pppoe_username" class="form-control" value="{{ old('pppoe_username') }}" placeholder="unique_pppoe_user">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">PPPoE Password</label>
                <input type="text" name="pppoe_password" class="form-control" value="{{ old('pppoe_password') }}" placeholder="Stored encrypted">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Monthly Fee (BDT ৳)</label>
                <input type="number" step="0.01" name="monthly_fee" id="monthlyFeeInput" class="form-control" value="{{ old('monthly_fee', 0) }}">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Installation Date</label>
                <input type="date" name="installation_date" class="form-control" value="{{ old('installation_date', now()->toDateString()) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Subscription Start Date</label>
                <input type="date" name="subscription_start_date" class="form-control" value="{{ old('subscription_start_date', now()->toDateString()) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Customer Status</label>
                <select name="status" class="form-select">
                    @foreach(['active', 'pending', 'inactive', 'suspended'] as $st)
                        <option value="{{ $st }}" @selected(old('status', 'active') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end pb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_waiver" value="1" id="isWaiver" @checked(old('is_waiver'))>
                    <label class="form-check-label small fw-semibold" for="isWaiver">Waiver / Free Client</label>
                </div>
            </div>

            <div class="col-12">
                <div class="p-3 bg-light rounded border">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="create_portal_account" value="1" id="createPortal" @checked(old('create_portal_account', true))>
                        <label class="form-check-label fw-semibold small" for="createPortal">Create Customer Portal Login Account</label>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="portal_username" class="form-control form-control-sm" placeholder="Portal Username (auto if blank)" value="{{ old('portal_username') }}">
                        </div>
                        <div class="col-md-4">
                            <input type="password" name="portal_password" class="form-control form-control-sm" placeholder="Portal Password (default: Customer@123)">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Notes</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>Save Client</button>
            <a href="{{ route('clients.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('packageSelect')?.addEventListener('change', function () {
    const price = this.options[this.selectedIndex]?.dataset?.price;
    if (price !== undefined) {
        document.getElementById('monthlyFeeInput').value = price;
    }
});
</script>
@endpush
