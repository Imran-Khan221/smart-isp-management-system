@extends('layouts.app')

@section('title', "Edit {$client->customer_id} - Smart ISP")

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), $client->customer_id => route('clients.show', $client), 'Edit' => null]" />

<div class="saas-card">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Client: {{ $client->name }} ({{ $client->customer_id }})</h5>
    </div>
    <form action="{{ route('clients.update', $client) }}" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Customer ID</label>
                <input type="text" name="customer_id" class="form-control" value="{{ old('customer_id', $client->customer_id) }}" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Customer Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $client->name) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $client->phone) }}" required>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $client->email) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Area</label>
                <input type="text" name="area" class="form-control" value="{{ old('area', $client->area) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Zone</label>
                <input type="text" name="zone" class="form-control" value="{{ old('zone', $client->zone) }}">
            </div>

            <div class="col-md-8">
                <label class="form-label small fw-semibold">Address</label>
                <input type="text" name="address" class="form-control" value="{{ old('address', $client->address) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">NID Number</label>
                <input type="text" name="nid_number" class="form-control" value="{{ old('nid_number', $client->nid_number) }}">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">POP</label>
                <select name="pop_id" class="form-select">
                    <option value="">None</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(old('pop_id', $client->pop_id) == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Package</label>
                <select name="package_id" class="form-select">
                    <option value="">None</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected(old('package_id', $client->package_id) == $pkg->id)>{{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">MikroTik Server</label>
                <select name="server_id" class="form-select">
                    <option value="">None</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv->id }}" @selected(old('server_id', $client->server_id) == $srv->id)>{{ $srv->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Technician</label>
                <select name="assigned_technician_id" class="form-select">
                    <option value="">Unassigned</option>
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}" @selected(old('assigned_technician_id', $client->assigned_technician_id) == $tech->id)>{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Connection Type</label>
                <select name="connection_type" class="form-select">
                    @foreach(['PPPoE', 'Static IP', 'Hotspot'] as $ct)
                        <option value="{{ $ct }}" @selected(old('connection_type', $client->connection_type) === $ct)>{{ $ct }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">PPPoE Username</label>
                <input type="text" name="pppoe_username" class="form-control" value="{{ old('pppoe_username', $client->pppoe_username) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">New PPPoE Password</label>
                <input type="text" name="pppoe_password" class="form-control" placeholder="Leave blank to keep existing">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Monthly Fee (৳)</label>
                <input type="number" step="0.01" name="monthly_fee" class="form-control" value="{{ old('monthly_fee', $client->monthly_fee) }}">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">IP Address</label>
                <input type="text" name="ip_address" class="form-control" value="{{ old('ip_address', $client->ip_address) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">MAC Address</label>
                <input type="text" name="mac_address" class="form-control" value="{{ old('mac_address', $client->mac_address) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    @foreach(['active', 'inactive', 'suspended', 'pending', 'left'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $client->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end pb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_waiver" value="1" id="isWaiver" @checked(old('is_waiver', $client->is_waiver))>
                    <label class="form-check-label small fw-semibold" for="isWaiver">Waiver Client</label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Notes</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes', $client->notes) }}</textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy"><i class="bi bi-save me-1"></i>Update Client</button>
            <a href="{{ route('clients.show', $client) }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
